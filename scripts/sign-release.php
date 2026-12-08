#!/usr/bin/env php
<?php
/**
 * Release Signing & Integrity Verification CLI for PA SINOVA Starter Kit.
 *
 * Modes:
 *   php scripts/sign-release.php --init-key [--key-dir=/keys] [--force]
 *   php scripts/sign-release.php --sign     [--key=/keys/release-ed25519.key]
 *   php scripts/sign-release.php --verify
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$rootDir = realpath(__DIR__ . '/..');
if ($rootDir === false) {
    fwrite(STDERR, "Failed to resolve repository root.\n");
    exit(1);
}

function pa_cli_arg(array $argv, string $prefix): ?string {
    foreach ($argv as $arg) {
        if ($arg === $prefix) {
            return '';
        }
        if (strpos($arg, $prefix . '=') === 0) {
            return substr($arg, strlen($prefix) + 1);
        }
    }
    return null;
}

function pa_cli_has_flag(array $argv, string $flag): bool {
    return in_array($flag, $argv, true);
}

function pa_cli_canonical_payload(array $manifest): string {
    $filesSha = array();
    if (!empty($manifest['files_sha256']) && is_array($manifest['files_sha256'])) {
        foreach ($manifest['files_sha256'] as $rel => $hex) {
            $k = (string) $rel;
            $v = strtolower(trim((string) $hex));
            if ($k !== '' && $v !== '') {
                $filesSha[$k] = $v;
            }
        }
        ksort($filesSha, SORT_STRING);
    }
    $payload = array(
        'build'        => (string) ($manifest['build'] ?? ''),
        'files_sha256' => (object) $filesSha,
        'repo'         => (string) ($manifest['repo'] ?? ''),
        'version'      => (string) ($manifest['version'] ?? ''),
        'zip_sha256'   => strtolower(trim((string) ($manifest['zip_sha256'] ?? ''))),
    );
    ksort($payload, SORT_STRING);
    return (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function pa_cli_collect_release_files(string $rootDir): array {
    $files = array();

    $wrapper = 'wordpress-plugin-wrapper/pa-sinova-starter.php';
    if (is_file($rootDir . '/' . $wrapper)) {
        $files[] = $wrapper;
    }

    $muFiles = glob($rootDir . '/wordpress-mu-plugins/*.php');
    if (is_array($muFiles)) {
        sort($muFiles, SORT_STRING);
        foreach ($muFiles as $abs) {
            if (is_file($abs)) {
                $files[] = 'wordpress-mu-plugins/' . basename($abs);
            }
        }
    }

    $adminFiles = glob($rootDir . '/wordpress-mu-plugins/admin/*.php');
    if (is_array($adminFiles)) {
        sort($adminFiles, SORT_STRING);
        foreach ($adminFiles as $abs) {
            if (is_file($abs)) {
                $files[] = 'wordpress-mu-plugins/admin/' . basename($abs);
            }
        }
    }

    $assetFiles = glob($rootDir . '/wordpress-mu-plugins/assets/*');
    if (is_array($assetFiles)) {
        sort($assetFiles, SORT_STRING);
        foreach ($assetFiles as $abs) {
            $base = basename($abs);
            if ($base !== '' && $base[0] !== '.' && is_file($abs)) {
                $files[] = 'wordpress-mu-plugins/assets/' . $base;
            }
        }
    }

    $tpl = 'wordpress-templates/beranda-blocks-starter.html';
    if (is_file($rootDir . '/' . $tpl)) {
        $files[] = $tpl;
    }

    $urlMap = 'docs/SINOVA-URL-MAP.csv';
    if (is_file($rootDir . '/' . $urlMap)) {
        $files[] = $urlMap;
    }

    sort($files, SORT_STRING);
    return $files;
}

function pa_cli_extract_pubkeys(string $configPath): array {
    if (!is_file($configPath)) {
        return array();
    }
    $src = (string) file_get_contents($configPath);
    if (!preg_match("/PA_SINOVA_RELEASE_PUBKEYS_B64'\\s*,\\s*'([^']*)'/", $src, $m)) {
        return array();
    }
    $keys = array();
    foreach (explode(',', (string) $m[1]) as $part) {
        $b64 = trim($part);
        if ($b64 !== '') {
            $raw = base64_decode($b64, true);
            if ($raw !== false && strlen($raw) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                $keys[] = $raw;
            }
        }
    }
    return $keys;
}

if (!function_exists('sodium_crypto_sign_keypair')) {
    fwrite(STDERR, "ext-sodium is required for Ed25519 signing/verification.\n");
    exit(1);
}

$modeInit   = pa_cli_has_flag($argv, '--init-key');
$modeSign   = pa_cli_has_flag($argv, '--sign');
$modeVerify = pa_cli_has_flag($argv, '--verify');

if (((int) $modeInit + (int) $modeSign + (int) $modeVerify) !== 1) {
    fwrite(STDERR, "Usage:\n  php scripts/sign-release.php --init-key [--key-dir=/keys] [--force]\n  php scripts/sign-release.php --sign [--key=/keys/release-ed25519.key]\n  php scripts/sign-release.php --verify\n");
    exit(1);
}

if ($modeInit) {
    $keyDir = pa_cli_arg($argv, '--key-dir');
    if ($keyDir === null || $keyDir === '') {
        $home   = (string) getenv('HOME');
        $keyDir = ($home !== '' ? rtrim($home, '/') : '') . '/.pa-sinova-keys';
    }
    $keyDir = rtrim($keyDir, '/\\');
    if (!is_dir($keyDir) && !mkdir($keyDir, 0700, true)) {
        fwrite(STDERR, "Failed to create key directory: {$keyDir}\n");
        exit(1);
    }
    @chmod($keyDir, 0700);
    $secPath = $keyDir . '/release-ed25519.key';
    $pubPath = $keyDir . '/release-ed25519.pub';
    $force   = pa_cli_has_flag($argv, '--force');

    if ((is_file($secPath) || is_file($pubPath)) && !$force) {
        fwrite(STDERR, "Key files already exist in {$keyDir}. Pass --force to overwrite.\n");
        exit(1);
    }

    $kp     = sodium_crypto_sign_keypair();
    $secRaw = sodium_crypto_sign_secretkey($kp);
    $pubRaw = sodium_crypto_sign_publickey($kp);
    $secB64 = base64_encode($secRaw);
    $pubB64 = base64_encode($pubRaw);

    if (file_put_contents($secPath, $secB64 . "\n", LOCK_EX) === false) {
        fwrite(STDERR, "Failed to write secret key file.\n");
        exit(1);
    }
    @chmod($secPath, 0600);
    if (file_put_contents($pubPath, $pubB64 . "\n", LOCK_EX) === false) {
        fwrite(STDERR, "Failed to write public key file.\n");
        exit(1);
    }
    @chmod($pubPath, 0644);
    if (function_exists('sodium_memzero')) {
        sodium_memzero($kp);
        sodium_memzero($secRaw);
        sodium_memzero($secB64);
    }

    fwrite(STDOUT, "Ed25519 keypair created in {$keyDir}\n");
    fwrite(STDOUT, "Public Key (B64): {$pubB64}\n");
    fwrite(STDOUT, "Public Key SHA-256: " . hash('sha256', $pubRaw) . "\n");
    exit(0);
}

if ($modeSign) {
    $keyPath = pa_cli_arg($argv, '--key');
    if ($keyPath === null || $keyPath === '') {
        $home    = (string) getenv('HOME');
        $keyPath = ($home !== '' ? rtrim($home, '/') : '') . '/.pa-sinova-keys/release-ed25519.key';
    }
    if (!is_file($keyPath) || !is_readable($keyPath)) {
        fwrite(STDERR, "Private key not found or unreadable: {$keyPath}\n");
        exit(1);
    }
    $secRaw = base64_decode(trim((string) file_get_contents($keyPath)), true);
    if ($secRaw === false || strlen($secRaw) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
        fwrite(STDERR, "Invalid Ed25519 secret key format.\n");
        exit(1);
    }

    $zipRel  = 'dist/pa-sinova-starter.zip';
    $zipPath = $rootDir . '/' . $zipRel;
    if (!is_file($zipPath)) {
        fwrite(STDERR, "Release archive not found: {$zipRel}. Run sh scripts/build-plugin-zip.sh first.\n");
        exit(1);
    }
    $zipSha = strtolower((string) hash_file('sha256', $zipPath));

    $manifestPath = $rootDir . '/version.json';
    $manifest     = json_decode((string) file_get_contents($manifestPath), true);
    if (!is_array($manifest) || empty($manifest['version'])) {
        fwrite(STDERR, "Invalid version.json.\n");
        exit(1);
    }

    $relFiles    = pa_cli_collect_release_files($rootDir);
    $filesSha256 = array();
    $checksumRows = array(
        $zipRel => $zipSha,
    );
    foreach ($relFiles as $rel) {
        $h = strtolower((string) hash_file('sha256', $rootDir . '/' . $rel));
        $filesSha256[$rel] = $h;
        $checksumRows[$rel] = $h;
    }
    ksort($filesSha256, SORT_STRING);
    ksort($checksumRows, SORT_STRING);

    $checksumLines = array();
    foreach ($checksumRows as $rel => $h) {
        $checksumLines[] = $h . '  ' . $rel;
    }
    $checksumPath = $rootDir . '/dist/CHECKSUMS.sha256';
    if (file_put_contents($checksumPath, implode("\n", $checksumLines) . "\n", LOCK_EX) === false) {
        fwrite(STDERR, "Failed to write dist/CHECKSUMS.sha256\n");
        exit(1);
    }

    $manifest['zip_sha256']   = $zipSha;
    $manifest['files_sha256'] = $filesSha256;
    $manifest['sig_algo']     = 'ed25519';
    $manifest['signed_at']    = gmdate('c');

    $canonical = pa_cli_canonical_payload($manifest);
    $sigRaw    = sodium_crypto_sign_detached($canonical, $secRaw);
    $manifest['signature_ed25519'] = base64_encode($sigRaw);

    if (function_exists('sodium_memzero')) {
        sodium_memzero($secRaw);
    }

    $encoded = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
    if (file_put_contents($manifestPath, $encoded, LOCK_EX) === false) {
        fwrite(STDERR, "Failed to update version.json\n");
        exit(1);
    }

    fwrite(STDOUT, sprintf(
        "Signed release v%s (build %s): %d tracked files, zip SHA-256 %s\n",
        (string) $manifest['version'],
        (string) ($manifest['build'] ?? ''),
        count($filesSha256),
        substr($zipSha, 0, 16) . '...'
    ));
    exit(0);
}

// --verify
$manifestPath = $rootDir . '/version.json';
$manifest     = json_decode((string) file_get_contents($manifestPath), true);
if (!is_array($manifest)) {
    fwrite(STDERR, "FAIL: version.json could not be parsed.\n");
    exit(1);
}

$pubKeys = pa_cli_extract_pubkeys($rootDir . '/wordpress-mu-plugins/00-pa-sinova-config.php');
if (empty($pubKeys)) {
    fwrite(STDERR, "FAIL: PA_SINOVA_RELEASE_PUBKEYS_B64 is empty or missing in 00-pa-sinova-config.php.\n");
    exit(1);
}

$sigB64 = (string) ($manifest['signature_ed25519'] ?? '');
$sigRaw = $sigB64 !== '' ? base64_decode($sigB64, true) : false;
if ($sigRaw === false || strlen($sigRaw) !== SODIUM_CRYPTO_SIGN_BYTES) {
    fwrite(STDERR, "FAIL: Invalid or missing signature_ed25519 in version.json.\n");
    exit(1);
}

$canonical = pa_cli_canonical_payload($manifest);
$sigValid  = false;
foreach ($pubKeys as $pk) {
    if (sodium_crypto_sign_verify_detached($sigRaw, $canonical, $pk)) {
        $sigValid = true;
        break;
    }
}
if (!$sigValid) {
    fwrite(STDERR, "FAIL: Ed25519 signature verification failed for version.json!\n");
    exit(1);
}

$filesSha = (isset($manifest['files_sha256']) && is_array($manifest['files_sha256'])) ? $manifest['files_sha256'] : array();
if (empty($filesSha)) {
    fwrite(STDERR, "FAIL: files_sha256 missing in version.json.\n");
    exit(1);
}
foreach ($filesSha as $rel => $expected) {
    $abs = $rootDir . '/' . ltrim((string) $rel, '/');
    if (!is_file($abs)) {
        fwrite(STDERR, "FAIL: Signed file missing on disk: {$rel}\n");
        exit(1);
    }
    $actual = strtolower((string) hash_file('sha256', $abs));
    if (!hash_equals(strtolower((string) $expected), $actual)) {
        fwrite(STDERR, "FAIL: SHA-256 mismatch for {$rel}\n");
        exit(1);
    }
}

$zipPath = $rootDir . '/dist/pa-sinova-starter.zip';
$zipExp  = strtolower((string) ($manifest['zip_sha256'] ?? ''));
if (!is_file($zipPath) || $zipExp === '') {
    fwrite(STDERR, "FAIL: dist/pa-sinova-starter.zip or zip_sha256 missing.\n");
    exit(1);
}
$zipAct = strtolower((string) hash_file('sha256', $zipPath));
if (!hash_equals($zipExp, $zipAct)) {
    fwrite(STDERR, "FAIL: dist/pa-sinova-starter.zip SHA-256 mismatch (expected {$zipExp}, got {$zipAct}).\n");
    exit(1);
}

$checksumPath = $rootDir . '/dist/CHECKSUMS.sha256';
if (!is_file($checksumPath)) {
    fwrite(STDERR, "FAIL: dist/CHECKSUMS.sha256 missing.\n");
    exit(1);
}
$csLines = file($checksumPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (!is_array($csLines) || empty($csLines)) {
    fwrite(STDERR, "FAIL: dist/CHECKSUMS.sha256 is empty.\n");
    exit(1);
}
foreach ($csLines as $line) {
    if (!preg_match('/^([0-9a-f]{64})  (.+)$/', trim($line), $m)) {
        fwrite(STDERR, "FAIL: Malformed checksum line: {$line}\n");
        exit(1);
    }
    $abs = $rootDir . '/' . $m[2];
    if (!is_file($abs)) {
        fwrite(STDERR, "FAIL: Checksum target missing: {$m[2]}\n");
        exit(1);
    }
    $actual = strtolower((string) hash_file('sha256', $abs));
    if (!hash_equals($m[1], $actual)) {
        fwrite(STDERR, "FAIL: Checksum mismatch in CHECKSUMS.sha256 for {$m[2]}\n");
        exit(1);
    }
}

fwrite(STDOUT, sprintf(
    "VERIFY OK: Ed25519 signature valid | %d manifest files + dist/pa-sinova-starter.zip + %d CHECKSUMS.sha256 entries match.\n",
    count($filesSha),
    count($csLines)
));
exit(0);
