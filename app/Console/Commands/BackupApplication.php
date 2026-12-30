<?php

namespace App\Console\Commands;

use App\Models\LandlordVerification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

#[Signature('app:backup')]
#[Description('Back up the database and uploaded files to a ZIP file')]
class BackupApplication extends Command
{
    public function handle(): int
    {
        $directory = (string) config('backup.path');
        $name = 'tahanap-'.now()->format('Y-m-d-His');
        $databaseFile = "{$directory}/{$name}.database.tmp";
        $partialFile = "{$directory}/{$name}.zip.tmp";
        $backupFile = "{$directory}/{$name}.zip";

        try {
            File::ensureDirectoryExists($directory, 0700);
            $databaseName = $this->dumpDatabase($databaseFile);
            $fileCount = $this->createArchive($partialFile, $databaseFile, $databaseName);
            $this->verifyArchive($partialFile, $databaseName, $fileCount);

            if (! File::move($partialFile, $backupFile)) {
                throw new RuntimeException('The finished backup could not be saved.');
            }

            $this->deleteOldBackups($directory, $backupFile);
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Backup failed: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            File::delete([$databaseFile, $partialFile]);
        }

        if (blank(config('backup.password'))) {
            $this->warn('This backup is not encrypted. Set BACKUP_PASSWORD to protect it.');
        }

        $this->info("Backup saved to {$backupFile}");

        return self::SUCCESS;
    }

    private function dumpDatabase(string $path): string
    {
        $connection = DB::connection();

        if ($connection->getDriverName() === 'sqlite') {
            $connection->statement('VACUUM INTO ?', [$path]);

            return 'database.sqlite';
        }

        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Backups support only MySQL, MariaDB, and SQLite.');
        }

        $server = $connection->getConfig('unix_socket')
            ? ['--socket='.$connection->getConfig('unix_socket')]
            : ['--host='.$connection->getConfig('host'), '--port='.$connection->getConfig('port')];

        Process::env(['MYSQL_PWD' => (string) $connection->getConfig('password')])
            ->timeout(900)
            ->run([
                (string) config('backup.mysqldump'),
                ...$server,
                '--user='.$connection->getConfig('username'),
                '--single-transaction',
                '--no-tablespaces',
                '--result-file='.$path,
                (string) $connection->getDatabaseName(),
            ])
            ->throw();

        return 'database.sql';
    }

    private function createArchive(string $path, string $databaseFile, string $databaseName): int
    {
        $archive = new ZipArchive;

        if ($archive->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('The backup file could not be created.');
        }

        $files = [$databaseName => $databaseFile];
        foreach (['public' => 'listings', LandlordVerification::DISK => 'verifications'] as $diskName => $folder) {
            $disk = Storage::disk($diskName);
            foreach ($disk->allFiles($folder) as $file) {
                $files["files/{$file}"] = $disk->path($file);
            }
        }

        $password = (string) config('backup.password');
        if ($password !== '') {
            $archive->setPassword($password);
        }

        foreach ($files as $entryName => $file) {
            $wasAdded = $archive->addFile($file, $entryName)
                && ($password === '' || $archive->setEncryptionName($entryName, ZipArchive::EM_AES_256));

            if (! $wasAdded) {
                throw new RuntimeException("{$entryName} could not be added to the backup.");
            }
        }

        if (! $archive->close()) {
            throw new RuntimeException('The backup file could not be written.');
        }

        return count($files);
    }

    private function verifyArchive(string $path, string $databaseName, int $fileCount): void
    {
        $archive = new ZipArchive;

        if ($archive->open($path, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('The backup file is damaged.');
        }

        $isComplete = $archive->numFiles === $fileCount && ($archive->statName($databaseName)['size'] ?? 0) > 0;
        $archive->close();

        if (! $isComplete) {
            throw new RuntimeException('The backup file is incomplete.');
        }
    }

    private function deleteOldBackups(string $directory, string $newestBackup): void
    {
        $oldestAllowed = now()->subDays(max(1, (int) config('backup.keep_days')))->getTimestamp();

        foreach (File::glob("{$directory}/tahanap-*.zip") as $file) {
            if (basename($file) !== basename($newestBackup) && File::lastModified($file) < $oldestAllowed) {
                File::delete($file);
            }
        }
    }
}
