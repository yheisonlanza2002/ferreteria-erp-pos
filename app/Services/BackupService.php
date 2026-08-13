<?php

namespace App\Services;

use Config\Database;

class BackupService
{
    protected string $backupPath;

    public function __construct(string $backupPath = null)
    {
        $this->backupPath = $backupPath ?? WRITEPATH . 'backups/';
        if (! is_dir($this->backupPath)) {
            mkdir($this->backupPath, 0755, true);
        }
    }

    /**
     * Localiza el binario de MySQL (`mysqldump`/`mysql`) en XAMPP/instalaciones
     * comunes o en PATH. Devuelve el comando a usar.
     */
    public function binary(string $name): string
    {
        $nameL   = strtolower($name);
        $baseDir = rtrim(getenv('XAMPP_ROOT') ?: 'C:\\xampp', '\\/');

        $candidates = [];
        if (DIRECTORY_SEPARATOR === '\\') {
            foreach (["$baseDir\\mysql\\bin", 'C:\\wamp64\\bin\\mysql'] as $base) {
                $candidates[] = rtrim($base, '\\/') . '\\' . $nameL . '.exe';
            }
        }
        $candidates[] = $nameL;

        foreach ($candidates as $c) {
            if (is_file($c)) {
                return $c;
            }
        }

        // Windows: buscar en el PATH del sistema
        if (DIRECTORY_SEPARATOR === '\\') {
            $found = trim((string) @shell_exec('where ' . $nameL . ' 2>NUL'));
            $line  = strtok($found, "\r\n");
            if ($line !== false && $line !== null && is_file($line)) {
                return $line;
            }
        } elseif (is_executable('/usr/bin/' . $nameL)) {
            return '/usr/bin/' . $nameL;
        }

        return $nameL;
    }

    /**
     * Crea un dump de la base de datos usando `mysqldump` y lo comprime (.sql.gz).
     * Devuelve la ruta del archivo creado o null en caso de error.
     * Opciones: --mysqldump-path, --keep (cantidad de archivos a conservar)
     */
    public function createBackup(int $keep = 7, string $mysqldumpPath = null): ?string
    {
        $db = Database::connect();
        $host = $db->hostname ?? '127.0.0.1';
        $port = $db->port ?? '';
        $user = $db->username ?? 'root';
        $pass = $db->password ?? '';
        $name = $db->database ?? '';

        $mysqldump = $mysqldumpPath ?? $this->binary('mysqldump');

        $date = date('Ymd-His');
        $fileBase = $this->backupPath . 'db-backup-' . $date . '.sql';
        $gzFile = $fileBase . '.gz';

        $cmd = escapeshellarg($mysqldump) . ' --single-transaction --quick --lock-tables=false';
        if ($host) {
            $cmd .= ' -h ' . escapeshellarg($host);
        }
        if ($port) {
            $cmd .= ' -P ' . escapeshellarg($port);
        }
        if ($user) {
            $cmd .= ' -u ' . escapeshellarg($user);
        }
        // Avoid exposing password in process list on some systems; fallback to option if necessary
        if ($pass !== '') {
            $cmd .= ' -p' . escapeshellarg($pass);
        }
        $cmd .= ' ' . escapeshellarg($name) . ' > ' . escapeshellarg($fileBase);

        // Ejecutar el mysqldump
        $output = null;
        $returnVar = null;
        @exec($cmd, $output, $returnVar);
        if ($returnVar !== 0) {
            // Falló mysqldump
            @unlink($fileBase);
            return null;
        }

        // Comprimir
        $fpIn = fopen($fileBase, 'rb');
        if ($fpIn === false) {
            @unlink($fileBase);
            return null;
        }
        $fpOut = gzopen($gzFile, 'wb9');
        if ($fpOut === false) {
            fclose($fpIn);
            @unlink($fileBase);
            return null;
        }
        while (! feof($fpIn)) {
            $data = fread($fpIn, 1024 * 512);
            gzwrite($fpOut, $data);
        }
        fclose($fpIn);
        gzclose($fpOut);

        // Remove plain file
        @unlink($fileBase);

        // Rotation: conservar últimos $keep archivos
        $this->rotate($keep);

        return $gzFile;
    }

    protected function rotate(int $keep): void
    {
        $files = glob($this->backupPath . 'db-backup-*.sql.gz');
        if ($files === false) {
            return;
        }
        usort($files, function ($a, $b) {
            return filemtime($b) <=> filemtime($a);
        });
        $toRemove = array_slice($files, $keep);
        foreach ($toRemove as $f) {
            @unlink($f);
        }
    }
}
