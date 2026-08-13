<?php

if (! function_exists('current_user')) {
    /**
     * Devuelve los datos del usuario logueado o null.
     */
    function current_user(): ?array
    {
        $session = session();
        if (! $session->get('logged_in')) {
            return null;
        }

        return [
            'id'          => (int) $session->get('user_id'),
            'name'        => $session->get('user_name'),
            'email'       => $session->get('user_email'),
            'username'    => $session->get('user_username'),
            'role_id'     => (int) ($session->get('user_role_id') ?? 0),
            'role_name'   => $session->get('user_role_name'),
            'permissions' => $session->get('user_permissions') ?? [],
            'is_admin'    => (bool) $session->get('is_admin'),
        ];
    }
}

if (! function_exists('user_can')) {
    /**
     * Verifica si el usuario logueado tiene el permiso "modulo.accion".
     */
    function user_can(string $slug): bool
    {
        $user = current_user();
        if ($user === null) {
            return false;
        }
        if ($user['is_admin']) {
            return true;
        }

        return in_array($slug, $user['permissions'], true);
    }
}

if (! function_exists('user_has_role')) {
    /**
     * Verifica si el usuario logueado tiene el rol indicado.
     */
    function user_has_role(string $roleName): bool
    {
        $user = current_user();

        return $user !== null && strtolower($user['role_name']) === strtolower($roleName);
    }
}

if (! function_exists('require_perm')) {
    /**
     * Fuerza el permiso: si no lo tiene, redirige con error (usado en controllers).
     */
    function require_perm(string $slug)
    {
        if (! user_can($slug)) {
            session()->setFlashdata('flash-error', 'No tienes permiso para realizar esta acción.');

            $resp = redirect()->to('/');
            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            if ($method === 'POST') {
                $resp->setStatusCode(303);
            }

            return $resp;
        }

        return null;
    }
}