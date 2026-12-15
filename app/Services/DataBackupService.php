<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PharData;
use RuntimeException;

final class DataBackupService
{
    /**
     * Create a full snapshot of database rows and files on the private/public disks.
     *
     * @return array{path: string, tables: int, rows: int, files: int}
     */
    public function create(): array
    {
        $createdAt = now();
        $backupId = $createdAt->format('Ymd-His').'-'.bin2hex(random_bytes(4));
        $workRoot = storage_path('app/backup-work/'.$backupId);
        $snapshotRoot = $workRoot.'/snapshot';
        $tarPath = $workRoot.'.tar';
        $gzipPath = $tarPath.'.gz';
        $filename = 'payroll-full-backup-'.$createdAt->format('Ymd-His').'-'.substr($backupId, -8).'.tar.gz';
        $destination = 'backups/'.$filename;

        File::ensureDirectoryExists($snapshotRoot);

        try {
            [$tables, $rows] = $this->writeDatabaseSnapshot($snapshotRoot.'/database.jsonl');
            $privateFiles = $this->copyDiskFiles('local', $snapshotRoot.'/files/private', true);
            $publicFiles = $this->copyDiskFiles('public', $snapshotRoot.'/files/public', false);

            $manifest = [
                'format' => 'payroll-full-backup-v1',
                'created_at' => $createdAt->toIso8601String(),
                'application_version' => app()->version(),
                'database_connection' => DB::getDefaultConnection(),
                'database_driver' => DB::connection()->getDriverName(),
                'tables' => $tables,
                'row_count' => $rows,
                'files' => [
                    'private' => $privateFiles,
                    'public' => $publicFiles,
                ],
            ];
            $manifestContents = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (file_put_contents($snapshotRoot.'/manifest.json', $manifestContents) === false) {
                throw new RuntimeException('Manifest backup gagal ditulis.');
            }

            $archive = new PharData($tarPath, 0, null, \Phar::TAR);
            $archive->buildFromDirectory($snapshotRoot);
            $archive->compress(\Phar::GZ);
            unset($archive);

            if (! is_file($gzipPath)) {
                throw new RuntimeException('Arsip backup tidak berhasil dibuat.');
            }

            $stream = fopen($gzipPath, 'rb');
            if ($stream === false) {
                throw new RuntimeException('Arsip backup tidak dapat dibaca.');
            }

            try {
                $stored = Storage::disk('local')->put($destination, $stream);
            } finally {
                fclose($stream);
            }

            if (! $stored) {
                throw new RuntimeException('Arsip backup gagal disimpan pada penyimpanan privat.');
            }

            return [
                'path' => $destination,
                'tables' => count($tables),
                'rows' => $rows,
                'files' => $privateFiles + $publicFiles,
            ];
        } finally {
            File::deleteDirectory($workRoot);
            foreach ([$tarPath, $gzipPath] as $temporaryArchive) {
                if (is_file($temporaryArchive)) {
                    unlink($temporaryArchive);
                }
            }
        }
    }

    public function deleteExpired(int $retentionMonths): int
    {
        $cutoff = now()->subMonthsNoOverflow($retentionMonths);
        $disk = Storage::disk('local');
        $deleted = 0;

        foreach ($disk->files('backups') as $path) {
            if (! preg_match('/^backups\/payroll-full-backup-(\d{8}-\d{6})-[a-f0-9]{8}\.tar\.gz$/', $path, $matches)) {
                continue;
            }

            $createdAt = CarbonImmutable::createFromFormat('!Ymd-His', $matches[1]);
            if ($createdAt && $createdAt->lt($cutoff)) {
                if (! $disk->delete($path)) {
                    throw new RuntimeException("Backup lama {$path} gagal dihapus.");
                }
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * @return array{0: list<array{name: string, columns: list<array<string, mixed>>}>, 1: int}
     */
    private function writeDatabaseSnapshot(string $path): array
    {
        $schema = Schema::connection(DB::getDefaultConnection());
        $connection = DB::connection();
        $schemaName = in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
            ? $connection->getDatabaseName()
            : null;
        $tableDetails = [];
        $rowCount = 0;
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('File data backup gagal dibuat.');
        }

        try {
            DB::transaction(function () use ($schema, $schemaName, $handle, &$tableDetails, &$rowCount): void {
                $viewNames = array_column($schema->getViews($schemaName), 'name');

                foreach ($schema->getTables($schemaName) as $tableInfo) {
                    $table = $tableInfo['name'];
                    if (in_array($table, $viewNames, true)) {
                        continue;
                    }

                    $columns = $schema->getColumns($table);
                    $tableDetails[] = [
                        'name' => $table,
                        'columns' => array_map(
                            fn (array $column): array => array_intersect_key($column, array_flip(['name', 'type', 'nullable', 'default', 'auto_increment'])),
                            $columns,
                        ),
                    ];

                    foreach (DB::table($table)->cursor() as $row) {
                        $line = json_encode(
                            ['table' => $table, 'row' => (array) $row],
                            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
                        );
                        if (fwrite($handle, $line."\n") === false) {
                            throw new RuntimeException("Data tabel {$table} gagal ditulis ke backup.");
                        }
                        $rowCount++;
                    }
                }
            });
        } finally {
            fclose($handle);
        }

        return [$tableDetails, $rowCount];
    }

    private function copyDiskFiles(string $diskName, string $destinationRoot, bool $excludeBackups): int
    {
        $disk = Storage::disk($diskName);
        $copied = 0;

        foreach ($disk->allFiles() as $relativePath) {
            $relativePath = str_replace('\\', '/', $relativePath);
            if ($excludeBackups && ($relativePath === 'backups' || str_starts_with($relativePath, 'backups/'))) {
                continue;
            }
            if (str_starts_with($relativePath, '/') || in_array('..', explode('/', $relativePath), true)) {
                throw new RuntimeException("Lokasi file {$relativePath} tidak valid untuk backup.");
            }

            $source = $disk->path($relativePath);
            $destination = $destinationRoot.'/'.$relativePath;
            File::ensureDirectoryExists(dirname($destination));
            if (! is_file($source) || ! copy($source, $destination)) {
                throw new RuntimeException("File {$relativePath} gagal disalin ke backup.");
            }
            $copied++;
        }

        return $copied;
    }
}
