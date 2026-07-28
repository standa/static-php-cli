<?php

declare(strict_types=1);

// Prints the craft file's extension list as a comma-separated string, so the
// workflow can feed `spc dump-license --for-extensions=...` without duplicating
// the list (and letting it drift from what was actually built).
//
// A file rather than `php -r "..."`: PowerShell expands $variables inside
// double-quoted arguments before PHP sees them.
//
// Usage: php .github/doctopdf/craft-extensions.php <craft-file>

require_once __DIR__ . '/../../vendor/autoload.php';

use Symfony\Component\Yaml\Yaml;

$file = $argv[1] ?? null;
if ($file === null || !is_file($file)) {
    fwrite(STDERR, "usage: craft-extensions.php <craft-file>\n");
    exit(1);
}

$craft = Yaml::parseFile($file);
$extensions = $craft['extensions'] ?? null;

if ($extensions === null) {
    fwrite(STDERR, "no 'extensions' key in {$file}\n");
    exit(1);
}

// craft accepts either a comma-separated string or a list
echo is_array($extensions) ? implode(',', $extensions) : trim((string) $extensions);
