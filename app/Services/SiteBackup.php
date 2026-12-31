<?php

namespace App\Services;

use App\Models\AdminAction;
use App\Models\LandlordVerification;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SiteBackup
{
    public const int REMIND_AFTER_DAYS = 7;

    private const string RESTORE_GUIDE = <<<'TEXT'
        HOW TO RESTORE THIS TAHANAP BACKUP

        This file holds private information, such as names, messages, and ID documents. Keep it private.

        1. Database
           MySQL: import database.sql.gz in phpMyAdmin. It replaces the Tahanap tables that are there now.
           SQLite: replace database/database.sqlite with database.sqlite.

        2. Uploaded files (inside the Tahanap folder)
           files/listings       goes to  storage/app/public/listings
           files/verifications  goes to  storage/app/private/verifications

        3. Settings
           Use the same .env file as before. It is not in this backup because it holds passwords.
           With a different APP_KEY, admins cannot use their authenticator app and must reset two-step sign-in.

        TEXT;

    public function __construct(private DatabaseExport $databaseExport) {}

    /**
     * Uploaded photos and verification documents.
     *
     * @return array<string, string> Name in the ZIP file => path on this server
     */
    public function uploadedFiles(): array
    {
        $files = [];
        foreach (['public' => 'listings', LandlordVerification::DISK => 'verifications'] as $diskName => $folder) {
            $disk = Storage::disk($diskName);
            foreach ($disk->allFiles($folder) as $file) {
                $files["files/{$file}"] = $disk->path($file);
            }
        }

        return $files;
    }

    public function zip(): StreamedZip
    {
        $zip = new StreamedZip;
        $database = $this->databaseExport->create();
        $zip->addText('RESTORE.txt', str_replace("\n", "\r\n", self::RESTORE_GUIDE));
        $zip->addText($database['name'], $database['contents']);

        foreach ($this->uploadedFiles() as $name => $path) {
            $zip->addFile($name, $path);
        }

        return $zip;
    }

    /**
     * The newest daily backup on this server or download by an admin.
     */
    public function lastMadeAt(): ?CarbonInterface
    {
        $times = array_map(File::lastModified(...), File::glob(config('backup.path').'/tahanap-*.zip'));
        $download = AdminAction::query()->where('action', 'backup_downloaded')->latest('id')->first();

        if ($download !== null) {
            $times[] = $download->created_at->getTimestamp();
        }

        return $times === [] ? null : Carbon::createFromTimestamp(max($times), config('app.timezone'));
    }

    /**
     * A site without any backup gets its first reminder a week after the first account.
     */
    public function isOverdue(): bool
    {
        $lastMadeAt = $this->lastMadeAt() ?? User::query()->oldest('created_at')->first()?->created_at;

        return $lastMadeAt !== null && $lastMadeAt->isBefore(now()->subDays(self::REMIND_AFTER_DAYS));
    }
}
