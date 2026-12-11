<?php
/**
 * Builds an upload-ready zip for cPanel:  php deploy/build.php
 *   → build/auraglow-deploy.zip  (app + production vendor/, no .env, no tests, no local DB)
 * Requires composer on this computer. Upload the zip to your hosting home folder and extract it.
 */
$root = dirname(__DIR__);
$stage = "$root/build/auraglow";
$zipPath = "$root/build/auraglow-deploy.zip";

$skip = ['vendor', 'node_modules', 'build', 'tests', '.git', '.env', '.env.backup', '.phpunit.result.cache',
    'database/database.sqlite', 'storage/logs', 'storage/framework/sessions', 'storage/framework/views',
    'storage/framework/cache/data', 'storage/framework/testing', 'public/hot', 'public/storage'];

function rrmdir(string $d): void {
    if (! is_dir($d)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    rmdir($d);
}

echo "Cleaning build/ …\n";
rrmdir("$root/build");
@unlink($zipPath);
mkdir($stage, 0755, true);

echo "Copying project …\n";
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
foreach ($it as $f) {
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
    foreach ($skip as $s) {
        if ($rel === $s || str_starts_with($rel, "$s/")) continue 2;
    }
    $dest = "$stage/$rel";
    $f->isDir() ? @mkdir($dest, 0755, true) : copy($f->getPathname(), $dest);
}
// Empty runtime folders Laravel expects to exist
foreach (['storage/logs', 'storage/framework/sessions', 'storage/framework/views', 'storage/framework/cache/data', 'bootstrap/cache'] as $d) {
    @mkdir("$stage/$d", 0755, true);
    file_put_contents("$stage/$d/.gitignore", "*\n!.gitignore\n");
}

echo "Installing production dependencies (composer install --no-dev) …\n";
passthru('cd ' . escapeshellarg($stage) . ' && composer install --no-dev --optimize-autoloader --no-interaction --no-scripts', $code);
if ($code !== 0) exit("composer failed\n");
@unlink("$stage/bootstrap/cache/packages.php");
@unlink("$stage/bootstrap/cache/services.php");

echo "Zipping …\n";
$zip = new ZipArchive();
$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stage, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
foreach ($it as $f) {
    $rel = 'auraglow/' . str_replace('\\', '/', substr($f->getPathname(), strlen($stage) + 1));
    $f->isDir() ? $zip->addEmptyDir($rel) : $zip->addFile($f->getPathname(), $rel);
}
$zip->close();
printf("Done: %s (%.1f MB)\n", $zipPath, filesize($zipPath) / 1048576);
