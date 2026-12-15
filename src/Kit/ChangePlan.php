<?php

declare(strict_types=1);

namespace PhpVms\AddonKit\Kit;

use RuntimeException;
use Throwable;

final class ChangePlan
{
    /** @var array<string, string> */
    private array $writes = [];

    /** @var array<string, string> */
    private array $moves = [];

    public function __construct(private readonly string $root) {}

    public function write(string $path, string $contents): void
    {
        $path = Path::existingFile($this->root, $path);

        if (file_get_contents($path) !== $contents) {
            $this->writes[$path] = $contents;
        }
    }

    public function move(string $source, string $destination): void
    {
        $source = Path::existingFile($this->root, $source);
        $destination = Path::target($this->root, $destination);

        if ($source === $destination) {
            return;
        }

        if (file_exists($destination) || is_link($destination)) {
            throw new RuntimeException(sprintf('Refusing to overwrite existing path [%s].', Path::relative($this->root, $destination)));
        }

        $this->moves[$source] = $destination;
    }

    public function isEmpty(): bool
    {
        return $this->writes === [] && $this->moves === [];
    }

    /** @return list<string> */
    public function descriptions(): array
    {
        $descriptions = [];

        foreach (array_keys($this->writes) as $path) {
            $descriptions[] = 'Update '.Path::relative($this->root, $path);
        }

        foreach ($this->moves as $source => $destination) {
            $descriptions[] = sprintf(
                'Rename %s to %s',
                Path::relative($this->root, $source),
                Path::relative($this->root, $destination),
            );
        }

        return $descriptions;
    }

    public function apply(): void
    {
        $originals = [];
        $completedMoves = [];

        try {
            foreach ($this->writes as $path => $contents) {
                $originals[$path] = file_get_contents($path);

                if (!is_string($originals[$path])) {
                    throw new RuntimeException(sprintf('Unable to read [%s].', Path::relative($this->root, $path)));
                }

                $this->atomicWrite($path, $contents);
            }

            foreach ($this->moves as $source => $destination) {
                $directory = dirname($destination);

                if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
                    throw new RuntimeException(sprintf('Unable to create directory [%s].', Path::relative($this->root, $directory)));
                }

                if (!rename($source, $destination)) {
                    throw new RuntimeException(sprintf('Unable to rename [%s].', Path::relative($this->root, $source)));
                }

                $completedMoves[$destination] = $source;
            }
        } catch (Throwable $throwable) {
            foreach (array_reverse($completedMoves, true) as $destination => $source) {
                if (is_file($destination) && !file_exists($source)) {
                    @rename($destination, $source);
                }
            }

            foreach ($originals as $path => $contents) {
                if (is_file($path)) {
                    $this->atomicWrite($path, $contents);
                }
            }

            throw $throwable;
        }
    }

    private function atomicWrite(string $path, string $contents): void
    {
        $temporary = tempnam(dirname($path), '.addon-kit-');

        if ($temporary === false) {
            throw new RuntimeException(sprintf('Unable to stage [%s].', Path::relative($this->root, $path)));
        }

        try {
            $mode = fileperms($path);

            if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
                throw new RuntimeException(sprintf('Unable to write [%s].', Path::relative($this->root, $path)));
            }

            if ($mode !== false) {
                chmod($temporary, $mode & 0777);
            }

            if (!rename($temporary, $path)) {
                throw new RuntimeException(sprintf('Unable to replace [%s].', Path::relative($this->root, $path)));
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
