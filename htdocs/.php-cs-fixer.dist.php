<?php

declare(strict_types=1);

use PhpCsFixer\\Config;
use PhpCsFixer\\Finder;

$finder = Finder::create()
    ->append([
        __DIR__ . '/app/Libraries/BugReportSanitizer.php',
        __DIR__ . '/tests/unit/BugReportSanitizerTest.php',
    ]);

return (new Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
    ])
    ->setFinder($finder)
    ->setUsingCache(false);
