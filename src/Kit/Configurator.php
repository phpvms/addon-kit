<?php

declare(strict_types=1);

namespace PhpVms\AddonKit\Kit;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class Configurator
{
    public function __construct(
        private readonly ProjectReader $reader = new ProjectReader(),
        private readonly SourceTransformer $transformer = new SourceTransformer(),
    ) {}

    public function plan(string $root, AddonIdentity $target, ?string $description = null): ChangePlan
    {
        if ($description !== null) {
            if ($description === '' || trim($description) !== $description) {
                throw new RuntimeException('The description must not be empty or start or end with whitespace.');
            }

            if (preg_match('/[\x00-\x1F\x7F]/', $description) === 1) {
                throw new RuntimeException('The description must not contain control characters.');
            }
        }

        $root = Path::root($root);
        $current = $this->reader->identity($root);
        $plan = new ChangePlan($root);
        $manifestPath = $root.'/manifest.json';
        $composerPath = $root.'/composer.json';
        $manifest = $this->reader->json($manifestPath);
        $composer = $this->reader->json($composerPath);
        $providerPath = $this->providerPath($root, $composer, $current);

        $manifest['name'] = $target->displayName;
        $manifest['alias'] = $target->alias;
        $manifest['registry_id'] = $target->registryId;
        $manifest['providers'] = [$target->provider];

        if ($description !== null) {
            $manifest['description'] = $description;
        }

        $plan->write($manifestPath, $this->json($manifest, $manifestPath));

        $autoload = $composer['autoload']['psr-4'] ?? null;

        if (!is_array($autoload) || !array_key_exists($current->namespace.'\\', $autoload)) {
            throw new RuntimeException('The current PSR-4 namespace is missing from composer.json.');
        }

        $newAutoload = [];

        foreach ($autoload as $namespace => $path) {
            $newAutoload[$namespace === $current->namespace.'\\' ? $target->namespace.'\\' : $namespace] = $path;
        }

        $composer['name'] = $target->registryId;

        if ($description !== null) {
            $composer['description'] = $description;
        }

        $composer['autoload']['psr-4'] = $newAutoload;

        if (isset($composer['extra']['laravel']['providers'])) {
            if (!is_array($composer['extra']['laravel']['providers'])) {
                throw new RuntimeException('composer.json extra.laravel.providers must be an array.');
            }

            $composer['extra']['laravel']['providers'] = array_map(
                static fn (mixed $provider): mixed => $provider === $current->provider ? $target->provider : $provider,
                $composer['extra']['laravel']['providers'],
            );
        }

        $plan->write($composerPath, $this->json($composer, $composerPath));

        foreach (['module.json', 'addon.json'] as $legacyManifest) {
            $path = $root.'/'.$legacyManifest;

            if (!is_file($path) || is_link($path)) {
                continue;
            }

            $data = $this->reader->json($path);

            foreach (['name' => $target->displayName, 'alias' => $target->alias, 'registry_id' => $target->registryId] as $key => $value) {
                if (array_key_exists($key, $data)) {
                    $data[$key] = $value;
                }
            }

            if (array_key_exists('providers', $data)) {
                $data['providers'] = [$target->provider];
            }

            $plan->write($path, $this->json($data, $path));
        }

        $this->planOptionalJson($plan, $root.'/package.json', static function (array $data) use ($target): array {
            $data['name'] = '@'.$target->registryId;

            return $data;
        });
        $this->planOptionalJson($plan, $root.'/theme.json', static function (array $data) use ($target): array {
            $data['name'] = $target->alias;

            return $data;
        });

        foreach ($this->sourceFiles($root) as $path) {
            $contents = file_get_contents($path);

            if (!is_string($contents)) {
                throw new RuntimeException(sprintf('Unable to read [%s].', Path::relative($root, $path)));
            }

            $updated = str_ends_with($path, '.blade.php')
                ? $this->transformer->blade($contents, $current, $target)
                : $this->transformer->php(
                    $this->tableStem($contents, $current->registryId, $target->registryId),
                    $current,
                    $target,
                );
            $plan->write($path, $updated);
        }

        $targetProviderPath = dirname($providerPath).'/'.$target->providerClass().'.php';
        $plan->move($providerPath, $targetProviderPath);

        foreach ($this->identityFiles($root) as $path) {
            $basename = basename($path);
            $newBasename = strtr($basename, [
                $current->classStem()                          => $target->classStem(),
                $this->registryTableStem($current->registryId) => $this->registryTableStem($target->registryId),
                $current->snake()                              => $target->snake(),
                $current->alias                                => $target->alias,
            ]);

            if ($newBasename !== $basename) {
                $plan->move($path, dirname($path).'/'.$newBasename);
            }
        }

        return $plan;
    }

    /** @param callable(array<string, mixed>): array<string, mixed> $change */
    private function planOptionalJson(ChangePlan $plan, string $path, callable $change): void
    {
        if (!is_file($path) || is_link($path)) {
            return;
        }

        $plan->write($path, $this->json($change($this->reader->json($path)), $path));
    }

    /** @return list<string> */
    private function sourceFiles(string $root): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->isLink()) {
                continue;
            }

            $path = $file->getPathname();
            $relative = str_replace('\\', '/', Path::relative($root, $path));

            if ($relative === 'configure.php'
                || str_starts_with($relative, 'src/')
                || str_starts_with($relative, '.agents/skills/')
                || preg_match('#^(?:\.git|\.github|tests|scripts|build|vendor|node_modules|public/build)/#', $relative) === 1) {
                continue;
            }

            if (str_ends_with($relative, '.php')) {
                $files[] = $path;
            }
        }

        sort($files);

        return $files;
    }

    /** @return list<string> */
    private function identityFiles(string $root): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->isLink()) {
                continue;
            }

            $path = $file->getPathname();
            $relative = str_replace('\\', '/', Path::relative($root, $path));

            if ($relative === 'configure.php'
                || str_starts_with($relative, 'src/')
                || str_starts_with($relative, '.agents/skills/')
                || preg_match('#^(?:\.git|\.github|tests|scripts|build|vendor|node_modules|public/build)/#', $relative) === 1) {
                continue;
            }

            $files[] = $path;
        }

        sort($files);

        return $files;
    }

    private function tableStem(string $contents, string $currentRegistryId, string $targetRegistryId): string
    {
        $output = '';
        $current = $this->registryTableStem($currentRegistryId);
        $target = $this->registryTableStem($targetRegistryId);

        foreach (token_get_all($contents) as $token) {
            if (is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING) {
                $token[1] = str_replace($current, $target, $token[1]);
            }

            $output .= is_array($token) ? $token[1] : $token;
        }

        return $output;
    }

    private function registryTableStem(string $registryId): string
    {
        return str_replace(['/', '-', '.'], '_', $registryId);
    }

    /** @param array<string, mixed> $composer */
    private function providerPath(string $root, array $composer, AddonIdentity $identity): string
    {
        $autoloadPath = $composer['autoload']['psr-4'][$identity->namespace.'\\'] ?? null;

        if (!is_string($autoloadPath) || $autoloadPath === '') {
            throw new RuntimeException('The provider PSR-4 path is invalid.');
        }

        $relativeClass = substr($identity->provider, strlen($identity->namespace) + 1);
        $relativePath = str_replace('\\', '/', $relativeClass).'.php';

        return Path::existingFile($root, $root.'/'.trim($autoloadPath, '/\\').'/'.$relativePath);
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, string $path): string
    {
        $contents = file_get_contents($path);
        $indent = is_string($contents) && preg_match('/\n( +)"/', $contents, $match) === 1
            ? strlen($match[1])
            : 4;
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if ($indent !== 4) {
            $json = preg_replace_callback(
                '/^( +)/m',
                static fn (array $match): string => str_repeat(' ', intdiv(strlen($match[1]), 4) * $indent),
                $json,
            ) ?? $json;
        }

        return $json.PHP_EOL;
    }
}
