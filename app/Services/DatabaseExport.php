<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;

/**
 * Copies the database with PHP alone, for hosts that do not allow other programs such as mysqldump.
 */
class DatabaseExport
{
    /**
     * Tables with short-lived or sign-in data. They are restored empty, so old emails are not sent again.
     */
    private const array EMPTY_TABLES = ['cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'password_reset_tokens', 'sessions'];

    private const int BYTES_PER_INSERT = 200_000;

    /**
     * @return array{name: string, contents: string}
     */
    public function create(): array
    {
        $connection = DB::connection();

        return match ($connection->getDriverName()) {
            'sqlite' => ['name' => 'database.sqlite', 'contents' => $this->copySqlite($connection)],
            'mysql', 'mariadb' => ['name' => 'database.sql.gz', 'contents' => $this->exportMysql($connection)],
            default => throw new RuntimeException('Backups support only MySQL, MariaDB, and SQLite.'),
        };
    }

    private function copySqlite(Connection $connection): string
    {
        $directory = (string) config('backup.path');
        File::ensureDirectoryExists($directory, 0700);
        $path = $directory.'/export-'.Str::random(20).'.tmp';

        try {
            $connection->statement('VACUUM INTO ?', [$path]);
            $copy = new PDO('sqlite:'.$path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $tables = $copy->query("select name from sqlite_master where type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
            foreach (array_intersect(self::EMPTY_TABLES, $tables) as $table) {
                $copy->exec("delete from \"{$table}\"");
            }
            // Deleted rows stay readable in the file until it is rebuilt.
            $copy->exec('VACUUM');
            $copy = null;

            return File::get($path);
        } finally {
            File::delete($path);
        }
    }

    /**
     * Times are written in UTC, so they stay correct on a server with another time zone.
     */
    private function exportMysql(Connection $connection): string
    {
        $pdo = $connection->getPdo();
        $timeZone = $pdo->query('select @@session.time_zone')->fetchColumn();
        $pdo->exec("set time_zone = '+00:00'");

        try {
            return $connection->transaction(fn (): string => $this->writeSql($pdo));
        } finally {
            $pdo->exec('set time_zone = '.$pdo->quote((string) $timeZone));
        }
    }

    private function writeSql(PDO $pdo): string
    {
        $compressor = deflate_init(ZLIB_ENCODING_GZIP);
        $result = '';
        $write = function (string $sql) use ($compressor, &$result): void {
            $result .= deflate_add($compressor, $sql, ZLIB_NO_FLUSH);
        };

        $write("SET NAMES utf8mb4;\nSET time_zone = '+00:00';\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
        $tables = $pdo->query("select table_name as name from information_schema.tables where table_schema = database() and table_type = 'BASE TABLE' order by table_name")
            ->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            $name = '`'.str_replace('`', '``', $table).'`';
            $structure = $pdo->query("show create table {$name}")->fetch(PDO::FETCH_NUM)[1];
            $write("\nDROP TABLE IF EXISTS {$name};\n{$structure};\n");

            if (! in_array($table, self::EMPTY_TABLES, true)) {
                $this->writeRows($pdo, $name, $write);
            }
        }

        $write("\nSET FOREIGN_KEY_CHECKS = 1;\n");

        return $result.deflate_add($compressor, '', ZLIB_FINISH);
    }

    /**
     * @param  callable(string): void  $write
     */
    private function writeRows(PDO $pdo, string $name, callable $write): void
    {
        $rows = $pdo->query("select * from {$name}", PDO::FETCH_NUM);
        $insert = '';

        foreach ($rows as $row) {
            $values = '('.implode(',', array_map(fn (mixed $value): string => match (true) {
                $value === null => 'NULL',
                is_int($value) => (string) $value,
                is_float($value) => json_encode($value, JSON_THROW_ON_ERROR),
                default => $pdo->quote((string) $value),
            }, $row)).')';
            $insert .= $insert === '' ? "INSERT INTO {$name} VALUES\n{$values}" : ",\n{$values}";

            if (strlen($insert) >= self::BYTES_PER_INSERT) {
                $write($insert.";\n");
                $insert = '';
            }
        }

        if ($insert !== '') {
            $write($insert.";\n");
        }
    }
}
