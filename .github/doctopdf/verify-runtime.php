<?php

declare(strict_types=1);

// Post-build sanity check for the DocToPdf Windows runtime.
// Run with the freshly built binary: .\buildroot\bin\php.exe .github\doctopdf\verify-runtime.php
//
// Kept as a file rather than `php -r "..."` in the workflow because PowerShell
// expands $variables inside double-quoted arguments before PHP ever sees them.

$required = [
    'com_dotnet',
    'ctype',
    'fileinfo',
    'filter',
    'iconv',
    'mbstring',
    'openssl',
    'phar',
    'sockets',
    'tokenizer',
    'zlib',
];

$missing = array_values(array_filter($required, static fn (string $e): bool => !extension_loaded($e)));

echo 'PHP ', PHP_VERSION, ' (', PHP_SAPI, ') on ', PHP_OS, PHP_EOL;
echo 'loaded: ', implode(',', get_loaded_extensions()), PHP_EOL;

if ($missing !== []) {
    fwrite(STDERR, 'MISSING extensions: ' . implode(',', $missing) . PHP_EOL);
    exit(1);
}

// opcache is a zend extension, so extension_loaded() alone is not the whole story
if (!in_array('Zend OPcache', get_loaded_extensions(true), true)) {
    fwrite(STDERR, 'MISSING zend extension: Zend OPcache' . PHP_EOL);
    exit(1);
}

// The COM class only exists when com_dotnet is compiled in. Instantiating a real
// automation server is not possible on a CI runner (no Word installed), so this
// checks the class is registered, not that automation works.
if (!class_exists('COM', false)) {
    fwrite(STDERR, 'com_dotnet loaded but COM class is not registered' . PHP_EOL);
    exit(1);
}

echo 'OK: all required extensions present, COM class registered', PHP_EOL;
