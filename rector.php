<?php

declare(strict_types=1);

use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;

return RectorConfig::configure()
    ->withCache(
        '/tmp/rector',
        FileCacheStorage::class,
    )
    ->withPaths([
        __DIR__.'/compatibility/tests',
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withSkip([
        // —— Excluded rules ———————————————————————————————————————————————————
        StringClassNameToClassConstantRector::class,
        // The bundle only recognises the error handler of the Runtime component as an array
        ArrayToFirstClassCallableRector::class => [
            __DIR__.'/tests/ErrorTest.php',
        ],
    ])
    ->withPhpSets(php84: true)
    ->withRules([
    ]);
