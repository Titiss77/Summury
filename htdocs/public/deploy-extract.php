<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// À définir dans .env ou en variable d'environnement serveur (jamais en clair dans Git si possible)
$expectedToken = getenv('DEPLOY_TOKEN') ?: ($_ENV['DEPLOY_TOKEN'] ?? 'CHANGE_ME_LONG_RANDOM_TOKEN');
$providedToken = $_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? ($_GET['token'] ?? '');

if ($expectedToken === 'CHANGE_ME_LONG_RANDOM_TOKEN' || !is_string($providedToken) || !hash_equals($expectedToken, $providedToken)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Accès refusé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ($_GET['action'] ?? '') !== 'extract') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

$baseDir = realpath(__DIR__ . '/..'); // Adapte selon l'emplacement de deploy-extract.php (ex: __DIR__ si à la racine du site)
$zipPath = $baseDir . '/deploy.zip';

if ($baseDir === false || !is_file($zipPath)) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Archive deploy.zip introuvable']);
    exit;
}

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Extension PHP ZipArchive indisponible']);
    exit;
}

$zip = new ZipArchive();
if ($zip->open($zipPath) !== true) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Impossible d\'ouvrir deploy.zip']);
    exit;
}

$protectedPrefixes = ['.env', 'writable/'];
$extracted = 0;

for ($i = 0; $i < $zip->numFiles; $i++) {
    $entryName = $zip->getNameIndex($i);
    if ($entryName === false) {
        continue;
    }

    // Protection contre Zip Slip (traversal de chemin)
    $normalized = str_replace('\\', '/', $entryName);
    if (str_contains($normalized, '../') || str_starts_with($normalized, '/')) {
        $zip->close();
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Chemin invalide dans l\'archive : ' . $entryName]);
        exit;
    }

    $isProtected = false;
    foreach ($protectedPrefixes as $prefix) {
        if ($normalized === rtrim($prefix, '/') || str_starts_with($normalized, $prefix)) {
            $isProtected = true;
            break;
        }
    }

    if ($isProtected) {
        continue;
    }

    $targetPath = $baseDir . '/' . $normalized;
    if (str_ends_with($normalized, '/')) {
        if (!is_dir($targetPath)) {
            mkdir($targetPath, 0755, true);
        }
        continue;
    }

    $parentDir = dirname($targetPath);
    if (!is_dir($parentDir)) {
        mkdir($parentDir, 0755, true);
    }

    $stream = $zip->getStream($entryName);
    if ($stream === false) {
        $zip->close();
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Lecture impossible pour ' . $entryName]);
        exit;
    }

    $out = fopen($targetPath, 'wb');
    if ($out === false) {
        fclose($stream);
        $zip->close();
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Écriture impossible pour ' . $entryName]);
        exit;
    }

    stream_copy_to_stream($stream, $out);
    fclose($stream);
    fclose($out);
    $extracted++;
}

$zip->close();
@unlink($zipPath);

echo json_encode([
    'ok' => true,
    'extracted_files' => $extracted,
    'timestamp' => date('c'),
]);