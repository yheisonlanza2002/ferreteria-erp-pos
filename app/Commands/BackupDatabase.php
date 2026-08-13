<?php

namespace App\Commands;

use App\Services\BackupService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class BackupDatabase extends BaseCommand
{
    protected $group       = 'maintenance';
    protected $name        = 'backup:db';
    protected $description = 'Genera un backup de la base de datos y lo guarda en writable/backups';

    public function run(array $params = [])
    {
        $keep = CLI::getOption('keep') ?? 7;
        $mysqldump = CLI::getOption('mysqldump-path') ?? 'mysqldump';

        $keep = (int) $keep;

        $svc = new BackupService();
        CLI::write('Creando backup en ' . rtrim(WRITEPATH, '\\/') . '/backups ...', 'yellow');
        $file = $svc->createBackup($keep, $mysqldump);

        if ($file === null) {
            CLI::error('No se pudo crear el backup. ¿`mysqldump` disponible?');
            return;
        }

        CLI::write('Backup creado: ' . $file, 'green');
        CLI::write('Conservando ' . $keep . ' backup(s) más recientes.', 'green');
    }
}
