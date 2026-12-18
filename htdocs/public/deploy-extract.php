<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

const MAX_ARCHIVE_SIZE = 20 * 1024 * 1024;
const MAX_EXTRACTED_SIZE = 100 * 1024 * 1024;
const MAX_ARCHIVE_ENTRIES = 10000;

function respond(int $status, array $data): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
    );

    exit;
}

function removeDirectory(string $directory): void
{
    if (!is_dir($directory) || is_link($directory)) {
        return;
    }

    $items = scandir($directory);

    if ($items === false) {
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $item;

        if (is_dir($path) && !is_link($path)) {
            removeDirectory($path);
        } else {
            @unlink($path);
        }
    }

    @rmdir($directory);
}

function createDirectory(string $directory): void
{
    if (is_dir($directory)) {
        return;
    }

    if (!mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Cannot create directory');
    }
}

function validArchivePath(string $path): bool
{
    if (
        $path === ''
        || str_starts_with($path, '/')
        || str_contains($path, "\0")
        || preg_match('/^[a-zA-Z]:/', $path)
    ) {
        return false;
    }

    $parts = explode('/', rtrim($path, '/'));

    foreach ($parts as $part) {
        if ($part === '' || $part === '.' || $part === '..') {
            return false;
        }
    }

    return true;
}

function isSafeDestination(string $baseDir, string $relativePath): bool
{
    $parts = explode('/', $relativePath);
    $current = $baseDir;

    foreach ($parts as $index => $part) {
        $current .= DIRECTORY_SEPARATOR . $part;

        if (is_link($current)) {
            return false;
        }

        if ($index < count($parts) - 1 && file_exists($current) && !is_dir($current)) {
            return false;
        }
    }

    return true;
}

// --------------------------------------------------
// 1. Vérification de la méthode HTTP
// --------------------------------------------------

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');

    respond(405, [
        'ok' => false,
        'error' => 'POST required',
    ]);
}

// --------------------------------------------------
// 2. Répertoires
// --------------------------------------------------

$baseDir = realpath(__DIR__ . '/..');

if ($baseDir === false) {
    respond(500, [
        'ok' => false,
        'error' => 'Application directory not found',
    ]);
}

$writableDir = $baseDir . '/writable';

if (!is_dir($writableDir) || !is_writable($writableDir)) {
    respond(500, [
        'ok' => false,
        'error' => 'Writable directory unavailable',
    ]);
}

// --------------------------------------------------
// 3. Vérification du token
// --------------------------------------------------

$tokenFile = $writableDir . '/deploy-token.txt';

if (!is_file($tokenFile) || !is_readable($tokenFile)) {
    respond(500, [
        'ok' => false,
        'error' => 'Deployment token is not configured',
    ]);
}

$expectedToken = trim((string) file_get_contents($tokenFile));
$providedToken = $_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '';

if (
    $expectedToken === ''
    || !is_string($providedToken)
    || !hash_equals($expectedToken, $providedToken)
) {
    respond(403, [
        'ok' => false,
        'error' => 'Access denied',
    ]);
}

// --------------------------------------------------
// 4. Vérification SHA256 et taille
// --------------------------------------------------

$expectedHash = $_SERVER['HTTP_X_DEPLOY_SHA256'] ?? '';

if (
    !is_string($expectedHash)
    || !preg_match('/^[a-f0-9]{64}$/i', $expectedHash)
) {
    respond(400, [
        'ok' => false,
        'error' => 'Invalid SHA256 header',
    ]);
}

$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);

if ($contentLength <= 0 || $contentLength > MAX_ARCHIVE_SIZE) {
    respond(413, [
        'ok' => false,
        'error' => 'Invalid archive size',
    ]);
}

if (!class_exists(ZipArchive::class)) {
    respond(500, [
        'ok' => false,
        'error' => 'ZipArchive extension unavailable',
    ]);
}

// --------------------------------------------------
// 5. Verrouillage des déploiements
// --------------------------------------------------

$lock = fopen($writableDir . '/deploy.lock', 'c');

if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    respond(409, [
        'ok' => false,
        'error' => 'Another deployment is running',
    ]);
}

$archivePath = $writableDir . '/deploy-incoming-' . bin2hex(random_bytes(8)) . '.zip';
$stageDir = $writableDir . '/deploy-stage-' . bin2hex(random_bytes(8));
$backupDir = $writableDir . '/deploy-backup-' . bin2hex(random_bytes(8));

$zip = null;
$changedFiles = [];
$archiveReceived = false;

try {
    // --------------------------------------------------
    // 6. Réception du ZIP brut
    // --------------------------------------------------

    $input = fopen('php://input', 'rb');
    $output = fopen($archivePath, 'xb');

    if ($input === false || $output === false) {
        throw new RuntimeException('Cannot receive deployment archive');
    }

    $receivedBytes = stream_copy_to_stream(
        $input,
        $output,
        MAX_ARCHIVE_SIZE + 1
    );

    fclose($input);
    fclose($output);

    if (
        $receivedBytes === false
        || $receivedBytes <= 0
        || $receivedBytes > MAX_ARCHIVE_SIZE
        || $receivedBytes !== $contentLength
    ) {
        throw new RuntimeException('Incomplete or oversized archive');
    }

    $archiveReceived = true;

    // --------------------------------------------------
    // 7. Vérification SHA256
    // --------------------------------------------------

    $actualHash = hash_file('sha256', $archivePath);

    if (
        !is_string($actualHash)
        || !hash_equals(
            strtolower($expectedHash),
            strtolower($actualHash)
        )
    ) {
        throw new RuntimeException('Archive checksum mismatch');
    }

    // --------------------------------------------------
    // 8. Ouverture et validation du ZIP
    // --------------------------------------------------

    $zip = new ZipArchive();

    if ($zip->open($archivePath) !== true) {
        throw new RuntimeException('Cannot open ZIP archive');
    }

    if (
        $zip->numFiles <= 0
        || $zip->numFiles > MAX_ARCHIVE_ENTRIES
    ) {
        throw new RuntimeException('Invalid number of archive entries');
    }

    $requiredFiles = [
        'app/Config/Paths.php',
        'public/index.php',
        'vendor/autoload.php',
        '.htaccess',
    ];

    $foundFiles = [];
    $totalUncompressedSize = 0;

    // Première passe : validation complète avant extraction.
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);

        if (!is_string($name)) {
            throw new RuntimeException('Invalid ZIP entry');
        }

        $name = str_replace('\\', '/', $name);

        if (!validArchivePath($name)) {
            throw new RuntimeException('Unsafe ZIP path');
        }

        $normalized = rtrim($name, '/');
        $parts = explode('/', $normalized);

        // Le déploiement ne doit jamais contenir les données de production.
        if (
            $parts[0] === 'writable'
            || $parts[0] === '.env'
            || $normalized === 'deploy.zip'
        ) {
            throw new RuntimeException('Protected path found in archive');
        }

        $stat = $zip->statIndex($i);

        if ($stat === false) {
            throw new RuntimeException('Cannot inspect ZIP entry');
        }

        $totalUncompressedSize += (int) ($stat['size'] ?? 0);

        if ($totalUncompressedSize > MAX_EXTRACTED_SIZE) {
            throw new RuntimeException('Uncompressed archive is too large');
        }

        // Refuser les liens symboliques.
        $opsys = 0;
        $attributes = 0;

        if ($zip->getExternalAttributesIndex($i, $opsys, $attributes)) {
            $unixMode = ($attributes >> 16) & 0170000;

            if ($unixMode === 0120000) {
                throw new RuntimeException('Symbolic links are forbidden');
            }
        }

        if (!str_ends_with($name, '/')) {
            $foundFiles[$normalized] = true;
        }
    }

    foreach ($requiredFiles as $requiredFile) {
        if (!isset($foundFiles[$requiredFile])) {
            throw new RuntimeException('Required file missing from archive');
        }
    }

    // --------------------------------------------------
    // 9. Extraction dans un dossier temporaire
    // --------------------------------------------------

    createDirectory($stageDir);
    createDirectory($backupDir);

    $stagedFiles = [];

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);

        if (!is_string($name)) {
            throw new RuntimeException('Invalid ZIP entry');
        }

        $name = str_replace('\\', '/', $name);
        $relativePath = rtrim($name, '/');

        $destination = $stageDir . '/' . $relativePath;

        if (str_ends_with($name, '/')) {
            createDirectory($destination);
            continue;
        }

        createDirectory(dirname($destination));

        $input = $zip->getStream($name);

        if ($input === false) {
            throw new RuntimeException('Cannot read ZIP entry');
        }

        $output = fopen($destination, 'xb');

        if ($output === false) {
            fclose($input);
            throw new RuntimeException('Cannot write staged file');
        }

        $copied = stream_copy_to_stream($input, $output);

        fclose($input);
        fclose($output);

        if ($copied === false) {
            throw new RuntimeException('Incomplete extraction');
        }

        $stagedFiles[] = $relativePath;
    }

    $zip->close();
    $zip = null;

    // --------------------------------------------------
    // 10. Installation avec sauvegarde des anciens fichiers
    // --------------------------------------------------

    foreach ($stagedFiles as $relativePath) {
        $source = $stageDir . '/' . $relativePath;
        $target = $baseDir . '/' . $relativePath;
        $backup = $backupDir . '/' . $relativePath;

        if (!isSafeDestination($baseDir, $relativePath)) {
            throw new RuntimeException('Unsafe destination path');
        }

        createDirectory(dirname($target));

        if (is_dir($target)) {
            throw new RuntimeException('File conflicts with existing directory');
        }

        $hadPreviousFile = is_file($target);

        if ($hadPreviousFile) {
            createDirectory(dirname($backup));

            if (!copy($target, $backup)) {
                throw new RuntimeException('Cannot backup existing file');
            }
        }

        $temporaryTarget = $target . '.deploy-' . bin2hex(random_bytes(6));

        if (!copy($source, $temporaryTarget)) {
            throw new RuntimeException('Cannot prepare destination file');
        }

        if (!rename($temporaryTarget, $target)) {
            @unlink($temporaryTarget);
            throw new RuntimeException('Cannot install destination file');
        }

        @chmod($target, 0644);

        $changedFiles[] = [
            'path' => $target,
            'backup' => $backup,
            'had_previous' => $hadPreviousFile,
        ];
    }

    // --------------------------------------------------
    // 11. Nettoyage après réussite
    // --------------------------------------------------

    removeDirectory($stageDir);
    removeDirectory($backupDir);
    @unlink($archivePath);

    flock($lock, LOCK_UN);
    fclose($lock);

    respond(200, [
        'ok' => true,
        'message' => 'Deployment successful',
        'received_bytes' => $receivedBytes,
        'installed_files' => count($changedFiles),
        'timestamp' => date(DATE_ATOM),
    ]);

} catch (Throwable $e) {

    if ($zip instanceof ZipArchive) {
        @$zip->close();
    }

    // --------------------------------------------------
    // 12. Tentative de restauration en cas d'erreur
    // --------------------------------------------------

    $rollbackSuccessful = true;

    foreach (array_reverse($changedFiles) as $changed) {
        $target = $changed['path'];

        if ($changed['had_previous']) {
            $restoreTemp = $target . '.rollback-' . bin2hex(random_bytes(6));

            if (
                !copy($changed['backup'], $restoreTemp)
                || !rename($restoreTemp, $target)
            ) {
                @unlink($restoreTemp);
                $rollbackSuccessful = false;
            }
        } else {
            if (is_file($target) && !unlink($target)) {
                $rollbackSuccessful = false;
            }
        }
    }

    removeDirectory($stageDir);
    removeDirectory($backupDir);
    @unlink($archivePath);

    error_log('[DEPLOY] ' . $e->getMessage());

    flock($lock, LOCK_UN);
    fclose($lock);

    respond(500, [
        'ok' => false,
        'error' => 'Deployment failed',
        'rollback_successful' => $rollbackSuccessful,
        'files_processed' => count($changedFiles),
    ]);
}