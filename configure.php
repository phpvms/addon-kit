#!/usr/bin/env php
<?php

declare(strict_types=1);

use PhpVms\AddonKit\Kit\ConsoleApplication;

spl_autoload_register(static function (string $class): void {
    $prefix = 'PhpVms\\AddonKit\\Kit\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = __DIR__.'/src/Kit/'.str_replace('\\', '/', $relative).'.php';

    if (is_file($path)) {
        require $path;
    }
});

exit((new ConsoleApplication())->run($argv, __DIR__));
