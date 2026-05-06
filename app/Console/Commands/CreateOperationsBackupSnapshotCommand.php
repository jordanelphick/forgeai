<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreateOperationsBackupSnapshotCommand extends Command
{
    protected $signature = 'ops:backup-snapshot';

    protected $description = 'Create JSON backup snapshot for critical operational tables.';

    public function handle(): int
    {
        $tables = (array) config('operations.backup.tables', []);
        if ($tables === []) {
            $this->error('No backup tables configured.');
            return self::FAILURE;
        }

        $snapshot = [
            'manifest' => [
                'generated_at' => now()->toIso8601String(),
                'app' => config('app.name'),
                'table_count' => count($tables),
            ],
            'tables' => [],
        ];

        foreach ($tables as $tableName) {
            if (! is_string($tableName) || $tableName === '') {
                continue;
            }

            $rows = DB::table($tableName)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
            $snapshot['tables'][$tableName] = [
                'row_count' => count($rows),
                'rows' => $rows,
            ];
        }

        $json = json_encode($snapshot, JSON_PRETTY_PRINT);
        if (! is_string($json)) {
            $this->error('Unable to encode backup snapshot.');
            return self::FAILURE;
        }

        $filename = 'backups/ops-snapshot-'.now()->format('Ymd_His').'.json';
        Storage::disk('local')->put($filename, $json);

        $this->info('Backup snapshot created: '.$filename);
        return self::SUCCESS;
    }
}
