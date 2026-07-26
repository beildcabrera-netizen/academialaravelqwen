<?php

namespace App\Console\Commands;

use App\Shared\Services\BackupService;
use Illuminate\Console\Command;

class BackupExport extends Command
{
    protected $signature = 'app:backup:export {--notes= : Notas opcionales para el backup}';
    protected $description = 'Exportar un backup de la base de datos';

    public function handle(): int
    {
        $backupService = new BackupService();

        $this->info('Iniciando exportacion de backup...');

        try {
            $log = $backupService->export(
                $this->option('notes') ?? 'Exportacion via Artisan',
                1
            );

            $this->info("Backup exportado exitosamente:");
            $this->info("  Archivo: {$log->file_name}");
            $this->info("  Tamano: " . number_format($log->file_size / 1024, 1) . " KB");
            $this->info("  ID: {$log->id}");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Error al exportar backup: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}
