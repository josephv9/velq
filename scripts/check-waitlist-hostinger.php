<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('display_errors', '0');
ini_set('log_errors', '0');
set_error_handler(static function (): never {
    throw new RuntimeException('Runtime check failed');
});

function report(string $check, bool $passed): void
{
    fwrite(STDOUT, ($passed ? 'PASS ' : 'FAIL ') . $check . PHP_EOL);
}

$storage = dirname(__DIR__, 2) . '/private';
if (isset($argv[1])) {
    $storage = $argv[1];
}
$credentialsPath = $storage . '/api-credentials.php';
$databasePath = $storage . '/velqnutrition.sqlite';
$listPassed = false;
$sqlitePassed = false;

try {
    if (!is_dir($storage) || is_link($storage) || (fileperms($storage) & 0777) !== 0700
        || !is_file($credentialsPath) || is_link($credentialsPath)
        || (fileperms($credentialsPath) & 0777) !== 0600) {
        throw new RuntimeException('Private permissions check failed');
    }
    $bufferLevel = ob_get_level();
    ob_start();
    try {
        $credentials = require $credentialsPath;
    } finally {
        while (ob_get_level() > $bufferLevel) {
            ob_end_clean();
        }
    }
    $key = is_array($credentials) ? ($credentials['klaviyo_key'] ?? null) : null;
    if (!is_string($key) || $key === '' || preg_match('/[\r\n]/', $key)) {
        throw new RuntimeException('Invalid credential');
    }

    $request = curl_init('https://a.klaviyo.com/api/lists/RYn82G?fields%5Blist%5D=opt_in_process');
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => [
            'Authorization: Klaviyo-API-Key ' . $key,
            'revision: 2026-10-15',
            'Accept: application/vnd.api+json',
        ],
    ]);
    $body = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
    $result = is_string($body) ? json_decode($body, true) : null;
    $listPassed = $status === 200 && ($result['data']['id'] ?? null) === 'RYn82G'
        && ($result['data']['attributes']['opt_in_process'] ?? null) === 'single_opt_in';
} catch (Throwable) {
    // Only report the check result. Credentials, provider responses and paths stay private.
}

try {
    if (!is_file($databasePath) || is_link($databasePath) || !is_writable($databasePath)
        || !is_writable($storage) || !extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('SQLite access check failed');
    }
    $database = new PDO('sqlite:' . $databasePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3,
    ]);
    $database->query('PRAGMA schema_version')->fetchColumn();
    $database->exec('BEGIN IMMEDIATE');
    $database->exec('ROLLBACK');
    $sqlitePassed = true;
} catch (Throwable) {
    // No customer rows are read or changed.
}

report('Hostinger Klaviyo credential can read the single-opt-in Waitlist', $listPassed);
report('Hostinger PDO SQLite can read and acquire a write transaction', $sqlitePassed);
exit($listPassed && $sqlitePassed ? 0 : 1);
