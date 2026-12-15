<?php

declare(strict_types=1);

namespace PhpVms\AddonKit\Kit;

use InvalidArgumentException;

final readonly class AddonIdentity
{
    public function __construct(
        public string $registryId,
        public string $displayName,
        public string $alias,
        public string $namespace,
        public string $provider,
    ) {
        self::validateRegistryId($registryId);

        if ($displayName === '' || trim($displayName) !== $displayName) {
            throw new InvalidArgumentException('The display name must not be empty or start or end with whitespace.');
        }

        if (preg_match('~[\x00-\x1F\x7F/\\\\]~', $displayName) === 1 || str_contains($displayName, '..')) {
            throw new InvalidArgumentException('The display name must not contain control characters or path syntax.');
        }

        if (preg_match('/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/', $alias) !== 1) {
            throw new InvalidArgumentException('The alias must contain lowercase letters and numbers separated by dots, dashes, or underscores.');
        }

        self::validateNamespace($namespace);

        if (!str_starts_with($provider, $namespace.'\\Providers\\')) {
            throw new InvalidArgumentException('The provider must be inside the addon namespace Providers directory.');
        }

        self::validateNamespace($provider);
    }

    public static function target(string $registryId, string $displayName): self
    {
        self::validateRegistryId($registryId);

        if ($displayName === '') {
            throw new InvalidArgumentException('A display name is required.');
        }

        $words = preg_split('/[^A-Za-z0-9]+/', $displayName, -1, PREG_SPLIT_NO_EMPTY);
        $class = implode('', array_map(
            static fn (string $word): string => ucfirst(strtolower($word)),
            $words === false ? [] : $words,
        ));

        if ($class === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class) !== 1) {
            throw new InvalidArgumentException('The display name must produce a valid PHP class name.');
        }

        $alias = strtolower(implode('-', $words === false ? [] : $words));
        $namespace = 'Modules\\'.$class;

        return new self(
            $registryId,
            $displayName,
            $alias,
            $namespace,
            $namespace.'\\Providers\\'.$class.'ServiceProvider',
        );
    }

    public function providerClass(): string
    {
        $position = strrpos($this->provider, '\\');

        return $position === false ? $this->provider : substr($this->provider, $position + 1);
    }

    public function classStem(): string
    {
        $provider = $this->providerClass();

        return str_ends_with($provider, 'ServiceProvider')
            ? substr($provider, 0, -strlen('ServiceProvider'))
            : $provider;
    }

    public function directive(): string
    {
        $parts = preg_split('/[._-]+/', $this->alias, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $camel = array_shift($parts) ?? '';

        return $camel.implode('', array_map(static fn (string $part): string => ucfirst($part), $parts)).'Vite';
    }

    public function snake(): string
    {
        return str_replace(['-', '.'], '_', $this->alias);
    }

    private static function validateRegistryId(string $registryId): void
    {
        if (preg_match('/^[a-z0-9]+(?:[._-][a-z0-9]+)*\/[a-z0-9]+(?:[._-][a-z0-9]+)*$/', $registryId) !== 1) {
            throw new InvalidArgumentException('The registry ID must be exactly one lowercase author/package pair.');
        }
    }

    private static function validateNamespace(string $namespace): void
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $namespace) !== 1) {
            throw new InvalidArgumentException(sprintf('[%s] is not a valid PHP namespace or class.', $namespace));
        }
    }
}
