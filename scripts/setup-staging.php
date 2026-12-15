<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Input\ArgvInput;

$root = dirname(__DIR__);
chdir($root);
$environment = $root.'/.env';
$database = $root.'/database/staging.sqlite';

function abortSetup(string $message): never
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}

function exists(string $path): bool
{
    return file_exists($path) || is_link($path);
}

function writeNewFile(string $path, string $contents): void
{
    $file = @fopen($path, 'xb');
    if ($file === false) {
        abortSetup('Tidak dapat membuat '.basename($path).'. Pastikan direktori dapat ditulis dan file belum ada.');
    }

    if (fwrite($file, $contents) !== strlen($contents) || !fflush($file)) {
        fclose($file);
        unlink($path);
        abortSetup('Gagal menyimpan '.basename($path).'.');
    }

    fclose($file);
}

$previousUmask = umask(0077);

if (exists($environment)) {
    $contents = is_file($environment) ? file_get_contents($environment) : false;
    if ($contents === false
        || !preg_match('/^APP_ENV=staging\h*\r?$/m', $contents)
        || !preg_match('~^DB_DATABASE=database/staging\.sqlite\h*\r?$~m', $contents)
        || !preg_match('/^APP_KEY=base64:[A-Za-z0-9+\/]{43}=\h*\r?$/m', $contents)) {
        abortSetup('.env yang ada tidak diubah. Installer ini hanya menerima konfigurasi staging standar dengan APP_KEY yang sudah terisi.');
    }
} else {
    if (exists($database)) {
        abortSetup('Database staging sudah ada. Pulihkan .env dan APP_KEY asli sebelum melanjutkan.');
    }

    $template = $root.'/.env.staging';
    if (!is_file($template) || ($contents = file_get_contents($template)) === false) {
        abortSetup('Template .env.staging tidak tersedia.');
    }

    $key = 'base64:'.base64_encode(random_bytes(32));
    $contents = preg_replace('/^APP_KEY=\h*\r?$/m', 'APP_KEY='.$key, $contents, 1, $replacements);
    if ($replacements !== 1) {
        abortSetup('Template harus memiliki APP_KEY kosong.');
    }

    writeNewFile($environment, $contents);
    echo '.env staging dibuat dengan APP_KEY khusus instalasi ini.'.PHP_EOL;
}

if (!exists($database)) {
    $template = $root.'/database/staging-template.sqlite';
    if (!is_file($template) || ($contents = file_get_contents($template)) === false) {
        abortSetup('Template SQLite staging tidak tersedia.');
    }

    writeNewFile($database, $contents);
    echo 'Database runtime staging disalin dari template bersih.'.PHP_EOL;
}

umask($previousUmask);

if (($argv[1] ?? null) === '--prepare-only') {
    exit(0);
}

passthru('composer install --no-dev --optimize-autoloader --no-interaction', $status);
if ($status !== 0) {
    exit($status);
}

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$config = $app['config'];
$configuredPath = $config->get('database.connections.sqlite.database');
$localKey = Dotenv::parse(file_get_contents($environment))['APP_KEY'] ?? null;
if (!$app->environment('staging') || $config->get('app.debug') !== false
    || $config->get('database.default') !== 'sqlite'
    || $config->get('database.connections.sqlite.url')
    || !in_array($configuredPath, ['database/staging.sqlite', $database], true)
    || !$localKey || $config->get('app.key') !== $localKey
    || $app->environmentFile() !== '.env' || $config->get('session.driver') !== 'database'
    || !in_array($config->get('session.connection'), [null, 'sqlite'], true)) {
    abortSetup('Konfigurasi efektif bukan staging SQLite. Periksa .env, variabel hosting, dan cache konfigurasi.');
}

if (!is_file($database) || is_link($database)) {
    abortSetup('Database staging runtime belum tersedia.');
}

exit($app->handleCommand(new ArgvInput([$root.'/artisan', 'pit:create-super-admin'])));
