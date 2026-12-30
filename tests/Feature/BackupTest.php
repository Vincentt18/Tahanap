<?php

namespace Tests\Feature;

use App\Models\LandlordVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = storage_path('framework/testing/backup-'.uniqid());
        File::ensureDirectoryExists($this->directory);
        File::put("{$this->directory}/source.sqlite", '');
        config([
            'database.default' => 'backup_source',
            'database.connections.backup_source' => ['driver' => 'sqlite', 'database' => "{$this->directory}/source.sqlite", 'prefix' => ''],
            'backup.path' => "{$this->directory}/backups",
            'backup.password' => null,
        ]);
        DB::statement('create table notes (body text)');
        DB::table('notes')->insert(['body' => 'Keep me']);
        Storage::fake('public');
        Storage::fake(LandlordVerification::DISK);
        Storage::disk('public')->put('listings/1/room.webp', 'photo');
        Storage::disk(LandlordVerification::DISK)->put('verifications/1/id.jpg', 'document');
    }

    protected function tearDown(): void
    {
        DB::purge('backup_source');
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_backup_contains_a_restorable_database_and_uploaded_files(): void
    {
        $this->artisan('app:backup')->assertSuccessful();

        $archive = $this->openBackup();
        $this->assertSame('photo', $archive->getFromName('files/listings/1/room.webp'));
        $this->assertSame('document', $archive->getFromName('files/verifications/1/id.jpg'));
        $restoredPath = "{$this->directory}/restored.sqlite";
        File::put($restoredPath, $archive->getFromName('database.sqlite'));
        $restored = new PDO("sqlite:{$restoredPath}");
        $this->assertSame('Keep me', $restored->query('select body from notes')->fetchColumn());
        $restored = null;
        $archive->close();
        $this->assertCount(1, File::files("{$this->directory}/backups"), 'Temporary files must be removed.');
    }

    public function test_backup_can_be_encrypted(): void
    {
        config(['backup.password' => 'long-secret']);

        $this->artisan('app:backup')->assertSuccessful();

        $archive = $this->openBackup();
        $this->assertFalse(@$archive->getFromName('files/verifications/1/id.jpg'));
        $archive->setPassword('long-secret');
        $this->assertSame('document', $archive->getFromName('files/verifications/1/id.jpg'));
        $archive->close();
    }

    public function test_old_backups_are_deleted_but_other_files_are_kept(): void
    {
        File::ensureDirectoryExists("{$this->directory}/backups");
        foreach (['tahanap-old.zip' => 8, 'tahanap-recent.zip' => 6, 'family-photos.zip' => 90] as $name => $days) {
            File::put("{$this->directory}/backups/{$name}", 'x');
            touch("{$this->directory}/backups/{$name}", now()->subDays($days)->getTimestamp());
        }

        $this->artisan('app:backup')->assertSuccessful();

        $names = array_map(fn ($file): string => $file->getFilename(), File::files("{$this->directory}/backups"));
        $this->assertNotContains('tahanap-old.zip', $names);
        $this->assertContains('tahanap-recent.zip', $names);
        $this->assertContains('family-photos.zip', $names);
        $this->assertCount(3, $names);
    }

    public function test_failed_backup_is_reported(): void
    {
        Exceptions::fake();
        File::put("{$this->directory}/not-a-folder", '');
        config(['backup.path' => "{$this->directory}/not-a-folder"]);

        $this->artisan('app:backup')->assertFailed();

        Exceptions::assertReportedCount(1);
    }

    private function openBackup(): ZipArchive
    {
        $archive = new ZipArchive;
        $this->assertTrue($archive->open(File::glob("{$this->directory}/backups/tahanap-*.zip")[0], ZipArchive::RDONLY));

        return $archive;
    }
}
