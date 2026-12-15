<?php

declare(strict_types=1);

namespace PhpVms\AddonKit\Kit;

use RuntimeException;

final class Path
{
    public static function root(string $root): string
    {
        $resolved = realpath($root);

        if ($resolved === false || !is_dir($resolved)) {
            throw new RuntimeException(sprintf('Project root [%s] does not exist.', $root));
        }

        return rtrim($resolved, DIRECTORY_SEPARATOR);
    }

    public static function existingFile(string $root, string $path): string
    {
        $root = self::root($root);
        $resolved = realpath($path);

        if ($resolved === false || !is_file($resolved) || is_link($path)) {
            throw new RuntimeException(sprintf('Required regular file [%s] was not found.', self::relative($root, $path)));
        }

        self::assertWithin($root, $resolved);

        return $resolved;
    }

    public static function target(string $root, string $path): string
    {
        $root = self::root($root);
        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);

        if (!str_starts_with($normalized, DIRECTORY_SEPARATOR)) {
            $normalized = $root.DIRECTORY_SEPARATOR.$normalized;
        }

        $parts = [];

        foreach (explode(DIRECTORY_SEPARATOR, $normalized) as $part) {
            if ($part === '' && $parts === []) {
                $parts[] = '';

                continue;
            }

            if ($part === '' || $part === '.') {
                continue;
            }

            if ($part === '..') {
                array_pop($parts);

                continue;
            }

            $parts[] = $part;
        }

        $normalized = implode(DIRECTORY_SEPARATOR, $parts);
        self::assertWithin($root, $normalized);

        return $normalized;
    }

    public static function relative(string $root, string $path): string
    {
        $root = rtrim($root, DIRECTORY_SEPARATOR);

        return str_starts_with($path, $root.DIRECTORY_SEPARATOR)
            ? substr($path, strlen($root) + 1)
            : $path;
    }

    private static function assertWithin(string $root, string $path): void
    {
        if ($path !== $root && !str_starts_with($path, $root.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException(sprintf('Path [%s] escapes the project root.', $path));
        }

        $relative = self::relative($root, $path);

        if (in_array('.git', explode(DIRECTORY_SEPARATOR, $relative), true)) {
            throw new RuntimeException('The .git directory is protected.');
        }
    }
}
