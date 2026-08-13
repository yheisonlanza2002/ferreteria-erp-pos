<?php

namespace App\Controllers;

use App\Services\BackupService;

class Backups extends BaseController
{
    public function index()
    {
        if ($denied = require_perm('backups.create')) {
            return $denied;
        }

        $path = WRITEPATH . 'backups/';
        $files = [];
        foreach (glob($path . '*') as $f) {
            $files[] = [
                'name' => basename($f),
                'size' => filesize($f),
                'mtime'=> filemtime($f),
            ];
        }

        usort($files, fn($a,$b) => $b['mtime'] <=> $a['mtime']);

        return $this->view('backups/index', ['files' => $files]);
    }

    /**
     * Genera una copia nueva de la base de datos (POST).
     */
    public function crear()
    {
        if ($denied = require_perm('backups.create')) {
            return $denied;
        }

        $file = (new BackupService())->createBackup(7);

        if ($file === null) {
            return redirect()->to('/backups')->with('flash-error', 'No se pudo crear el backup. Revisa que `mysqldump` esté disponible.');
        }

        return redirect()->to('/backups')->with('flash-success', 'Backup creado: ' . basename($file));
    }

    public function download(string $name)
    {
        if ($denied = require_perm('backups.create')) {
            return $denied;
        }

        $file = WRITEPATH . 'backups/' . basename($name);
        if (! is_file($file)) {
            session()->setFlashdata('flash-error', 'Archivo no encontrado.');
            return redirect()->to('/backups');
        }

        return $this->response->download($file, null);
    }

    public function upload()
    {
        if ($denied = require_perm('backups.create')) {
            return $denied;
        }

        $file = $this->request->getFile('backup');
        if (! $file || ! $file->isValid()) {
            session()->setFlashdata('flash-error', 'Archivo inválido.');
            return redirect()->to('/backups');
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['gz', 'sql'], true)) {
            session()->setFlashdata('flash-error', 'Sólo se permiten .sql o .sql.gz');
            return redirect()->to('/backups');
        }

        $target = WRITEPATH . 'backups/' . $file->getName();
        $file->move(WRITEPATH . 'backups/', $file->getName());

        session()->setFlashdata('flash-success', 'Backup subido correctamente.');
        return redirect()->to('/backups');
    }

    public function restore(string $name)
    {
        if ($denied = require_perm('backups.restore')) {
            return $denied;
        }

        $file = WRITEPATH . 'backups/' . basename($name);
        if (! is_file($file)) {
            session()->setFlashdata('flash-error', 'Archivo no encontrado.');
            return redirect()->to('/backups');
        }

        // Descomprimir si es .gz y crear un temporal
        $tmp = tempnam(sys_get_temp_dir(), 'dbrestore_');
        $written = false;
        if (str_ends_with($file, '.gz')) {
            $gz = gzopen($file, 'rb');
            if ($gz) {
                $out = fopen($tmp, 'wb');
                while (! gzeof($gz)) {
                    fwrite($out, gzread($gz, 1024 * 512));
                }
                gzclose($gz);
                fclose($out);
                $written = true;
            }
        } else {
            if (copy($file, $tmp)) {
                $written = true;
            }
        }

        if (! $written) {
            @unlink($tmp);
            session()->setFlashdata('flash-error', 'No se pudo preparar el archivo para restauración.');
            return redirect()->to('/backups');
        }

        $db = \Config\Database::connect();
        $host = $db->hostname ?? '127.0.0.1';
        $port = $db->port ?? '';
        $user = $db->username ?? 'root';
        $pass = $db->password ?? '';
        $nameDb = $db->database ?? '';

        $mysql = (new BackupService())->binary('mysql');

        $cmd = escapeshellarg($mysql) . ' -h ' . escapeshellarg($host);
        if ($port) {
            $cmd .= ' -P ' . escapeshellarg($port);
        }
        $cmd .= ' -u ' . escapeshellarg($user);
        if ($pass !== '') {
            $cmd .= ' -p' . escapeshellarg($pass);
        }
        $cmd .= ' ' . escapeshellarg($nameDb) . ' < ' . escapeshellarg($tmp);

        $output = null;
        $ret = null;
        @exec($cmd, $output, $ret);

        @unlink($tmp);

        if ($ret !== 0) {
            session()->setFlashdata('flash-error', 'La restauración falló. Revisa que `mysql` esté disponible y que el archivo sea válido.');
        } else {
            session()->setFlashdata('flash-success', 'Restauración completada correctamente.');
        }

        return redirect()->to('/backups');
    }
}
