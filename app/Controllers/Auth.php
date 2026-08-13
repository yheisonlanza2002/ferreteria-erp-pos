<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('logged_in')) {
            return redirect()->to('/');
        }

        return $this->view('auth/login');
    }

    public function authenticate()
    {
        $validation = service('validation');
        $validation->setRules([
            'identity' => [
                'label' => 'Usuario o correo',
                'rules' => 'required',
            ],
            'password' => [
                'label' => 'Contraseña',
                'rules' => 'required',
            ],
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors());
        }

        $identity = trim((string) $this->request->getPost('identity'));
        $password = (string) $this->request->getPost('password');

        $user = (new UserModel())->findByUsernameOrEmail($identity);

        if ($user === null || ! password_verify($password, $user['password'])) {
            return redirect()->back()
                ->withInput()
                ->with('flash-error', 'Credenciales incorrectas o usuario inactivo.');
        }

        $roleId = (int) ($user['role_id'] ?? 0);
        $model  = new UserModel();

        $session = [
            'logged_in'       => true,
            'user_id'         => (int) $user['id'],
            'user_name'       => $user['name'],
            'user_email'      => $user['email'],
            'user_username'   => $user['username'],
            'user_role_id'    => $roleId,
            'user_role_name'  => $this->roleName($roleId),
            'user_permissions'=> $model->permissionsFor((int) $user['id']),
            'is_admin'        => strtolower((string) $this->roleName($roleId)) === 'administrador',
        ];

        session()->set($session);
        $model->updateLastLogin((int) $user['id']);

        return redirect()->to('/')
            ->with('flash-success', '¡Bienvenido de nuevo, ' . $user['name'] . '!');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login');
    }

    /**
     * Formulario "¿Olvidaste tu contraseña?".
     */
    public function forgotPassword()
    {
        if (session()->get('logged_in')) {
            return redirect()->to('/');
        }

        return $this->view('auth/forgot', ['title' => 'Recuperar contraseña']);
    }

    /**
     * Genera el token de recuperación y envía el enlace por correo.
     */
    public function forgotSend()
    {
        $validation = service('validation');
        $validation->setRules([
            'email' => [
                'label' => 'Correo electrónico',
                'rules' => 'required|valid_email',
            ],
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors());
        }

        $email = trim((string) $this->request->getPost('email'));
        $user  = (new UserModel())->findActiveByEmail($email);

        // Mensaje genérico para no revelar si el correo existe.
        if ($user === null) {
            return redirect()->to('/forgot-password')
                ->with('flash-success', 'Si el correo existe, recibirás un enlace de recuperación.');
        }

        $token = bin2hex(random_bytes(32));

        (new UserModel())->update((int) $user['id'], [
            'reset_token'      => $token,
            'reset_expires_at' => date('Y-m-d H:i:s', strtotime('+60 minutes')),
        ]);

        $link  = base_url('reset-password/' . $token);
        $title = $this->empresa['name'] ?? 'Sistema';

        $fromEmail = config('Email')->fromEmail;
        $fromName  = config('Email')->fromName;
        if ($fromEmail === '') {
            $fromEmail = (string) ($this->empresa['email'] ?? '');
        }
        if ($fromName === '') {
            $fromName = (string) $title;
        }

        $subject = 'Recuperación de contraseña — ' . $title;
        $message = '<p>Hola ' . esc($user['name']) . ',</p>'
            . '<p>Recibimos una solicitud para restablecer la contraseña de tu cuenta.</p>'
            . '<p>Haz clic en el siguiente enlace para continuar:</p>'
            . '<p><a href="' . $link . '">' . $link . '</a></p>'
            . '<p>El enlace expira en <b>60 minutos</b>. Si no solicitaste este cambio, ignora este correo.</p>';

        $sent = false;
        try {
            $mailer = \Config\Services::email();
            $mailer->setFrom($fromEmail, $fromName);
            $mailer->setTo($user['email']);
            $mailer->setSubject($subject);
            $mailer->setMessage($message);
            $mailer->setMailType('html');
            $sent = $mailer->send();
        } catch (\Throwable $e) {
            $sent = false;
        }

        if ($sent) {
            return redirect()->to('/forgot-password')
                ->with('flash-success', 'Te enviamos un enlace de recuperación a tu correo. Revisa tu bandeja.');
        }

        // Sin SMTP configurado (XAMPP local): en desarrollo mostramos el enlace.
        if (ENVIRONMENT === 'development') {
            return redirect()->to('/forgot-password')
                ->with('flash-info', 'No se pudo enviar el correo (SMTP sin configurar). Usa este enlace temporal: ' . $link);
        }

        return redirect()->to('/forgot-password')
            ->with('flash-error', 'No se pudo enviar el correo. Contacta al administrador.');
    }

    /**
     * Muestra el formulario de nueva contraseña (desde el enlace).
     */
    public function resetForm(string $token)
    {
        if (session()->get('logged_in')) {
            return redirect()->to('/');
        }

        $user = (new UserModel())->findByResetToken($token);
        if ($user === null) {
            return redirect()->to('/forgot-password')
                ->with('flash-error', 'El enlace es inválido o ya expiró. Solicita uno nuevo.');
        }

        return $this->view('auth/reset', [
            'token' => $token,
            'title' => 'Nueva contraseña',
        ]);
    }

    /**
     * Guarda la nueva contraseña.
     */
    public function resetUpdate()
    {
        $validation = service('validation');
        $validation->setRules([
            'token' => [
                'label' => 'Token',
                'rules' => 'required',
            ],
            'password' => [
                'label' => 'Nueva contraseña',
                'rules' => 'required|min_length[6]|max_length[72]',
            ],
            'password_confirm' => [
                'label' => 'Confirmar contraseña',
                'rules' => 'required|matches[password]',
            ],
        ]);

        if (! $validation->withRequest($this->request)->run()) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $validation->getErrors());
        }

        $token = (string) $this->request->getPost('token');
        $user  = (new UserModel())->findByResetToken($token);

        if ($user === null) {
            return redirect()->to('/forgot-password')
                ->with('flash-error', 'El enlace es inválido o ya expiró. Solicita uno nuevo.');
        }

        (new UserModel())->update((int) $user['id'], [
            'password'          => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'reset_token'       => null,
            'reset_expires_at'  => null,
        ]);

        return redirect()->to('/login')
            ->with('flash-success', 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.');
    }

    private function roleName(int $roleId): string
    {
        $role = (new RoleModel())->find($roleId);

        return $role['name'] ?? '';
    }
}