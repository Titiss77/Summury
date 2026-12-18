<?php

file_put_contents(
    __DIR__ . '/deploy-debug.log',
    date('Y-m-d H:i:s') . ' | METHOD=' . ($_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN')
    . ' | SIZE=' . ($_SERVER['CONTENT_LENGTH'] ?? 'UNKNOWN')
    . PHP_EOL,
    FILE_APPEND
);

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// POST uniquement.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['ok' => false, 'error' => 'POST required']);
}

// Le dossier racine contient app/, public/, system/, vendor/.
$baseDir = realpath(__DIR__ . '/..');

if ($baseDir === false) {
    respond(500, ['ok' => false, 'error' => 'Invalid application directory']);
}

// Le secret est stocké hors du dossier public.
$tokenFile = $baseDir . '/writable/deploy-token.txt';

if (!is_file($tokenFile) || !is_readable($tokenFile)) {
    respond(500, ['ok' => false, 'error' => 'Deployment token is not configured']);
}

$expectedToken = trim((string) file_get_contents($tokenFile));
$providedToken = $_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? '';

if (
    $expectedToken === ''
    || !is_string($providedToken)
    || !hash_equals($expectedToken, $providedToken)
) {
    respond(403, ['ok' => false, 'error' => 'Access denied']);
}

// Vérification de l'empreinte SHA-256.
$expectedHash = $_SERVER['HTTP_X_DEPLOY_SHA256'] ?? '';

if (!is_string($expectedHash) || !preg_match('/^[a-f0-9]{64}$/i', $expectedHash)) {
    respond(400, ['ok' => false, 'error' => 'Invalid SHA256 header']);
}

$zipPath = $baseDir . '/deploy.zip';

if (!is_file($zipPath) || !is_readable($zipPath)) {
    respond(404, ['ok' => false, 'error' => 'Deployment archive not found']);
}

$actualHash = hash_file('sha256', $zipPath);

if (!is_string($actualHash) || !hash_equals(strtolower($expectedHash), strtolower($actualHash))) {
    respond(400, ['ok' => false, 'error' => 'Archive checksum mismatch']);
}

if (!class_exists(ZipArchive::class)) {
    respond(500, ['ok' => false, 'error' => 'PHP ZipArchive extension unavailable']);
}

// Empêcher deux extractions simultanées.
$lockPath = $baseDir . '/writable/deploy.lock';
$lock = fopen($lockPath, 'c');

if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    respond(409, ['ok' => false, 'error' => 'Another deployment is running']);
}

$zip = new ZipArchive();

if ($zip->open($zipPath) !== true) {
    flock($lock, LOCK_UN);
    fclose($lock);
    respond(500, ['ok' => false, 'error' => 'Cannot open deployment archive']);
}

// Vérifier la structure minimale avant de modifier le site.
$requiredFiles = [
    'app/Config/Paths.php',
    'public/index.php',
    'vendor/autoload.php',
    '.htaccess',
];

foreach ($requiredFiles as $requiredFile) {
    if ($zip->locateName($requiredFile) === false) {
        $zip->close();
        flock($lock, LOCK_UN);
        fclose($lock);
        respond(400, ['ok' => false, 'error' => 'Archive is missing a required file']);
    }
}

$protectedFiles = [
    '.env',
];

$protectedDirectories = [
    'writable',
];

$extracted = 0;
$errors = [];

try {
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entryName = $zip->getNameIndex($i);

        if ($entryName === false || $entryName === '') {
            throw new RuntimeException('Invalid archive entry');
        }

        // Uniformiser les séparateurs et bloquer les chemins dangereux.
        $normalized = str_replace('\\', '/', $entryName);

        if (
            str_starts_with($normalized, '/')
            || str_contains($normalized, "\0")
            || preg_match('/^[a-zA-Z]:/', $normalized)
        ) {
            throw new RuntimeException('Unsafe archive path');
        }

        $parts = explode('/', rtrim($normalized, '/'));

        foreach ($parts as $part) {
            if ($part === '..' || $part === '.' || $part === '') {
                throw new RuntimeException('Unsafe archive path');
            }
        }

        // Ne jamais écraser les données et la configuration de production.
        $firstPart = $parts[0];

        if (
            in_array($firstPart, $protectedDirectories, true)
            || in_array($normalized, $protectedFiles, true)
            || $normalized === 'deploy.zip'
        ) {
            continue;
        }

        // Refuser les liens symboliques dans l'archive.
        $opsys = 0;
        $attributes = 0;

        if ($zip->getExternalAttributesIndex($i, $opsys, $attributes)) {
            $unixMode = ($attributes >> 16) & 0170000;

            if ($unixMode === 0120000) {
                throw new RuntimeException('Symbolic links are not allowed');
            }
        }

        $targetPath = $baseDir . '/' . $normalized;

        // Créer les dossiers nécessaires.
        if (str_ends_with($normalized, '/')) {
            if (!is_dir($targetPath) && !mkdir($targetPath, 0755, true) && !is_dir($targetPath)) {
                throw new RuntimeException('Cannot create directory');
            }

            continue;
        }

        $parentDir = dirname($targetPath);

        if (!is_dir($parentDir) && !mkdir($parentDir, 0755, true) && !is_dir($parentDir)) {
            throw new RuntimeException('Cannot create parent directory');
        }

        // Écrire dans un fichier temporaire situé dans le même dossier.
        $temporaryPath = $targetPath . '.deploy-' . bin2hex(random_bytes(6)) . '.tmp';

        $input = $zip->getStream($entryName);

        if ($input === false) {
            throw new RuntimeException('Cannot read archive entry');
        }

        $output = fopen($temporaryPath, 'xb');

        if ($output === false) {
            fclose($input);
            throw new RuntimeException('Cannot create temporary file');
        }

        $copied = stream_copy_to_stream($input, $output);

        fclose($input);

        if ($copied === false || !fflush($output)) {
            fclose($output);
            @unlink($temporaryPath);
            throw new RuntimeException('Incomplete file write');
        }

        fclose($output);

        // Le remplacement d'un fichier est atomique sur le même système de fichiers.
        if (!rename($temporaryPath, $targetPath)) {
            @unlink($temporaryPath);
            throw new RuntimeException('Cannot replace destination file');
        }

        @chmod($targetPath, 0644);
        $extracted++;
    }

    $zip->close();

    // Supprimer l'archive seulement après extraction complète.
    if (!unlink($zipPath)) {
        throw new RuntimeException('Cannot remove deployment archive');
    }

    flock($lock, LOCK_UN);
    fclose($lock);

    respond(200, [
        'ok' => true,
        'extracted_files' => $extracted,
        'timestamp' => date(DATE_ATOM),
    ]);

} catch (Throwable $e) {
    $zip->close();

    flock($lock, LOCK_UN);
    fclose($lock);

    error_log('[DEPLOY] ' . $e->getMessage());

    respond(500, [
        'ok' => false,
        'error' => 'Deployment extraction failed. Check server logs.',
        'files_processed' => $extracted,
    ]);
}