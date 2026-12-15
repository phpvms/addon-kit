<?php

declare(strict_types=1);

namespace PhpVms\AddonKit\Kit;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

final class ThemeConfigurator
{
    /** @var list<string> */
    private const MODULE_RUNTIME = [
        'app',
        'build',
        'composer.json',
        'config',
        'database',
        'manifest.json',
        'node_modules',
        'package.json',
        'public',
        'resources',
        'routes',
        'theme.json',
        'tsconfig.json',
        'vite.config.js',
        'vitest.config.ts',
        'vendor',
    ];

    /**
     * @param list<string> $overrides
     */
    public function configure(
        string $root,
        AddonIdentity $target,
        string $mode,
        string $airside,
        array $overrides,
        string $optionsMode,
        ?string $phpvmsRoot = null,
        ?string $description = null,
        bool $apply = true,
    ): void {
        if (!in_array($mode, ['derived', 'standalone'], true)) {
            throw new RuntimeException('Theme mode must be derived or standalone.');
        }

        if (!in_array($optionsMode, ['inherited', 'replacement', 'additive'], true)) {
            throw new RuntimeException('Theme options must be inherited, replacement, or additive.');
        }

        if ($mode === 'standalone' && $optionsMode !== 'replacement') {
            throw new RuntimeException('A standalone theme owns its option form, so theme options must be replacement.');
        }

        if ($mode === 'standalone' && $overrides !== []) {
            throw new RuntimeException('View overrides apply only to a derived theme.');
        }

        $root = Path::root($root);
        $airside = $this->sourceRoot($airside, 'Airside source');
        $temporary = tempnam(dirname($root), '.addon-kit-theme-');

        if ($temporary === false) {
            throw new RuntimeException('Unable to create a temporary theme directory.');
        }

        unlink($temporary);

        if (!mkdir($temporary, 0777, true)) {
            throw new RuntimeException('Unable to create a temporary theme directory.');
        }

        try {
            if ($mode === 'derived') {
                $this->buildDerived($temporary, $target, $airside, $overrides, $optionsMode, $description);
            } else {
                $this->buildStandalone($temporary, $target, $airside, $phpvmsRoot, $description);
            }

            $this->validate($temporary, $target, $mode);

            if ($apply) {
                $this->install($root, $temporary);
            }
        } finally {
            $this->remove($temporary);
        }
    }

    /** @param list<string> $overrides */
    private function buildDerived(
        string $path,
        AddonIdentity $target,
        string $airside,
        array $overrides,
        string $optionsMode,
        ?string $description,
    ): void {
        $class = $target->classStem().'ThemeServiceProvider';
        $provider = $target->namespace.'\\Providers\\'.$class;
        $this->writeJson($path.'/manifest.json', [
            'schema_version' => 1,
            'name'           => $target->displayName,
            'alias'          => $target->alias,
            'registry_id'    => $target->registryId,
            'version'        => '0.1.0',
            'type'           => 'theme',
            'description'    => $description ?? $target->displayName.' phpVMS theme.',
            'providers'      => [$provider],
        ]);
        $this->writeJson($path.'/composer.json', [
            'name'        => $target->registryId,
            'type'        => 'phpvms-module',
            'description' => $description ?? $target->displayName.' phpVMS theme.',
            'license'     => 'MIT',
            'require'     => ['php' => '^8.4.1'],
            'autoload'    => ['psr-4' => [$target->namespace.'\\' => 'app/']],
        ]);
        $this->writeJson($path.'/theme.json', [
            'name'    => $target->alias,
            'extends' => 'airside',
            'kind'    => 'blade',
            'data'    => 'spa',
        ], 2);
        $this->write($path.'/app/Providers/'.$class.'.php', $this->derivedProvider($target, $class, $optionsMode));

        foreach ($overrides as $override) {
            $relative = str_replace('\\', '/', trim($override));

            if (!str_starts_with($relative, 'resources/views/') || str_contains($relative, '..')) {
                throw new RuntimeException(sprintf('Theme override [%s] must be inside resources/views.', $override));
            }

            $source = realpath($airside.'/'.$relative);

            if ($source === false || !is_file($source) || !$this->isWithin($airside, $source)) {
                throw new RuntimeException(sprintf('Airside override [%s] was not found.', $override));
            }

            $this->copyFile($source, $path.'/'.$relative);
        }
    }

    private function buildStandalone(
        string $path,
        AddonIdentity $target,
        string $airside,
        ?string $phpvmsRoot,
        ?string $description,
    ): void {
        $this->copyAirside($airside, $path);
        $core = $this->phpvmsRoot($airside, $phpvmsRoot);
        $class = $target->classStem().'ThemeServiceProvider';
        $directive = lcfirst($target->classStem()).'Vite';
        $oldProvider = $path.'/app/Providers/AirsideThemeServiceProvider.php';
        $newProvider = $path.'/app/Providers/'.$class.'.php';

        foreach ($this->files($path) as $file) {
            if (!str_ends_with(strtolower($file), '.php')) {
                continue;
            }

            $contents = $this->read($file);
            $contents = str_replace([
                'Modules\\PhpvmsAirsideTheme',
                'AirsideThemeServiceProvider',
                'airside::',
                '@airsideVite',
                "'airsideVite'",
                "return 'airside';",
                "'/airside/build'",
            ], [
                $target->namespace,
                $class,
                $target->alias.'::',
                '@'.$directive,
                "'".$directive."'",
                "return '".$target->alias."';",
                "'/".$target->alias."/build'",
            ], $contents);
            $this->write($file, $contents);
        }

        if (!is_file($oldProvider)) {
            throw new RuntimeException('Airside source is missing app/Providers/AirsideThemeServiceProvider.php.');
        }

        if (!rename($oldProvider, $newProvider)) {
            throw new RuntimeException('Unable to rename the Airside provider.');
        }

        $this->copyFile($core.'/resources/js/packages/passkeys/src/index.ts', $path.'/resources/js/lib/passkeys.ts');
        $passkeys = $path.'/resources/js/islands/passkeys.ts';
        $this->write($passkeys, str_replace('from "@phpvms/passkeys"', 'from "../lib/passkeys"', $this->read($passkeys)));
        $this->copyDirectory($core.'/vendor/tallstackui/tallstackui/css', $path.'/resources/vendor/tallstackui/css');
        $this->copyDirectory($core.'/vendor/tallstackui/tallstackui/src', $path.'/resources/vendor/tallstackui/src');
        $this->copyFile($core.'/resources/views/components/render-hook.blade.php', $path.'/resources/vendor/render-hook.blade.php');
        $styles = $path.'/resources/css/styles.css';
        $this->write($styles, str_replace([
            '../../../../vendor/tallstackui/tallstackui/css/v4.css',
            '../../../../vendor/tallstackui/tallstackui',
            '../../../../resources/views/components/render-hook.blade.php',
        ], [
            '../vendor/tallstackui/css/v4.css',
            '../vendor/tallstackui',
            '../vendor/render-hook.blade.php',
        ], $this->read($styles)));

        $package = $this->json($path.'/package.json');
        $package['name'] = '@'.$target->registryId;
        $package['scripts']['test'] = 'vitest run';
        unset($package['dependencies']['@phpvms/passkeys']);
        $package['dependencies']['@laravel/passkeys'] = '^0.4.1';
        $package['devDependencies']['happy-dom'] = '^21.0.0';
        $package['devDependencies']['vitest'] = '^4.1.12';
        $this->writeJson($path.'/package.json', $package, 2);

        $this->write($path.'/vitest.config.ts', <<<'TS'
import { fileURLToPath } from "node:url";
import { defineConfig } from "vitest/config";

export default defineConfig({
  resolve: {
    alias: {
      "@airside": fileURLToPath(new URL("./resources/js", import.meta.url)),
    },
  },
  test: {
    include: ["resources/js/**/*.test.ts"],
    environment: "happy-dom",
    globals: false,
    reporters: "default",
  },
});
TS.PHP_EOL);

        $vite = $path.'/vite.config.js';
        $this->write($vite, str_replace(
            '.filter((file) => file.endsWith(".ts"))',
            '.filter((file) => file.endsWith(".ts") && !file.endsWith(".test.ts"))',
            $this->read($vite),
        ));
        $this->writeJson($path.'/tsconfig.json', [
            'compilerOptions' => [
                'target'                           => 'ES2022', 'module' => 'ESNext', 'moduleResolution' => 'Bundler',
                'strict'                           => true, 'skipLibCheck' => true, 'isolatedModules' => true, 'noEmit' => true,
                'lib'                              => ['ES2022', 'DOM', 'DOM.Iterable'], 'esModuleInterop' => true,
                'resolveJsonModule'                => true, 'allowSyntheticDefaultImports' => true,
                'forceConsistentCasingInFileNames' => true, 'jsx' => 'preserve',
                'allowImportingTsExtensions'       => true,
                'paths'                            => ['@airside/*' => ['./resources/js/*']], 'types' => ['vite/client'],
            ],
            'include' => ['resources/js/**/*.ts'],
            'exclude' => ['node_modules', 'public'],
        ], 2);
        $this->writeJson($path.'/composer.json', [
            'name'        => $target->registryId,
            'type'        => 'phpvms-module',
            'description' => $description ?? $target->displayName.' phpVMS theme.',
            'license'     => 'MIT',
            'require'     => ['composer/installers' => '~1.0'],
            'autoload'    => ['psr-4' => [$target->namespace.'\\' => 'app']],
        ]);
        $this->writeJson($path.'/theme.json', [
            'name' => $target->alias, 'extends' => null, 'kind' => 'blade', 'data' => 'spa',
        ], 2);
        $manifest = $this->json($path.'/manifest.json');
        $manifest['name'] = $target->displayName;
        $manifest['alias'] = $target->alias;
        $manifest['registry_id'] = $target->registryId;
        $manifest['type'] = 'theme';
        $manifest['bundled'] = false;
        $manifest['providers'] = [$target->namespace.'\\Providers\\'.$class];
        $manifest['description'] = $description ?? $target->displayName.' phpVMS theme.';
        $this->writeJson($path.'/manifest.json', $manifest);
    }

    private function derivedProvider(AddonIdentity $target, string $class, string $optionsMode): string
    {
        $method = match ($optionsMode) {
            'inherited'   => '',
            'replacement' => <<<'PHP'

    public function registerThemeOptions(string $theme): array
    {
        return [];
    }
PHP,
            'additive' => <<<'PHP'

    public function extendThemeOptions(string $theme): array
    {
        return [];
    }
PHP,
        };

        return sprintf(<<<'PHP'
<?php

declare(strict_types=1);

namespace %s\Providers;

use App\Contracts\Addons\AddonServiceProvider;

class %s extends AddonServiceProvider
{%s
}
PHP, $target->namespace, $class, $method).PHP_EOL;
    }

    private function validate(string $path, AddonIdentity $target, string $mode): void
    {
        $manifest = $this->json($path.'/manifest.json');
        $composer = $this->json($path.'/composer.json');
        $theme = $this->json($path.'/theme.json');

        if (($manifest['registry_id'] ?? null) !== $target->registryId
            || ($manifest['type'] ?? null) !== 'theme'
            || ($composer['name'] ?? null) !== $target->registryId
            || ($theme['name'] ?? null) !== $target->alias
            || ($mode === 'derived' && ($theme['extends'] ?? null) !== 'airside')
            || ($mode === 'standalone' && (!array_key_exists('extends', $theme) || $theme['extends'] !== null))) {
            throw new RuntimeException('Generated theme identity validation failed.');
        }
    }

    private function install(string $root, string $staging): void
    {
        $backup = tempnam(dirname($root), '.addon-kit-backup-');

        if ($backup === false) {
            throw new RuntimeException('Unable to stage the existing addon for replacement.');
        }

        unlink($backup);
        mkdir($backup, 0777, true);
        $installed = [];

        try {
            foreach (self::MODULE_RUNTIME as $relative) {
                $source = $root.'/'.$relative;

                if ((file_exists($source) || is_link($source)) && !rename($source, $backup.'/'.$relative)) {
                    throw new RuntimeException(sprintf('Unable to stage existing path [%s].', $relative));
                }
            }

            foreach (scandir($staging) ?: [] as $relative) {
                if ($relative === '.' || $relative === '..') {
                    continue;
                }

                if (!rename($staging.'/'.$relative, $root.'/'.$relative)) {
                    throw new RuntimeException(sprintf('Unable to install generated path [%s].', $relative));
                }

                $installed[] = $relative;
            }
        } catch (Throwable $throwable) {
            foreach (array_reverse($installed) as $relative) {
                $this->remove($root.'/'.$relative);
            }

            foreach (scandir($backup) ?: [] as $relative) {
                if ($relative !== '.' && $relative !== '..') {
                    @rename($backup.'/'.$relative, $root.'/'.$relative);
                }
            }

            throw $throwable;
        } finally {
            $this->remove($backup);
        }
    }

    private function copyAirside(string $source, string $target): void
    {
        foreach ($this->files($source) as $file) {
            $relative = str_replace('\\', '/', substr($file, strlen($source) + 1));

            if ($this->excludedAirsidePath($relative)) {
                continue;
            }

            $this->copyFile($file, $target.'/'.$relative);
        }
    }

    private function excludedAirsidePath(string $relative): bool
    {
        $lower = strtolower($relative);

        if (in_array($lower, ['.gitattributes', '.gitignore', 'license', 'readme.md'], true)) {
            return true;
        }

        foreach (['.git/', '.github/', '.idea/', '.vscode/', 'build/', 'node_modules/', 'public/build/', 'tests/', 'vendor/'] as $prefix) {
            if (str_starts_with($lower, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function phpvmsRoot(string $airside, ?string $root): string
    {
        $candidate = $root !== null ? $root : dirname(dirname($airside));
        $candidate = $this->sourceRoot($candidate, 'phpVMS source');
        $required = [
            'resources/js/packages/passkeys/src/index.ts',
            'resources/views/components/render-hook.blade.php',
            'vendor/tallstackui/tallstackui/css',
            'vendor/tallstackui/tallstackui/src',
        ];

        foreach ($required as $relative) {
            if (!file_exists($candidate.'/'.$relative)) {
                throw new RuntimeException(sprintf('phpVMS source is missing [%s]; pass --phpvms-root explicitly.', $relative));
            }
        }

        return $candidate;
    }

    private function sourceRoot(string $path, string $label): string
    {
        $resolved = realpath($path);

        if ($resolved === false || !is_dir($resolved)) {
            throw new RuntimeException(sprintf('%s [%s] is not a readable directory.', $label, $path));
        }

        return rtrim($resolved, DIRECTORY_SEPARATOR);
    }

    /** @return list<string> */
    private function files(string $root): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->isLink()) {
                continue;
            }

            if ($file->isFile()) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    private function copyDirectory(string $source, string $target): void
    {
        $source = $this->sourceRoot($source, 'Source directory');

        foreach ($this->files($source) as $file) {
            $this->copyFile($file, $target.'/'.substr($file, strlen($source) + 1));
        }
    }

    private function copyFile(string $source, string $target): void
    {
        if (!is_file($source) || is_link($source)) {
            throw new RuntimeException(sprintf('Source file [%s] is missing or unsafe.', $source));
        }

        $this->ensureDirectory(dirname($target));

        if (!copy($source, $target)) {
            throw new RuntimeException(sprintf('Unable to copy [%s].', $source));
        }
    }

    private function write(string $path, string $contents): void
    {
        $this->ensureDirectory(dirname($path));

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            throw new RuntimeException(sprintf('Unable to write [%s].', $path));
        }
    }

    /** @param array<string, mixed> $data */
    private function writeJson(string $path, array $data, int $indent = 4): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        if ($indent === 2) {
            $json = preg_replace_callback('/^( +)/m', static fn (array $match): string => str_repeat(' ', intdiv(strlen($match[1]), 2)), $json) ?? $json;
        }

        $this->write($path, $json.PHP_EOL);
    }

    /** @return array<string, mixed> */
    private function json(string $path): array
    {
        $data = json_decode($this->read($path), true, flags: JSON_THROW_ON_ERROR);

        if (!is_array($data)) {
            throw new RuntimeException(sprintf('[%s] must contain a JSON object.', $path));
        }

        return $data;
    }

    private function read(string $path): string
    {
        $contents = file_get_contents($path);

        if (!is_string($contents)) {
            throw new RuntimeException(sprintf('Unable to read [%s].', $path));
        }

        return $contents;
    }

    private function ensureDirectory(string $path): void
    {
        if (!is_dir($path) && !mkdir($path, 0777, true) && !is_dir($path)) {
            throw new RuntimeException(sprintf('Unable to create directory [%s].', $path));
        }
    }

    private function isWithin(string $root, string $path): bool
    {
        return $path === $root || str_starts_with($path, $root.DIRECTORY_SEPARATOR);
    }

    private function remove(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);

            return;
        }

        if (!is_dir($path)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            $item->isDir() && !$item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($path);
    }
}
