<?php

declare(strict_types=1);

namespace PhpVms\AddonKit\Kit;

use JsonException;
use RuntimeException;

final class ProjectReader
{
    public function identity(string $root): AddonIdentity
    {
        $root = Path::root($root);
        $manifest = $this->json($root.'/manifest.json');
        $composer = $this->json($root.'/composer.json');
        $providers = $manifest['providers'] ?? null;
        $autoload = $composer['autoload']['psr-4'] ?? null;

        if (!is_string($manifest['registry_id'] ?? null)
            || !is_string($manifest['name'] ?? null)
            || !is_string($manifest['alias'] ?? null)
            || !is_array($providers)
            || count($providers) !== 1
            || !is_string($providers[0] ?? null)
            || !is_array($autoload)) {
            throw new RuntimeException('manifest.json must contain registry_id, name, alias, and exactly one provider, and composer.json must contain PSR-4 autoloading.');
        }

        $provider = $providers[0];
        $marker = '\\Providers\\';
        $position = strpos($provider, $marker);

        if ($position === false) {
            throw new RuntimeException('The manifest provider must be inside a Providers namespace.');
        }

        $namespace = substr($provider, 0, $position);

        if (!array_key_exists($namespace.'\\', $autoload) || !is_string($autoload[$namespace.'\\'])) {
            throw new RuntimeException('The provider namespace must match a composer.json PSR-4 namespace.');
        }

        return new AddonIdentity(
            $manifest['registry_id'],
            $manifest['name'],
            $manifest['alias'],
            $namespace,
            $provider,
        );
    }

    /** @return array<string, mixed> */
    public function json(string $path): array
    {
        $path = Path::existingFile(dirname($path), $path);
        $contents = file_get_contents($path);

        if (!is_string($contents)) {
            throw new RuntimeException(sprintf('Unable to read [%s].', $path));
        }

        try {
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException(sprintf('Invalid JSON in [%s]: %s', basename($path), $exception->getMessage()), previous: $exception);
        }

        if (!is_array($data)) {
            throw new RuntimeException(sprintf('[%s] must contain a JSON object.', basename($path)));
        }

        return $data;
    }
}
