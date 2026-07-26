<?php

namespace App\Shared\Services;

use App\Shared\Models\BackupLog;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use ZipArchive;

class BackupService
{
    private string $backupDir = 'backups';

    /**
     * Export the database to a ZIP-compressed SQL file.
     *
     * @param string|null $notes Optional notes for the backup log
     * @param int|null $registeredBy The user ID performing the export
     *
     * @return BackupLog
     */
    public function export(string $notes = null, int $registeredBy = null): BackupLog
    {
        $filename = 'backup_' . now()->format('Y-m-d_His') . '.sql';
        $zipFilename = str_replace('.sql', '.zip', $filename);
        $sqlPath = storage_path("app/{$this->backupDir}/{$filename}");
        $zipPath = storage_path("app/{$this->backupDir}/{$zipFilename}");

        $log = BackupLog::create([
            'action' => 'export',
            'file_name' => $zipFilename,
            'file_size' => 0,
            'status' => 'success',
            'notes' => $notes,
            'registered_by' => $registeredBy,
        ]);

        try {
            Storage::makeDirectory($this->backupDir);

            $dbConfig = config('database.connections.' . config('database.default'));
            $host = $dbConfig['host'] ?? '127.0.0.1';
            $port = $dbConfig['port'] ?? '3306';
            $database = $dbConfig['database'];
            $username = $dbConfig['username'];
            $password = $dbConfig['password'] ?? '';

            $cmd = [
                'mysqldump',
                '--host=' . $host,
                '--port=' . $port,
                '--user=' . $username,
                '--single-transaction',
                '--routines',
                '--triggers',
                $database,
            ];

            if ($password) {
                array_splice($cmd, 3, 0, '--password=' . $password);
            }

            $process = Process::fromShellCommandline(implode(' ', $cmd));
            $process->run();

            if (! $process->isSuccessful()) {
                throw new \RuntimeException('mysqldump failed: ' . $process->getErrorOutput());
            }

            file_put_contents($sqlPath, $process->getOutput());

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('No se pudo crear el archivo ZIP.');
            }
            $zip->addFile($sqlPath, $filename);
            $zip->close();

            @unlink($sqlPath);

            $fileSize = filesize($zipPath);

            $log->update([
                'file_size' => $fileSize,
                'status' => 'success',
            ]);

            return $log->fresh();
        } catch (\Exception $e) {
            @unlink($sqlPath);
            @unlink($zipPath);

            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Import a database from a ZIP-compressed SQL file.
     *
     * @param string $zipFile Path to the ZIP file to import
     * @param string|null $notes Optional notes for the backup log
     * @param int|null $registeredBy The user ID performing the import
     *
     * @return BackupLog
     */
    public function import(string $zipFile, string $notes = null, int $registeredBy = null): BackupLog
    {
        $log = BackupLog::create([
            'action' => 'import',
            'file_name' => basename($zipFile),
            'file_size' => is_file($zipFile) ? filesize($zipFile) : 0,
            'status' => 'success',
            'notes' => $notes,
            'registered_by' => $registeredBy,
        ]);

        try {
            $zip = new ZipArchive();
            if ($zip->open($zipFile) !== true) {
                throw new \RuntimeException('No se pudo abrir el archivo ZIP.');
            }

            $sqlFilename = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (str_ends_with($name, '.sql')) {
                    $sqlFilename = $name;
                    break;
                }
            }

            if (! $sqlFilename) {
                throw new \RuntimeException('No se encontro archivo .sql dentro del ZIP.');
            }

            $sqlContent = $zip->getFromName($sqlFilename);
            $zip->close();

            $tempSqlPath = storage_path("app/{$this->backupDir}/temp_import_" . uniqid() . ".sql");
            file_put_contents($tempSqlPath, $sqlContent);

            $dbConfig = config('database.connections.' . config('database.default'));
            $host = $dbConfig['host'] ?? '127.0.0.1';
            $port = $dbConfig['port'] ?? '3306';
            $database = $dbConfig['database'];
            $username = $dbConfig['username'];
            $password = $dbConfig['password'] ?? '';

            $cmd = [
                'mysql',
                '--host=' . $host,
                '--port=' . $port,
                '--user=' . $username,
                $database,
            ];

            if ($password) {
                array_splice($cmd, 3, 0, '--password=' . $password);
            }

            $process = Process::fromShellCommandline(implode(' ', $cmd));
            $process->setInput($sqlContent);
            $process->run();

            @unlink($tempSqlPath);

            if (! $process->isSuccessful()) {
                throw new \RuntimeException('mysql import failed: ' . $process->getErrorOutput());
            }

            $log->update(['status' => 'success']);

            return $log->fresh();
        } catch (\Exception $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Create a manual backup by calling export.
     *
     * @param string|null $notes Optional notes for the backup log
     * @param int|null $registeredBy The user ID performing the backup
     *
     * @return BackupLog
     */
    public function createManual(string $notes = null, int $registeredBy = null): BackupLog
    {
        return $this->export($notes, $registeredBy);
    }

    /**
     * Restore the database from an existing backup log entry.
     *
     * @param int $backupId The backup log ID to restore from
     * @param int|null $registeredBy The user ID performing the restore
     *
     * @return BackupLog
     */
    public function restore(int $backupId, int $registeredBy = null): BackupLog
    {
        $log = BackupLog::findOrFail($backupId);

        if ($log->status !== 'success') {
            throw new \Exception('No se puede restaurar un backup que no esta completado.');
        }

        $zipPath = storage_path("app/{$this->backupDir}/{$log->file_name}");

        if (! is_file($zipPath)) {
            throw new \Exception("Archivo de backup no encontrado: {$log->file_name}");
        }

        return $this->import($zipPath, "Restaurado desde backup #{$backupId}", $registeredBy);
    }

    /**
     * Get paginated backup history.
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getHistory()
    {
        return BackupLog::orderByDesc('created_at')->paginate(15);
    }
}
