<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$manifestContents = file_get_contents($root.'/manifest.json');
$manifest = is_string($manifestContents) ? json_decode($manifestContents, true) : null;
$registryId = is_array($manifest) ? ($manifest['registry_id'] ?? null) : null;
$version = is_array($manifest) ? ($manifest['version'] ?? null) : null;

if (!is_string($registryId) || !is_string($version) || $registryId === '' || $version === '') {
    fwrite(STDERR, "manifest.json must contain string registry_id and version values.\n");
    exit(1);
}

$archiveName = str_replace('/', '-', $registryId).'-'.$version.'.zip';
$output = $argv[1] ?? $root.'/build/'.$archiveName;

if (!class_exists(ZipArchive::class)) {
    fwrite(STDERR, "The PHP zip extension is required.\n");
    exit(1);
}

$outputDirectory = dirname($output);

if (!is_dir($outputDirectory) && !mkdir($outputDirectory, 0777, true) && !is_dir($outputDirectory)) {
    fwrite(STDERR, sprintf("Unable to create [%s].\n", $outputDirectory));
    exit(1);
}

$excludedPrefixes = [
    '.agents/skills/',
    '.git/',
    '.github/',
    '.phpunit.cache/',
    '.vscode/',
    'build/',
    'node_modules/',
    'scripts/',
    'src/',
    'stubs/',
    'tests/',
    'vendor/',
];
$excludedFiles = [
    '.DS_Store',
    '.gitattributes',
    '.gitignore',
    'configure.php',
    'Pest.php',
    'auth.json',
    'phpunit.xml',
    'phpunit.xml.dist',
    'vitest.config.ts',
];
$files = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
);

foreach ($iterator as $file) {
    if (!$file->isFile() || $file->isLink()) {
        continue;
    }

    $path = $file->getPathname();
    $relative = str_replace('\\', '/', substr($path, strlen($root) + 1));
    $basename = basename($relative);
    $excluded = in_array($relative, $excludedFiles, true)
        || $basename === '.env'
        || str_starts_with($basename, '.env.')
        || preg_match('/\.(?:key|pem|p12|pfx)$/i', $basename) === 1;

    foreach ($excludedPrefixes as $prefix) {
        $excluded = $excluded || str_starts_with($relative, $prefix);
    }

    if (!$excluded) {
        $files[$relative] = $path;
    }
}

ksort($files);
$archive = new ZipArchive();

if ($archive->open($output, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, sprintf("Unable to create [%s].\n", $output));
    exit(1);
}

try {
    foreach ($files as $relative => $path) {
        if (!$archive->addFile($path, $relative)) {
            throw new RuntimeException(sprintf('Unable to add [%s].', $relative));
        }

        if (method_exists($archive, 'setMtimeName')) {
            $archive->setMtimeName($relative, 946684800);
        }
    }
} catch (Throwable $throwable) {
    $archive->close();
    @unlink($output);
    fwrite(STDERR, $throwable->getMessage()."\n");
    exit(1);
}

if (!$archive->close()) {
    @unlink($output);
    fwrite(STDERR, sprintf("Unable to finish [%s].\n", $output));
    exit(1);
}

fwrite(STDOUT, sprintf("Created %s with %d files.\n", $output, count($files)));
