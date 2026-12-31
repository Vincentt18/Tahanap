<?php

namespace App\Services;

use RuntimeException;

/**
 * Sends a ZIP file straight to the browser. Nothing is saved on the server, where free hosts limit file sizes.
 * Files are stored without compression, because photos are already compressed.
 */
class StreamedZip
{
    private const int CHUNK_BYTES = 262_144;

    private const int MAX_BYTES = 4_000_000_000;

    private const int MAX_FILES = 65_000;

    /**
     * @var list<array{name: string, path: ?string, contents: string, size: int, checksum: int}>
     */
    private array $entries = [];

    public function addText(string $name, string $contents): void
    {
        $this->entries[] = ['name' => $name, 'path' => null, 'contents' => $contents, 'size' => strlen($contents), 'checksum' => crc32($contents)];
    }

    public function addFile(string $name, string $path): void
    {
        $size = filesize($path);
        $checksum = hash_file('crc32b', $path);

        if ($size === false || $checksum === false) {
            throw new RuntimeException("{$name} could not be read.");
        }

        $this->entries[] = ['name' => $name, 'path' => $path, 'contents' => '', 'size' => $size, 'checksum' => (int) hexdec($checksum)];
    }

    /**
     * The exact size, so the browser can tell when a download was cut off.
     */
    public function size(): int
    {
        $size = 22;
        foreach ($this->entries as $entry) {
            $size += 76 + 2 * strlen($entry['name']) + $entry['size'];
        }

        if ($size > self::MAX_BYTES || count($this->entries) > self::MAX_FILES) {
            throw new RuntimeException('The backup is too large for one ZIP file.');
        }

        return $size;
    }

    public function send(): void
    {
        $directory = '';
        $offset = 0;
        $moment = getdate();
        $time = $moment['hours'] << 11 | $moment['minutes'] << 5 | $moment['seconds'] >> 1;
        $date = ($moment['year'] - 1980) << 9 | $moment['mon'] << 5 | $moment['mday'];

        foreach ($this->entries as $entry) {
            // Bit 11 says that names are in UTF-8. The same details are repeated in the directory at the end.
            $details = pack('vvvvvVVVvv', 10, 0x0800, 0, $time, $date, $entry['checksum'], $entry['size'], $entry['size'], strlen($entry['name']), 0);
            echo pack('V', 0x04034B50).$details.$entry['name'];
            $this->sendContents($entry);

            $directory .= pack('Vv', 0x02014B50, 20).$details.pack('vvvVV', 0, 0, 0, 0, $offset).$entry['name'];
            $offset += 30 + strlen($entry['name']) + $entry['size'];
        }

        $count = count($this->entries);
        echo $directory.pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, strlen($directory), $offset, 0);
    }

    /**
     * @param  array{name: string, path: ?string, contents: string, size: int, checksum: int}  $entry
     */
    private function sendContents(array $entry): void
    {
        if ($entry['path'] === null) {
            echo $entry['contents'];

            return;
        }

        $file = fopen($entry['path'], 'rb');
        $sent = 0;
        while ($file !== false && ! feof($file)) {
            $chunk = (string) fread($file, self::CHUNK_BYTES);
            $sent += strlen($chunk);
            echo $chunk;
            if (ob_get_level() > 0) {
                ob_flush();
            }
            flush();
        }

        // Stopping here leaves the download shorter than announced, so the browser reports it as failed.
        if ($sent !== $entry['size']) {
            throw new RuntimeException("{$entry['name']} changed while the backup was being made.");
        }
        fclose($file);
    }
}
