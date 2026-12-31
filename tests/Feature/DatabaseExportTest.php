<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Room;
use App\Services\DatabaseExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class DatabaseExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_mysql_export_restores_the_same_tables_and_rows(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('This export is only used with MySQL and MariaDB.');
        }

        $text = "It's “Café” \\ 100% ₱ 🏠;\n-- not a comment\r\n\"quoted\"";
        Room::factory()->for(Listing::factory()->state(['title' => 'Ñandú', 'description' => $text]))->create(['pets_allowed' => null]);
        DB::table('password_reset_tokens')->insert(['email' => 'ana@example.com', 'token' => 'private']);
        $export = app(DatabaseExport::class)->create();
        $source = DB::connection();
        $copyName = $source->getDatabaseName().'_restored';
        $server = new PDO("mysql:host={$source->getConfig('host')};port={$source->getConfig('port')};charset=utf8mb4", $source->getConfig('username'), $source->getConfig('password'));

        try {
            $server->exec("drop database if exists `{$copyName}`");
            $server->exec("create database `{$copyName}` character set utf8mb4");
            $server->exec("use `{$copyName}`");
            $statements = $server->query((string) gzdecode($export['contents']));
            while ($statements->nextRowset()) {
                continue;
            }
            $statements->closeCursor();
            $server->exec('set time_zone = @@global.time_zone');

            $tables = $source->getPdo()->query('show tables')->fetchAll(PDO::FETCH_COLUMN);
            $this->assertSame('database.sql.gz', $export['name']);
            $this->assertSame($tables, $server->query('show tables')->fetchAll(PDO::FETCH_COLUMN));
            foreach (array_diff($tables, ['password_reset_tokens']) as $table) {
                $query = "select * from `{$table}`";
                $this->assertSame($source->getPdo()->query($query)->fetchAll(PDO::FETCH_ASSOC), $server->query($query)->fetchAll(PDO::FETCH_ASSOC), $table);
            }
            $this->assertSame($text, $server->query('select description from listings')->fetchColumn());
            $this->assertSame(0, (int) $server->query('select count(*) from password_reset_tokens')->fetchColumn());
        } finally {
            $server->exec("drop database if exists `{$copyName}`");
        }
    }
}
