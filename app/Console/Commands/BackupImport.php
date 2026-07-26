<?php

namespace App\Console\Commands;

use App\Shared\Services\BackupService;
use Illuminate\Console\Command;

class BackupImport extends Command
{
    protected $signature = 'app:backup:import {file : Ruta al archivo ZIP de backup} {--notes= : Notas opcionales}';
    protected $description = 'Importar/restaurar un backup desde un archivo ZIP';

    public function handle(): int
    {
        $file = $this->argument('file');

        if (! is_file($file)) {
            $this->error("El archivo no existe: {$file}");
            return Command::FAILURE;
        }

        $backupService = new BackupService();

        $this->info("Importando backup desde: {$file}");

        try {
            $log = $backupService->import(
                $file,
                $this->option('notes') ?? 'Importacion via Artisan',
                1
            );

            $this->info("Backup importado exitosamente:");
            $this->info("  Archivo: {$log->file_name}");
            $this->info("  ID: {$log->id}");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Error al importar backup: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}
