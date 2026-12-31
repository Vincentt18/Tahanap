<?php

namespace Tests\Feature;

use App\Models\AdminAction;
use App\Models\LandlordVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use Tests\TestCase;
use ZipArchive;

/**
 * SQLite cannot be copied inside a transaction, so these tests use their own database file.
 */
class BackupDownloadTest extends TestCase
{
    private string $directory;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = storage_path('framework/testing/backup-download-'.uniqid());
        File::ensureDirectoryExists($this->directory);
        File::put("{$this->directory}/source.sqlite", '');
        config([
            'database.default' => 'backup_source',
            'database.connections.backup_source' => ['driver' => 'sqlite', 'database' => "{$this->directory}/source.sqlite", 'prefix' => '', 'foreign_key_constraints' => true],
            'backup.path' => "{$this->directory}/backups",
        ]);
        $this->artisan('migrate', ['--force' => true]);
        Storage::fake('public');
        Storage::fake(LandlordVerification::DISK);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    protected function tearDown(): void
    {
        DB::purge('backup_source');
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_admin_downloads_the_database_and_uploaded_files_in_one_zip(): void
    {
        $photo = random_bytes(600_000);
        Storage::disk('public')->put('listings/1/room.webp', $photo);
        Storage::disk(LandlordVerification::DISK)->put('verifications/1/id.jpg', 'document');
        DB::table('password_reset_tokens')->insert(['email' => 'ana@example.com', 'token' => 'private-reset-token']);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.backup.download'), ['backup_password' => 'password'])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/zip');
        $contents = $response->streamedContent();

        $this->assertSame((string) strlen($contents), $response->headers->get('Content-Length'));
        File::put("{$this->directory}/download.zip", $contents);
        $archive = new ZipArchive;
        $this->assertTrue($archive->open("{$this->directory}/download.zip", ZipArchive::RDONLY | ZipArchive::CHECKCONS));
        $this->assertSame(4, $archive->numFiles);
        $this->assertSame($photo, $archive->getFromName('files/listings/1/room.webp'));
        $this->assertSame('document', $archive->getFromName('files/verifications/1/id.jpg'));
        $this->assertStringContainsString('phpMyAdmin', $archive->getFromName('RESTORE.txt'));

        $database = $archive->getFromName('database.sqlite');
        $archive->close();
        $this->assertStringNotContainsString('private-reset-token', $database);
        File::put("{$this->directory}/restored.sqlite", $database);
        $restored = new PDO("sqlite:{$this->directory}/restored.sqlite");
        $this->assertSame($this->admin->email, $restored->query('select email from users')->fetchColumn());
        $restored = null;
        $this->assertSame([], File::files("{$this->directory}/backups"), 'Private copies must not stay on the server.');
        $this->assertSame($this->admin->id, AdminAction::query()->where('action', 'backup_downloaded')->sole()->admin_id);
    }

    public function test_backup_needs_an_admin_and_the_right_password(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.backup.download'), ['backup_password' => 'wrong'])
            ->assertSessionHasErrors('backup_password');
        $this->actingAs(User::factory()->create(['role' => 'landlord']))
            ->post(route('admin.backup.download'), ['backup_password' => 'password'])
            ->assertForbidden();
        $this->get(route('admin.backup.show'))->assertForbidden();

        $this->assertDatabaseEmpty('admin_actions');
    }

    public function test_dashboard_reminds_admins_after_a_week_without_a_backup(): void
    {
        $reminder = 'No backup has been made in the last 7 days.';
        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertDontSee($reminder);

        $this->travel(8)->days();
        $this->get(route('admin.dashboard'))->assertSee($reminder);
        $this->get(route('admin.backup.show'))->assertSee('No backup has been made yet.');

        $this->post(route('admin.backup.download'), ['backup_password' => 'password'])->assertOk();
        $this->get(route('admin.dashboard'))->assertDontSee($reminder);

        $this->travel(8)->days();
        $this->get(route('admin.dashboard'))->assertSee($reminder);
        File::ensureDirectoryExists("{$this->directory}/backups");
        File::put("{$this->directory}/backups/tahanap-daily.zip", 'x');
        touch("{$this->directory}/backups/tahanap-daily.zip", now()->getTimestamp());
        $this->get(route('admin.dashboard'))->assertDontSee($reminder);
    }
}
