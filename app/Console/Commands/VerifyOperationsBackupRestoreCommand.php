<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VerifyOperationsBackupRestoreCommand extends Command
{
    protected $signature = 'ops:verify-backup-restore {--path=}';

    protected $description = 'Verify latest operations backup payload is readable and structurally restorable.';

    public function handle(): int
    {
        $path = $this->option('path');
        if (! is_string($path) || trim($path) === '') {
            $path = $this->resolveLatestBackupPath();
        }

        if (! is_string($path) || ! Storage::disk('local')->exists($path)) {
            $this->error('Backup snapshot not found.');
            return self::FAILURE;
        }

        $payload = Storage::disk('local')->get($path);
        $decoded = json_decode($payload, true);
        if (! is_array($decoded) || ! isset($decoded['manifest'], $decoded['tables'])) {
            $this->error('Backup payload format is invalid.');
            return self::FAILURE;
        }

        $tables = (array) config('operations.backup.tables', []);
        foreach ($tables as $tableName) {
            if (! isset($decoded['tables'][$tableName])) {
                $this->error("Missing table in backup payload: {$tableName}");
                return self::FAILURE;
            }

            $tablePayload = $decoded['tables'][$tableName];
            if (! is_array($tablePayload) || ! isset($tablePayload['row_count'], $tablePayload['rows'])) {
                $this->error("Invalid table payload shape: {$tableName}");
                return self::FAILURE;
            }

            if (! is_array($tablePayload['rows'])) {
                $this->error("Rows payload must be an array: {$tableName}");
                return self::FAILURE;
            }

            $liveCount = DB::table($tableName)->count();
            $backupCount = (int) $tablePayload['row_count'];
            if ($backupCount < 0 || $backupCount > max($liveCount + 1000, 1000)) {
                $this->error("Backup row count is invalid for {$tableName}.");
                return self::FAILURE;
            }
        }

        $this->info('Backup verification passed for '.$path);
        return self::SUCCESS;
    }

    private function resolveLatestBackupPath(): ?string
    {
        $files = collect(Storage::disk('local')->files('backups'))
            ->filter(fn ($file) => str_starts_with($file, 'backups/ops-snapshot-') && str_ends_with($file, '.json'))
            ->sort()
            ->values();

        return $files->last();
    }
}
