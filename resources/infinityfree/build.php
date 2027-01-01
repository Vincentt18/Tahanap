<?php

/*
 * Builds the package for one host in dist, for example: php resources/infinityfree/build.php namecheap
 * The installer and the other files here are the same for every host. Without a name it builds for InfinityFree.
 */

declare(strict_types=1);

const MAX_CODE_BYTES = 1_000_000;
const MAX_FILE_BYTES = 10_000_000;

/** The name of the website folder, and how many bytes of files go into one ZIP file. */
const HOSTS = [
    'infinityfree' => ['folder' => 'htdocs', 'zip_source_bytes' => 16_000_000],
    'namecheap' => ['folder' => 'public_html', 'zip_source_bytes' => PHP_INT_MAX],
];

$root = dirname(__DIR__, 2);
$host = $argv[1] ?? 'infinityfree';
isset(HOSTS[$host]) || exit('Choose one of these hosts: '.implode(', ', array_keys(HOSTS))."\n");
['folder' => $siteFolder, 'zip_source_bytes' => $zipSourceBytes] = HOSTS[$host];

$hostFiles = "{$root}/resources/{$host}";
$dist = "{$root}/dist/{$host}";
$site = "{$dist}/{$siteFolder}";
$app = $site.'/tahanap';

function run(string $command, string $directory): void
{
    echo "> {$command}\n";
    $process = proc_open($command, [1 => STDOUT, 2 => STDERR], $pipes, $directory);
    if (! is_resource($process) || proc_close($process) !== 0) {
        exit("The command failed, so the package is not complete.\n");
    }
}

/** @return iterable<string, SplFileInfo> Relative path => file */
function filesIn(string $directory): iterable
{
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        yield str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1)) => $file;
    }
}

/** @param  list<string>  $skipped */
function copyFolder(string $from, string $to, array $skipped = []): void
{
    foreach (filesIn($from) as $path => $file) {
        foreach ($skipped as $prefix) {
            if (str_starts_with($path, $prefix)) {
                continue 2;
            }
        }
        @mkdir(dirname("{$to}/{$path}"), 0755, true);
        copy($file->getPathname(), "{$to}/{$path}") || exit("{$path} could not be copied.\n");
    }
}

function removeFolder(string $directory): void
{
    if (! is_dir($directory)) {
        return;
    }
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        $file->isDir() && ! $file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($directory);
}

removeFolder($dist);
mkdir($app, 0755, true);

run('npm run build', $root);

foreach (['app', 'config', 'lang', 'routes', 'resources/views'] as $folder) {
    copyFolder("{$root}/{$folder}", "{$app}/{$folder}");
}
copyFolder("{$root}/database/migrations", "{$app}/database/migrations");
foreach (['bootstrap/app.php', 'bootstrap/providers.php', 'composer.json', 'composer.lock', 'artisan', 'database/seeders/AmenitySeeder.php', 'database/seeders/ReferencePointSeeder.php'] as $file) {
    @mkdir(dirname("{$app}/{$file}"), 0755, true);
    copy("{$root}/{$file}", "{$app}/{$file}") || exit("{$file} could not be copied.\n");
}
foreach (['build', 'images'] as $folder) {
    copyFolder("{$root}/public/{$folder}", "{$site}/{$folder}");
}
foreach (['apple-touch-icon.png', 'favicon.ico', 'favicon.svg', 'site.webmanifest'] as $file) {
    copy("{$root}/public/{$file}", "{$site}/{$file}") || exit("{$file} could not be copied.\n");
}
copyFolder(__DIR__.'/htdocs', $site);
copyFolder(__DIR__.'/tahanap', $app, ['photos.htaccess']);
copy("{$hostFiles}/host.php", "{$app}/host.php") || exit("host.php could not be copied.\n");

// Each folder needs a file, because ZIP tools and FTP programs skip empty folders.
foreach (['bootstrap/cache', 'storage/app/private', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $folder) {
    @mkdir("{$app}/{$folder}", 0755, true);
    file_put_contents("{$app}/{$folder}/keep.txt", "This folder must stay.\n");
}
copy(__DIR__.'/tahanap/photos.htaccess', "{$app}/storage/app/public/.htaccess");

// The interactive shell is only useful on a command line, and virus scanners on shared hosts dislike it.
run('composer config platform.php 8.4.1', $app);
run('composer remove laravel/tinker --no-install --no-scripts --no-interaction --quiet', $app);
run('composer install --no-dev --prefer-dist --optimize-autoloader --no-scripts --no-interaction --quiet', $app);

// Running the migrations once also proves that the packaged application starts.
$database = "{$dist}/tables.sqlite";
touch($database);
foreach (['APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'APP_ENV' => 'production', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'CACHE_STORE' => 'array', 'LOG_CHANNEL' => 'stderr'] as $name => $value) {
    putenv("{$name}={$value}");
}
run('"'.PHP_BINARY.'" artisan package:discover --quiet', $app);
run('"'.PHP_BINARY.'" artisan migrate --force --quiet', $app);
$tables = (new PDO("sqlite:{$database}"))->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
file_put_contents("{$app}/database/tables.json", json_encode($tables, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
unlink($database);
// Laravel reads composer.json when it runs commands, so that file stays.
foreach (['artisan', 'composer.lock'] as $file) {
    unlink("{$app}/{$file}");
}

$letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$code = '';
for ($index = 0; $index < 16; $index++) {
    $code .= $letters[random_int(0, strlen($letters) - 1)];
}
file_put_contents("{$app}/setup-code.php", "<?php\n\nreturn '".hash('sha256', $code)."';\n");

// Group the files into ZIP files that stay under the upload limit.
mkdir("{$dist}/zips");
$fileCount = 0;
$groups = [[]];
$groupBytes = 0;
foreach (filesIn($site) as $path => $file) {
    $isCode = in_array(strtolower($file->getExtension()), ['php', 'js', 'html', 'htm'], true);
    if ($file->getSize() > ($isCode ? MAX_CODE_BYTES : MAX_FILE_BYTES)) {
        exit("{$path} is too large for free hosting, which would delete it.\n");
    }
    if ($groupBytes + $file->getSize() > $zipSourceBytes) {
        $groups[] = [];
        $groupBytes = 0;
    }
    $groups[array_key_last($groups)][$path] = $file->getPathname();
    $groupBytes += $file->getSize();
    $fileCount++;
}
foreach ($groups as $index => $files) {
    $zipFile = $dist.'/zips/'.(count($groups) === 1 ? 'tahanap.zip' : sprintf('tahanap-%d-of-%d.zip', $index + 1, count($groups)));
    $zip = new ZipArchive;
    $zip->open($zipFile, ZipArchive::CREATE | ZipArchive::EXCL) === true || exit("{$zipFile} could not be created.\n");
    foreach ($files as $path => $file) {
        $zip->addFile($file, $path);
    }
    $zip->close() || exit("{$zipFile} could not be written.\n");
    $zipSourceBytes === PHP_INT_MAX || filesize($zipFile) < MAX_FILE_BYTES || exit("{$zipFile} is larger than the upload limit. Lower zip_source_bytes.\n");
}

$guide = strtr((string) file_get_contents("{$hostFiles}/START-HERE.txt"), [
    '{{CODE}}' => implode('-', str_split($code, 4)),
    '{{ZIPS}}' => (string) count($groups),
    '{{FILES}}' => number_format($fileCount),
]);
file_put_contents("{$dist}/START-HERE.txt", str_replace("\n", "\r\n", str_replace("\r\n", "\n", $guide)));

echo "Done: {$fileCount} files in dist/{$host}/{$siteFolder}, and ".count($groups)." ZIP file(s) in dist/{$host}/zips.\n";
