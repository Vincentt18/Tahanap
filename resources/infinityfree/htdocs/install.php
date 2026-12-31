<?php

/*
 * Tahanap installer for shared hosting: checks the server, writes tahanap/.env, creates the tables, and adds
 * the first admin. It needs the setup code from START-HERE.txt and deletes itself when it is done.
 */

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\AmenitySeeder;
use Database\Seeders\ReferencePointSeeder;
use Dotenv\Dotenv;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

const FOLDER = __DIR__.'/tahanap';
const ENV_FILE = FOLDER.'/.env';
const CODE_FILE = FOLDER.'/setup-code.php';
const TABLES_FILE = FOLDER.'/database/tables.json';
const PENDING_FILE = FOLDER.'/storage/framework/setup-pending.json';
const MINIMUM_PHP = '8.4.1';
const SECONDS_PER_STEP = 5;

/** A problem the person can fix, shown next to the field it is about. */
final class SetupProblem extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}

function e_(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function isHttps(): bool
{
    return ! in_array($_SERVER['HTTPS'] ?? '', ['', 'off'], true)
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || str_contains($_SERVER['HTTP_CF_VISITOR'] ?? '', '"https"');
}

/** @return list<string> */
function serverProblems(): array
{
    $problems = [];

    if (version_compare(PHP_VERSION, MINIMUM_PHP, '<')) {
        $problems[] = 'PHP '.MINIMUM_PHP.' or later is needed. This server has PHP '.PHP_VERSION.'.';
    }

    foreach (['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'gd', 'hash', 'iconv', 'json', 'mbstring', 'openssl', 'pdo_mysql', 'session', 'tokenizer'] as $extension) {
        if (! extension_loaded($extension)) {
            $problems[] = "The PHP extension “{$extension}” is missing.";
        }
    }

    if (extension_loaded('gd') && ! function_exists('imagewebp')) {
        $problems[] = 'The PHP extension “gd” has no WebP support, which listing photos need.';
    }

    foreach (['hosting.php', 'vendor/autoload.php', 'bootstrap/app.php', 'database/tables.json', 'setup-code.php'] as $file) {
        if (! is_file(FOLDER.'/'.$file)) {
            $problems[] = "The file tahanap/{$file} is missing. Upload the package again.";
        }
    }

    foreach (['bootstrap/cache', 'storage/app/public', 'storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $directory) {
        $path = FOLDER.'/'.$directory;
        if ((! is_dir($path) && ! @mkdir($path, 0755, true)) || ! is_writable($path)) {
            $problems[] = "The folder tahanap/{$directory} cannot be written to.";
        }
    }

    if (! is_writable(FOLDER)) {
        $problems[] = 'The folder tahanap cannot be written to, so the settings cannot be saved.';
    }

    return $problems;
}

function codeMatches(string $code): bool
{
    $hash = is_file(CODE_FILE) ? require CODE_FILE : null;

    return is_string($hash) && hash_equals($hash, hash('sha256', strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code))));
}

/**
 * @param  array<string, mixed>  $post
 * @return array<string, string>
 */
function readForm(array $post): array
{
    $form = [];
    foreach (['code', 'site_url', 'db_host', 'db_name', 'db_user', 'db_password', 'admin_name', 'admin_email', 'admin_password', 'admin_password_again', 'mail_mode', 'mail_host', 'mail_port', 'mail_user', 'mail_password', 'mail_from', 'contact_email', 'contact_phone', 'contact_hours', 'add_places'] as $field) {
        $value = is_string($post[$field] ?? null) ? $post[$field] : '';
        $form[$field] = str_contains($field, 'password') ? $value : trim($value);
    }

    return $form;
}

/**
 * @param  array<string, string>  $form
 * @return array<string, string>
 */
function formErrors(array $form): array
{
    $errors = [];
    $isEmail = fn (string $value): bool => filter_var($value, FILTER_VALIDATE_EMAIL) !== false && strlen($value) <= 255;

    if (preg_match('#^https?://[A-Za-z0-9.-]+(:\d+)?/?$#', $form['site_url']) !== 1) {
        $errors['site_url'] = 'Enter the address without a folder, for example https://tahanap.infinityfreeapp.com';
    }
    foreach (['db_host' => 'the MySQL hostname', 'db_name' => 'the database name', 'db_user' => 'the MySQL username', 'admin_name' => 'a name'] as $field => $label) {
        if ($form[$field] === '') {
            $errors[$field] = "Enter {$label}.";
        }
    }
    if ($form['db_host'] !== '' && preg_match('/^[A-Za-z0-9.-]+(:\d{1,5})?$/', $form['db_host']) !== 1) {
        $errors['db_host'] = 'Copy only the hostname, for example sql123.infinityfree.com';
    }
    if ($form['db_name'] !== '' && preg_match('/^[A-Za-z0-9_$-]{1,64}$/', $form['db_name']) !== 1) {
        $errors['db_name'] = 'Copy the full database name, for example if0_12345678_tahanap';
    }
    if (mb_strlen($form['admin_name']) > 255) {
        $errors['admin_name'] = 'Use a shorter name.';
    }
    if (! $isEmail($form['admin_email'])) {
        $errors['admin_email'] = 'Enter a valid email address.';
    }
    if (mb_strlen($form['admin_password']) < 8) {
        $errors['admin_password'] = 'Use at least 8 characters.';
    } elseif (strlen($form['admin_password']) > 72) {
        $errors['admin_password'] = 'Use at most 72 characters.';
    } elseif ($form['admin_password'] !== $form['admin_password_again']) {
        $errors['admin_password_again'] = 'The two passwords are not the same.';
    }
    if (! in_array($form['mail_mode'], ['smtp', 'later'], true)) {
        $errors['mail_mode'] = 'Choose how emails are sent.';
    }
    if ($form['mail_mode'] === 'smtp') {
        if (preg_match('/^[A-Za-z0-9.-]+$/', $form['mail_host']) !== 1) {
            $errors['mail_host'] = 'Enter the mail server, for example smtp.gmail.com';
        }
        if (! ctype_digit($form['mail_port']) || (int) $form['mail_port'] < 1 || (int) $form['mail_port'] > 65535) {
            $errors['mail_port'] = 'Enter a port number. InfinityFree allows only 587.';
        }
        if ($form['mail_user'] === '') {
            $errors['mail_user'] = 'Enter the username of the email account.';
        }
        if ($form['mail_password'] === '') {
            $errors['mail_password'] = 'Enter the password of the email account.';
        }
        if (! $isEmail($form['mail_from'] !== '' ? $form['mail_from'] : $form['mail_user'])) {
            $errors['mail_from'] = 'Enter the email address that messages come from.';
        }
    }
    if ($form['contact_email'] !== '' && ! $isEmail($form['contact_email'])) {
        $errors['contact_email'] = 'Enter a valid email address, or leave this empty.';
    }
    foreach ($form as $field => $value) {
        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1 || ! mb_check_encoding($value, 'UTF-8')) {
            $errors[$field] = 'This has a character that cannot be used, such as a line break.';
        }
    }

    return $errors;
}

/**
 * @param  array<string, string>  $form
 * @return array<string, string>
 */
function settings(array $form): array
{
    [$host, $port] = [...explode(':', $form['db_host'], 2), '3306'];
    $hasMail = $form['mail_mode'] === 'smtp';
    $isGmail = str_ends_with($form['mail_host'], 'gmail.com');
    $siteHost = (string) parse_url($form['site_url'], PHP_URL_HOST);
    $from = $form['mail_from'] !== '' ? $form['mail_from'] : $form['mail_user'];

    return [
        'APP_NAME' => 'Tahanap',
        'APP_ENV' => 'production',
        'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
        'APP_DEBUG' => 'false',
        'APP_URL' => rtrim($form['site_url'], '/'),
        'APP_LOCALE' => 'en',
        'APP_FALLBACK_LOCALE' => 'en',
        'APP_MAINTENANCE_DRIVER' => 'file',
        'BCRYPT_ROUNDS' => '12',
        'LOG_CHANNEL' => 'daily',
        'LOG_DAILY_DAYS' => '7',
        'LOG_LEVEL' => 'warning',
        'ERROR_ALERT_EMAIL' => $hasMail ? $form['admin_email'] : '',
        'RUN_TASKS_ON_VISITS' => 'true',
        'CONTACT_EMAIL' => $form['contact_email'],
        'CONTACT_PHONE' => $form['contact_phone'],
        'CONTACT_HOURS' => $form['contact_hours'],
        'WALKING_ROUTES_URL' => 'https://routing.openstreetmap.de/routed-foot',
        'WALKING_ROUTES_USER_AGENT' => 'Tahanap',
        'DB_CONNECTION' => 'mysql',
        'DB_HOST' => $host,
        'DB_PORT' => $port,
        'DB_DATABASE' => $form['db_name'],
        'DB_USERNAME' => $form['db_user'],
        'DB_PASSWORD' => $form['db_password'],
        'SESSION_DRIVER' => 'database',
        'SESSION_LIFETIME' => '120',
        'CACHE_STORE' => 'database',
        'QUEUE_CONNECTION' => 'database',
        'FILESYSTEM_DISK' => 'local',
        'BROADCAST_CONNECTION' => 'log',
        'MAIL_MAILER' => $hasMail ? 'smtp' : 'log',
        'MAIL_SCHEME' => $hasMail && $form['mail_port'] === '465' ? 'smtps' : 'smtp',
        'MAIL_HOST' => $hasMail ? $form['mail_host'] : '',
        'MAIL_PORT' => $hasMail ? $form['mail_port'] : '587',
        'MAIL_USERNAME' => $hasMail ? $form['mail_user'] : '',
        // Google shows app passwords in groups of four, but the spaces are not part of the password.
        'MAIL_PASSWORD' => $hasMail ? ($isGmail ? str_replace(' ', '', $form['mail_password']) : $form['mail_password']) : '',
        'MAIL_FROM_ADDRESS' => $hasMail ? $from : 'no-reply@'.$siteHost,
        'MAIL_FROM_NAME' => 'Tahanap',
    ];
}

/** @param  array<string, string>  $settings */
function envText(array $settings): string
{
    $text = "# Written by the Tahanap installer. Keep this file private.\n";
    foreach ($settings as $name => $value) {
        $text .= $name.'='.(preg_match('/^[A-Za-z0-9_.:\/@+=-]*$/', $value) === 1 ? $value : '"'.addcslashes($value, '\\"$').'"')."\n";
    }

    foreach (Dotenv::parse($text) as $name => $value) {
        if ($settings[$name] !== $value) {
            throw new RuntimeException("The setting {$name} could not be saved correctly.");
        }
    }

    return $text;
}

/** @param  array<string, string>  $settings */
function connect(array $settings): PDO
{
    try {
        return new PDO(
            "mysql:host={$settings['DB_HOST']};port={$settings['DB_PORT']};dbname={$settings['DB_DATABASE']};charset=utf8mb4",
            $settings['DB_USERNAME'],
            $settings['DB_PASSWORD'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 15],
        );
    } catch (PDOException $exception) {
        throw match ((int) $exception->getCode()) {
            1045 => new SetupProblem('db_password', 'The database refused this username and password. On InfinityFree the password is your hosting account password, not the one for the client area.'),
            1044, 1049 => new SetupProblem('db_name', 'This database does not exist, or this user cannot open it. Create it in the control panel first and copy its full name.'),
            2002, 2003, 2005, 2006 => new SetupProblem('db_host', 'No database server answered at this hostname. Copy the MySQL hostname from the control panel. It is not “localhost”.'),
            default => new SetupProblem('db_host', 'The database could not be opened: '.$exception->getMessage()),
        };
    }
}

/**
 * Make sure the database is empty or already Tahanap's. Only leftovers of a setup that stopped halfway are removed.
 *
 * @return bool Whether it already holds a finished Tahanap, which is then kept
 */
function prepareDatabase(PDO $database): bool
{
    $tables = $database->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    if ($tables === []) {
        return false;
    }

    $known = json_decode((string) file_get_contents(TABLES_FILE), true, flags: JSON_THROW_ON_ERROR);
    $isOurs = array_diff($tables, $known) === [] && in_array('migrations', $tables, true);
    if (! $isOurs) {
        throw new SetupProblem('db_name', 'This database already has other tables. Create a new, empty database for Tahanap.');
    }

    $hasUsers = in_array('users', $tables, true) && (int) $database->query('SELECT COUNT(*) FROM `users`')->fetchColumn() > 0;
    if (! $hasUsers) {
        $database->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($tables as $table) {
            $database->exec("DROP TABLE `{$table}`");
        }
        $database->exec('SET FOREIGN_KEY_CHECKS=1');

        return false;
    }

    $hasTahanap = (int) $database->query("SELECT COUNT(*) FROM `migrations` WHERE `migration` LIKE '%create_tahanap_domain_tables'")->fetchColumn() > 0;
    if (! $hasTahanap) {
        throw new SetupProblem('db_name', 'This database belongs to another application. Create a new, empty database for Tahanap.');
    }

    return true;
}

/** @param  array<string, string>  $settings */
function bootTahanap(array $settings = []): Application
{
    foreach ($settings as $name => $value) {
        $_ENV[$name] = $_SERVER[$name] = $value;
    }

    $app = tahanap_application(__DIR__);
    $app->make(Kernel::class)->bootstrap();

    return $app;
}

function runCommand(Application $app, string $command, array $options = []): void
{
    $artisan = $app->make(Kernel::class);
    if ($artisan->call($command, $options) !== 0) {
        throw new RuntimeException("The step “{$command}” failed: ".trim($artisan->output()));
    }
}

/** @param  array<string, string>  $settings */
function sendTestEmail(array $settings, string $to): void
{
    ini_set('default_socket_timeout', '15');

    try {
        Mail::raw("Tahanap can send emails.\n\nYou are getting this because the installer at {$settings['APP_URL']} tested your email settings.", fn (Message $message) => $message->to($to)->subject('Tahanap: your email settings work'));
    } catch (Throwable $exception) {
        $isLogin = str_contains($exception->getMessage(), '535') || stripos($exception->getMessage(), 'authenticat') !== false;

        throw $isLogin
            ? new SetupProblem('mail_password', 'The mail server refused this username and password. For Gmail, use an app password, not your normal password.')
            : new SetupProblem('mail_host', 'The test email could not be sent. InfinityFree allows only port 587. You can also choose “Set up emails later”. Details: '.mb_strimwidth($exception->getMessage(), 0, 300, '…'));
    }
}

/**
 * Test everything the person typed. The tables are then created in short steps, because free hosts stop slow pages.
 *
 * @param  array<string, string>  $form
 * @return array<string, mixed> The setup to finish in later requests
 */
function startSetup(array $form): array
{
    $settings = settings($form);
    envText($settings);
    $keepsData = prepareDatabase(connect($settings));
    bootTahanap($settings);

    if ($settings['MAIL_MAILER'] === 'smtp') {
        sendTestEmail($settings, $form['admin_email']);
    }

    $setup = [
        'token' => bin2hex(random_bytes(20)),
        'settings' => $settings,
        'admin_name' => $form['admin_name'],
        'admin_email' => mb_strtolower($form['admin_email']),
        'admin_password' => password_hash($form['admin_password'], PASSWORD_BCRYPT, ['cost' => 12]),
        'adds_places' => $form['add_places'] === '1',
        'keeps_data' => $keepsData,
        'migration' => null,
        'percent' => 0,
    ];
    savePending($setup);

    return $setup;
}

/** @param  array<string, mixed>  $setup */
function savePending(array $setup): void
{
    $text = json_encode($setup, JSON_THROW_ON_ERROR);
    if (file_put_contents(PENDING_FILE, $text, LOCK_EX) !== strlen($text)) {
        throw new RuntimeException('The setup could not be saved in tahanap/storage. Your hosting account may be full.');
    }
}

/** @return array<string, mixed>|null */
function pendingSetup(string $token): ?array
{
    $setup = is_file(PENDING_FILE) ? json_decode((string) file_get_contents(PENDING_FILE), true) : null;

    return is_array($setup) && hash_equals($setup['token'], $token) ? $setup : null;
}

/**
 * Create tables for a few seconds, then let the browser ask for the next step.
 *
 * @param  array<string, mixed>  $setup
 * @return bool Whether the site is ready
 */
function continueSetup(array &$setup): bool
{
    $startedAt = microtime(true);
    $app = bootTahanap($setup['settings']);
    config(['database.connections.mysql.engine' => 'InnoDB']);

    $migrator = $app->make('migrator');
    $wanted = array_keys($migrator->getMigrationFiles([$app->databasePath('migrations')]));
    $finished = fn (): array => $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];

    if ($setup['migration'] !== null && ! in_array($setup['migration'], $finished(), true)) {
        if ($setup['keeps_data']) {
            throw new RuntimeException("The database step {$setup['migration']} was interrupted. Restore your database export before you try again.");
        }
        // The server stopped in the middle of a step, so its half-made tables have to go.
        prepareDatabase(connect($setup['settings']));
    }

    $remaining = array_values(array_diff($wanted, $finished()));
    while ($remaining !== [] && microtime(true) - $startedAt < SECONDS_PER_STEP) {
        $setup['migration'] = array_shift($remaining);
        savePending($setup);
        runCommand($app, 'migrate', ['--force' => true, '--path' => ["database/migrations/{$setup['migration']}.php"]]);
    }

    $setup['migration'] = null;
    $setup['percent'] = (int) round(100 * (1 - count($remaining) / count($wanted)));
    savePending($setup);

    if ($remaining !== []) {
        return false;
    }

    finishSetup($setup);

    return true;
}

/** @param  array<string, mixed>  $setup */
function finishSetup(array $setup): void
{
    DB::transaction(function () use ($setup): void {
        (new AmenitySeeder)->run();
        if ($setup['adds_places']) {
            (new ReferencePointSeeder)->run();
        }

        if ($setup['keeps_data']) {
            // The phone codes were locked with the old APP_KEY, so nobody could use them any more.
            DB::table('users')->update(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => 0]);
        }

        $admin = User::query()->firstOrNew(['email' => $setup['admin_email']]);
        $admin->forceFill([
            'name' => $setup['admin_name'],
            'password' => $setup['admin_password'],
            'role' => 'admin',
            'email_verified_at' => $admin->email_verified_at ?? now(),
            'privacy_accepted_at' => $admin->privacy_accepted_at ?? now(),
            'suspended_at' => null,
            'suspension_reason' => null,
            'suspended_by' => null,
        ])->save();
    });

    if (str_starts_with($setup['settings']['APP_URL'], 'https://') && isHttps()) {
        file_put_contents(FOLDER.'/storage/framework/https-only', '');
    } else {
        @unlink(FOLDER.'/storage/framework/https-only');
    }

    // Last, because this file is what turns the site on and this installer off.
    $envText = envText($setup['settings']);
    if (file_put_contents(ENV_FILE.'.new', $envText, LOCK_EX) !== strlen($envText) || ! rename(ENV_FILE.'.new', ENV_FILE)) {
        throw new RuntimeException('The file tahanap/.env could not be saved. Your hosting account may be full.');
    }
    @chmod(ENV_FILE, 0600);
}

function update(): void
{
    $app = bootTahanap();
    config(['database.connections.mysql.engine' => 'InnoDB']);
    runCommand($app, 'migrate', ['--force' => true]);
    (new AmenitySeeder)->run();
    runCommand($app, 'view:clear');
}

/** @return list<string> Files that must be deleted by hand */
function removeInstaller(): array
{
    return array_values(array_filter(['install.php', 'tahanap/setup-code.php', 'tahanap/storage/framework/setup-pending.json'], function (string $file): bool {
        @unlink(__DIR__.'/'.$file);
        clearstatcache();

        return is_file(__DIR__.'/'.$file);
    }));
}

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

ini_set('display_errors', '0');

$problems = serverProblems();
$isUpdate = is_file(ENV_FILE);
$errors = [];
$form = [
    'site_url' => (isHttps() ? 'https://' : 'http://').preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? ''),
    'mail_mode' => 'smtp', 'mail_host' => 'smtp.gmail.com', 'mail_port' => '587', 'add_places' => '1',
];
$done = null;
$leftovers = [];

$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$setup = $isPost || $isUpdate || ! is_string($_GET['step'] ?? null) ? null : pendingSetup($_GET['step']);
$isBusy = false;

if ($problems === [] && ($isPost || $setup !== null)) {
    $lock = fopen(FOLDER.'/storage/framework/install.lock', 'c');
    if ($isPost) {
        $form = readForm($_POST);
    }

    if ($isPost && ! codeMatches($form['code'])) {
        sleep(1);
        $errors['code'] = 'This setup code is not right. Copy it from START-HERE.txt in the same package.';
    } elseif ($isPost && ! $isUpdate && ($errors = formErrors($form)) !== []) {
        // The messages are shown in the form.
    } elseif ($lock === false || ! flock($lock, LOCK_EX | LOCK_NB)) {
        $isBusy = true;
        $errors = $isPost ? ['general' => 'The setup is already running. Wait a minute, then open the site.'] : [];
    } else {
        ignore_user_abort(true);
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        try {
            require FOLDER.'/hosting.php';

            if ($isUpdate) {
                update();
                $done = 'updated';
            } elseif ($isPost) {
                $setup = startSetup($form);
            } elseif (($setup = pendingSetup($_GET['step'])) !== null && continueSetup($setup)) {
                $done = $setup['keeps_data'] ? 'kept' : 'installed';
            }

            if ($done !== null) {
                $leftovers = removeInstaller();
            }
        } catch (SetupProblem $problem) {
            $errors[$problem->field] = $problem->getMessage();
        } catch (Throwable $exception) {
            $errors['general'] = 'The setup stopped: '.mb_strimwidth($exception->getMessage(), 0, 500, '…').' You can try again.';
        }

        if ($errors !== []) {
            $setup = null;
            @unlink(PENDING_FILE);
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        flock($lock, LOCK_UN);
    }

    if ($errors !== []) {
        http_response_code(422);
    }
}

$nextStep = $done === null && $setup !== null ? '/install.php?step='.$setup['token'] : null;

/** @param  array<string, string>  $attributes */
$field = function (string $name, string $label, string $hint = '', array $attributes = []) use ($form, $errors): string {
    $isPassword = str_contains($name, 'password');
    $attributes += ['type' => $isPassword ? 'password' : 'text', 'autocomplete' => $isPassword ? 'new-password' : 'off'];
    $described = trim(($hint !== '' ? "{$name}-hint " : '').(isset($errors[$name]) ? "{$name}-error" : ''));
    $html = '<div class="field"><label for="'.$name.'">'.e_($label).'</label>';
    $html .= $hint !== '' ? '<p class="hint" id="'.$name.'-hint">'.e_($hint).'</p>' : '';
    $html .= '<input id="'.$name.'" name="'.$name.'"'.($isPassword ? '' : ' value="'.e_($form[$name] ?? '').'"').($described !== '' ? ' aria-describedby="'.$described.'"' : '').(isset($errors[$name]) ? ' aria-invalid="true"' : '');
    foreach ($attributes as $attribute => $value) {
        $html .= ' '.$attribute.($value === '' ? '' : '="'.e_($value).'"');
    }

    return $html.'>'.(isset($errors[$name]) ? '<p class="error" id="'.$name.'-error">'.e_($errors[$name]).'</p>' : '').'</div>';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set up Tahanap</title>
    <?php if ($nextStep !== null) { ?><meta http-equiv="refresh" content="<?= $isBusy ? 5 : 1 ?>;url=<?= e_($nextStep) ?>"><?php } ?>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:#f7f5ef;color:#33484a;font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
        main{max-width:44rem;margin:0 auto;padding:2.5rem 1rem 4rem}
        h1,h2,label,legend{color:#123f42}
        h1{margin:0 0 .25rem;font-size:1.75rem;line-height:1.2}
        h2{margin:0 0 .25rem;font-size:1.15rem}
        p{margin:0 0 .75rem}
        .card{margin-top:1.25rem;padding:1.5rem;border:1px solid #e2ddd0;border-radius:1rem;background:#fff}
        .field{margin-top:1rem}
        .pair{display:grid;gap:0 1rem;grid-template-columns:repeat(auto-fit,minmax(min(15rem,100%),1fr));align-items:end}
        label{display:block;font-weight:600;font-size:.925rem}
        .hint{margin:.1rem 0 0;color:#5c6b6c;font-size:.85rem}
        input:not([type=radio],[type=checkbox]){width:100%;margin-top:.35rem;padding:.6rem .8rem;border:1px solid #8b9796;border-radius:.75rem;background:#fff;color:inherit;font:inherit}
        input:focus-visible,button:focus-visible,a:focus-visible{outline:3px solid #c77d22;outline-offset:1px}
        input[aria-invalid]{border-color:#a3341f}
        .error{margin:.3rem 0 0;color:#a3341f;font-size:.875rem;font-weight:600}
        .alert{margin-top:1.25rem;padding:1rem 1.25rem;border:1px solid #e3b7ad;border-radius:1rem;background:#fdf1ee;color:#8a2a18;overflow-wrap:anywhere}
        .choice{display:flex;gap:.6rem;align-items:flex-start;margin-top:.75rem;font-weight:500}
        .choice input{margin-top:.3rem;flex:none}
        button,.button{display:inline-block;margin-top:1.5rem;padding:.8rem 1.6rem;border:0;border-radius:.8rem;background:#123f42;color:#fff;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
        progress{display:block;width:100%;height:1rem;margin:1rem 0;accent-color:#123f42}
        fieldset{margin:0;padding:0;border:0}
        li{margin:.35rem 0}
        code{padding:.1rem .3rem;border-radius:.3rem;background:#f1eee5;overflow-wrap:anywhere}
    </style>
</head>
<body>
<main>
<?php if ($done !== null) { ?>
    <h1><?= $done === 'updated' ? 'Tahanap is up to date' : 'Tahanap is ready' ?></h1>
    <div class="card">
        <?php if ($done === 'updated') { ?>
            <p>The database matches the new files. Your settings and data were kept.</p>
        <?php } else { ?>
            <p><?= $done === 'kept' ? 'The database already had Tahanap data, so it was kept.' : 'The settings are saved and the database is set up.' ?></p>
            <ol>
                <li>Sign in as <strong><?= e_($setup['admin_email']) ?></strong> with the password you chose.</li>
                <li>For a safer admin account, connect an authenticator app, such as Google Authenticator. Tahanap offers this the first time you sign in. Keep the recovery codes somewhere safe.</li>
                <?php if ($done === 'kept') { ?><li>Admins who used an authenticator app have to set it up again.</li><?php } ?>
                <?php if ($setup['settings']['MAIL_MAILER'] === 'smtp') { ?>
                    <li>Look for the test email in your inbox, and in the spam folder too.</li>
                <?php } else { ?>
                    <li>Emails are off, so new users cannot confirm their address yet. Fill in the <code>MAIL_</code> lines in <code>tahanap/.env</code> and change <code>MAIL_MAILER</code> to <code>smtp</code>.</li>
                <?php } ?>
            </ol>
        <?php } ?>
        <?php if ($leftovers !== []) { ?>
            <p class="error">Delete these files in the file manager now: <?= e_(implode(', ', $leftovers)) ?></p>
        <?php } else { ?>
            <p>The installer deleted itself, so nobody else can run it.</p>
        <?php } ?>
        <a class="button" href="/login">Sign in</a>
    </div>
<?php } elseif ($nextStep !== null) { ?>
    <h1>Setting up Tahanap…</h1>
    <div class="card" role="status">
        <p>Your details work. Tahanap is creating its tables now. This page continues by itself, so keep it open.</p>
        <progress max="100" value="<?= (int) $setup['percent'] ?>" aria-label="Setup progress"><?= (int) $setup['percent'] ?>%</progress>
        <p class="hint">Nothing happening for a minute? <a href="<?= e_($nextStep) ?>">Continue the setup</a></p>
    </div>
<?php } else { ?>
    <h1><?= $isUpdate ? 'Update Tahanap' : 'Set up Tahanap' ?></h1>
    <p><?= $isUpdate ? 'Tahanap is already set up here. This updates the database after you upload new files. Settings and data stay the same.' : 'Fill this in once. Nothing is saved until the database and email settings have been tested.' ?></p>

    <?php if ($problems !== []) { ?>
        <div class="alert" role="alert">
            <strong>This server is not ready yet:</strong>
            <ul><?php foreach ($problems as $problem) { ?><li><?= e_($problem) ?></li><?php } ?></ul>
        </div>
    <?php } else { ?>
        <?php if ($errors !== []) { ?>
            <div class="alert" role="alert"><?= e_($errors['general'] ?? ($isUpdate ? 'Check the setup code.' : 'Check the fields marked below. Passwords are not kept, so type them again.')) ?></div>
        <?php } ?>
        <form method="post" action="/install.php">
            <section class="card">
                <h2>Setup code</h2>
                <p class="hint">This proves that you are the owner of the site.</p>
                <?= $field('code', 'Code from START-HERE.txt', '', ['required' => '']) ?>
            </section>
            <?php if (! $isUpdate) { ?>
                <section class="card">
                    <h2>Website and database</h2>
                    <p class="hint">The database details are in your hosting control panel, under MySQL Databases.</p>
                    <?= $field('site_url', 'Website address', '', ['required' => '', 'inputmode' => 'url']) ?>
                    <div class="pair">
                        <?= $field('db_host', 'MySQL hostname', 'Looks like sql123.infinityfree.com', ['required' => '']) ?>
                        <?= $field('db_name', 'Database name', 'Looks like if0_12345678_tahanap', ['required' => '']) ?>
                        <?= $field('db_user', 'MySQL username', 'Looks like if0_12345678', ['required' => '']) ?>
                        <?= $field('db_password', 'MySQL password', 'Your hosting account password') ?>
                    </div>
                </section>
                <section class="card">
                    <h2>First admin</h2>
                    <div class="pair">
                        <?= $field('admin_name', 'Name', '', ['required' => '', 'maxlength' => '255']) ?>
                        <?= $field('admin_email', 'Email', '', ['required' => '', 'type' => 'email']) ?>
                        <?= $field('admin_password', 'Password', 'At least 8 characters', ['required' => '', 'minlength' => '8']) ?>
                        <?= $field('admin_password_again', 'Password again', '', ['required' => '', 'minlength' => '8']) ?>
                    </div>
                </section>
                <section class="card">
                    <h2>Emails</h2>
                    <p class="hint">New users must confirm their email before they can contact landlords, so the site needs this to be useful.</p>
                    <fieldset>
                        <label class="choice"><input type="radio" name="mail_mode" value="smtp" <?= ($form['mail_mode'] ?? '') !== 'later' ? 'checked' : '' ?>> Send emails with Gmail or another mail service</label>
                        <label class="choice"><input type="radio" name="mail_mode" value="later" <?= ($form['mail_mode'] ?? '') === 'later' ? 'checked' : '' ?>> Set up emails later (the boxes below are ignored)</label>
                    </fieldset>
                    <div class="pair">
                        <?= $field('mail_host', 'Mail server') ?>
                        <?= $field('mail_port', 'Port', 'InfinityFree allows only 587', ['inputmode' => 'numeric']) ?>
                        <?= $field('mail_user', 'Username', 'For Gmail, the full Gmail address') ?>
                        <?= $field('mail_password', 'Password', 'For Gmail, a 16-letter app password') ?>
                    </div>
                    <?= $field('mail_from', 'Sender address', 'Leave empty to use the username above') ?>
                </section>
                <section class="card">
                    <h2>Public details (optional)</h2>
                    <p class="hint">Everyone can see these on the contact page.</p>
                    <div class="pair">
                        <?= $field('contact_email', 'Contact email') ?>
                        <?= $field('contact_phone', 'Contact phone') ?>
                    </div>
                    <?= $field('contact_hours', 'Contact hours', 'For example: Mon–Fri, 9 AM–5 PM') ?>
                    <label class="choice"><input type="checkbox" name="add_places" value="1" <?= ($form['add_places'] ?? '') === '1' ? 'checked' : '' ?>> Add four places to search near: UP Diliman, Ateneo, Miriam College, and Eastwood City</label>
                </section>
            <?php } ?>
            <button type="submit"><?= $isUpdate ? 'Update the database' : 'Install Tahanap' ?></button>
            <p class="hint">This can take up to a minute. Press the button only once.</p>
        </form>
    <?php } ?>
<?php } ?>
</main>
</body>
</html>
