<?php

declare(strict_types=1);

/** @var array<string, Closure(): void> $tests */
$tests = [];

function test(string $name, Closure $test): void
{
    global $tests;
    $tests[$name] = $test;
}

function fail(string $message): never
{
    throw new RuntimeException($message);
}

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fail($message);
    }
}

function assertSameValue(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        fail($message.sprintf("\nExpected: %s\nActual: %s", var_export($expected, true), var_export($actual, true)));
    }
}

function assertContainsText(string $needle, string $haystack, string $message): void
{
    assertTrue(str_contains($haystack, $needle), $message.sprintf("\nMissing: %s", $needle));
}

/** @return array{exit: int, stdout: string, stderr: string} */
function runProcess(array $command, string $cwd, string $input = '', bool $interactive = false): array
{
    $descriptors = [
        $interactive ? ['pty'] : ['pipe', 'r'],
        ['pipe', 'w'],
        ['pipe', 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes, $cwd);

    if (!is_resource($process)) {
        fail('Unable to start process: '.implode(' ', $command));
    }

    fwrite($pipes[0], $input);
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return [
        'exit'   => proc_close($process),
        'stdout' => is_string($stdout) ? $stdout : '',
        'stderr' => is_string($stderr) ? $stderr : '',
    ];
}

function temporaryDirectory(): string
{
    $path = sys_get_temp_dir().'/phpvms-addon-kit-'.bin2hex(random_bytes(8));

    if (!mkdir($path, 0777, true)) {
        fail('Unable to create temporary directory.');
    }

    return $path;
}

function removeDirectory(string $path): void
{
    if (!str_starts_with($path, sys_get_temp_dir().'/phpvms-addon-kit-') || !is_dir($path)) {
        fail('Refusing to remove an unexpected directory: '.$path);
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($iterator as $item) {
        $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
    }

    rmdir($path);
}

function copyProject(string $destination): void
{
    $source = dirname(__DIR__);
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    foreach ($iterator as $item) {
        $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($source) + 1));

        if ($relative === '.git' || str_starts_with($relative, '.git/') || $relative === 'build' || str_starts_with($relative, 'build/')) {
            continue;
        }

        $target = $destination.'/'.$relative;

        if ($item->isDir()) {
            if (!is_dir($target) && !mkdir($target, 0777, true) && !is_dir($target)) {
                fail('Unable to copy directory: '.$relative);
            }
        } elseif (!copy($item->getPathname(), $target)) {
            fail('Unable to copy file: '.$relative);
        }
    }
}

/** @return array<string, string> */
function snapshot(string $root): array
{
    $hashes = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        if ($file->isFile() && !$file->isLink()) {
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            $hashes[$relative] = hash_file('sha256', $file->getPathname());
        }
    }

    ksort($hashes);

    return $hashes;
}

/** @return array<string, mixed> */
function jsonFile(string $path): array
{
    $contents = file_get_contents($path);
    assertTrue(is_string($contents), 'Unable to read JSON file: '.$path);
    $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    assertTrue(is_array($data), 'JSON root is not an object: '.$path);

    return $data;
}

/** @return array{root: string, result: array{exit: int, stdout: string, stderr: string}} */
function configuredCopy(bool $interactive = false): array
{
    $root = temporaryDirectory();
    copyProject($root);
    $command = [PHP_BINARY, 'configure.php'];
    $input = '';

    if ($interactive) {
        $input = "acme/dispatch\nAcme Dispatch\nDispatch tools\ny\n";
    } else {
        array_push(
            $command,
            '--registry-id=acme/dispatch',
            '--name=Acme Dispatch',
            '--description=Dispatch tools',
            '--no-interaction',
        );
    }

    return ['root' => $root, 'result' => runProcess($command, $root, $input, $interactive)];
}

/** @return array{root: string, phpvms: string, airside: string} */
function airsideFixture(): array
{
    $root = temporaryDirectory();
    $phpvms = $root.'/phpvms';
    $airside = $phpvms.'/modules/phpvms-airside-theme';
    $files = [
        'app/Providers/AirsideThemeServiceProvider.php' => <<<'PHP'
<?php
namespace Modules\PhpvmsAirsideTheme\Providers;
use App\Contracts\Addons\AddonServiceProvider;
class AirsideThemeServiceProvider extends AddonServiceProvider
{
    public function boot(): void
    {
        Blade::directive('airsideVite', fn (): string => '');
    }
}
PHP,
        'app/Support/AirsideVite.php'             => "<?php\nreturn 'airside';\n// '/airside/build'\n",
        'resources/views/partials/head.blade.php' => "@airsideVite(['resources/css/styles.css'])\n",
        'resources/views/home.blade.php'          => "<h1>Airside</h1>\n",
        'resources/js/islands/passkeys.ts'        => "import { passkey } from \"@phpvms/passkeys\";\n",
        'resources/css/styles.css'                => <<<'CSS'
@import "../../../../vendor/tallstackui/tallstackui/css/v4.css";
@source "../../../../vendor/tallstackui/tallstackui";
@source "../../../../resources/views/components/render-hook.blade.php";
CSS,
        'vite.config.js' => 'files.filter((file) => file.endsWith(".ts"));'.PHP_EOL,
    ];

    foreach ($files as $relative => $contents) {
        $path = $airside.'/'.$relative;
        is_dir(dirname($path)) || mkdir(dirname($path), 0777, true);
        file_put_contents($path, $contents);
    }

    file_put_contents($airside.'/manifest.json', json_encode([
        'schema_version' => 1,
        'name'           => 'Airside',
        'alias'          => 'airside',
        'registry_id'    => 'phpvms/airside',
        'version'        => '0.1.0',
        'type'           => 'theme',
        'providers'      => ['Modules\\PhpvmsAirsideTheme\\Providers\\AirsideThemeServiceProvider'],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
    file_put_contents($airside.'/composer.json', json_encode([
        'name'     => 'phpvms/airside',
        'autoload' => ['psr-4' => ['Modules\\PhpvmsAirsideTheme\\' => 'app']],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
    file_put_contents($airside.'/theme.json', json_encode(['name' => 'airside', 'extends' => null, 'kind' => 'blade', 'data' => 'spa'], JSON_PRETTY_PRINT).PHP_EOL);
    file_put_contents($airside.'/package.json', json_encode([
        'name'            => '@phpvms/airside',
        'scripts'         => [],
        'dependencies'    => ['@phpvms/passkeys' => 'workspace:*'],
        'devDependencies' => [],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);

    $coreFiles = [
        'resources/js/packages/passkeys/src/index.ts'           => "export const passkey = true;\n",
        'resources/views/components/render-hook.blade.php'      => '{{ $slot }}'.PHP_EOL,
        'vendor/tallstackui/tallstackui/css/v4.css'             => "@layer theme;\n",
        'vendor/tallstackui/tallstackui/src/View/Component.php' => "<?php\n",
    ];

    foreach ($coreFiles as $relative => $contents) {
        $path = $phpvms.'/'.$relative;
        is_dir(dirname($path)) || mkdir(dirname($path), 0777, true);
        file_put_contents($path, $contents);
    }

    return ['root' => $root, 'phpvms' => $phpvms, 'airside' => $airside];
}

function assertConfiguredIdentity(string $root): void
{
    $manifest = jsonFile($root.'/manifest.json');
    $composer = jsonFile($root.'/composer.json');
    $provider = 'Modules\\AcmeDispatch\\Providers\\AcmeDispatchServiceProvider';

    assertSameValue('acme/dispatch', $manifest['registry_id'] ?? null, 'Manifest registry ID differs.');
    assertSameValue('Acme Dispatch', $manifest['name'] ?? null, 'Manifest name differs.');
    assertSameValue('acme-dispatch', $manifest['alias'] ?? null, 'Manifest alias differs.');
    assertSameValue('Dispatch tools', $manifest['description'] ?? null, 'Manifest description differs.');
    assertSameValue([$provider], $manifest['providers'] ?? null, 'Manifest provider differs.');
    assertSameValue('acme/dispatch', $composer['name'] ?? null, 'Composer package name differs.');
    assertSameValue('Dispatch tools', $composer['description'] ?? null, 'Composer description differs.');
    assertSameValue('app/', $composer['autoload']['psr-4']['Modules\\AcmeDispatch\\'] ?? null, 'Composer runtime namespace differs.');
    assertSameValue([$provider], $composer['extra']['laravel']['providers'] ?? null, 'Composer and manifest providers differ.');

    $expectedFiles = [
        'app/FilamentExamples/Pages/AcmeDispatchExamples.php'   => 'final class AcmeDispatchExamples',
        'app/Hooks/Briefing/AddAcmeDispatchNotice.php'          => 'final class AddAcmeDispatchNotice',
        'app/Hooks/Pireps/ShowAcmeDispatchDetails.php'          => 'final class ShowAcmeDispatchDetails',
        'app/Providers/AcmeDispatchFilamentServiceProvider.php' => 'final class AcmeDispatchFilamentServiceProvider',
        'app/Providers/AcmeDispatchServiceProvider.php'         => 'final class AcmeDispatchServiceProvider',
        'app/Settings/AcmeDispatchSettings.php'                 => 'final class AcmeDispatchSettings',
    ];

    foreach ($expectedFiles as $relative => $declaration) {
        $contents = @file_get_contents($root.'/'.$relative);
        assertTrue(is_string($contents), 'Expected renamed file is missing: '.$relative);
        assertContainsText($declaration, $contents, 'Expected renamed declaration is missing in '.$relative.'.');
    }

    $config = require $root.'/config/acme-dispatch.php';
    assertSameValue('acme-dispatch', $config['route_prefix'] ?? null, 'Configured route prefix differs.');

    $runtimeRoots = ['app', 'config', 'database', 'resources', 'routes'];
    $forbidden = ['Modules\\AddonKit', 'phpvms/addon-kit', 'AddonKit', 'addon-kit', 'addon_kit'];
    $runtimeContents = '';

    foreach ($runtimeRoots as $directory) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root.'/'.$directory, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }

            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            $runtimeContents .= file_get_contents($file->getPathname());

            foreach ($forbidden as $oldIdentity) {
                assertTrue(!str_contains($relative, $oldIdentity), sprintf('Runtime filename [%s] retains [%s].', $relative, $oldIdentity));
            }
        }
    }

    foreach ($forbidden as $oldIdentity) {
        assertTrue(!str_contains($runtimeContents, $oldIdentity), 'Runtime files retain stock identity: '.$oldIdentity);
    }

    assertContainsText("config('acme-dispatch.route_prefix', 'acme-dispatch')", $runtimeContents, 'Routes do not use the new alias.');
    assertContainsText("addon_setting('acme/dispatch'", $runtimeContents, 'Addon settings do not use the new registry ID.');
    assertContainsText("'acme_dispatch_example_records'", $runtimeContents, 'Database code does not use the new snake identity.');
    assertContainsText("'acme-dispatch::", $runtimeContents, 'Runtime views do not use the new alias.');
}

test('unattended configuration uses one identity throughout the generated copy', function (): void {
    ['root' => $root, 'result' => $result] = configuredCopy();

    try {
        assertSameValue(0, $result['exit'], 'Unattended configuration failed: '.$result['stderr']);
        assertConfiguredIdentity($root);
    } finally {
        removeDirectory($root);
    }
});

test('generator stubs remain available after configuration', function (): void {
    ['root' => $root] = configuredCopy();

    try {
        $stubs = [
            'admin-panel-provider',
            'event-listener',
            'filter-listener',
            'policy',
            'render-listener',
            'settings',
        ];

        foreach ($stubs as $stub) {
            $contents = file_get_contents($root.'/stubs/'.$stub.'.stub');

            assertTrue(is_string($contents), 'Generator stub is missing: '.$stub);
            assertContainsText('{{ namespace }}', $contents, 'Generator stub lost its namespace placeholder: '.$stub);
            assertContainsText('{{ class }}', $contents, 'Generator stub lost its class placeholder: '.$stub);
        }

        foreach (['event-listener', 'filter-listener', 'policy', 'render-listener'] as $stub) {
            $contents = file_get_contents($root.'/stubs/'.$stub.'.stub');

            assertTrue(is_string($contents), 'Targeted generator stub is missing: '.$stub);
            assertContainsText('{{ target }}', $contents, 'Generator stub lost its target placeholder: '.$stub);
        }
    } finally {
        removeDirectory($root);
    }
});

test('derived themes support inherited replacement and additive options', function (): void {
    $fixture = airsideFixture();

    try {
        foreach (['inherited', 'replacement', 'additive'] as $mode) {
            $root = temporaryDirectory();
            copyProject($root);

            try {
                $result = runProcess([
                    PHP_BINARY,
                    'configure.php',
                    '--registry-id=acme/dispatch-'.$mode,
                    '--name=Dispatch '.ucfirst($mode),
                    '--type=theme',
                    '--theme-mode=derived',
                    '--theme-options='.$mode,
                    '--airside='.$fixture['airside'],
                    '--override=resources/views/partials/head.blade.php',
                    '--no-interaction',
                ], $root);

                assertSameValue(0, $result['exit'], 'Derived theme configuration failed: '.$result['stderr']);
                $manifest = jsonFile($root.'/manifest.json');
                $theme = jsonFile($root.'/theme.json');
                $provider = file_get_contents($root.'/app/Providers/Dispatch'.ucfirst($mode).'ThemeServiceProvider.php');
                assertSameValue('theme', $manifest['type'] ?? null, 'Derived manifest type differs.');
                assertSameValue('airside', $theme['extends'] ?? null, 'Derived theme does not extend Airside.');
                assertTrue(is_string($provider), 'Derived theme provider is missing.');
                assertTrue(is_file($root.'/resources/views/partials/head.blade.php'), 'Selected override is missing.');
                assertTrue(!is_file($root.'/resources/views/home.blade.php'), 'Unselected override was copied.');
                assertTrue(!is_dir($root.'/database'), 'Module database files remain in the theme.');
                assertTrue(is_file($root.'/.agents/skills/phpvms-theme-development/SKILL.md'), 'Bundled theme skill was removed.');
                assertTrue(is_file($root.'/stubs/settings.stub'), 'Generator stubs were removed.');

                if ($mode === 'inherited') {
                    assertTrue(!str_contains($provider, 'ThemeOptions'), 'Inherited theme unexpectedly owns option fields.');
                } elseif ($mode === 'replacement') {
                    assertContainsText('registerThemeOptions', $provider, 'Replacement option method is missing.');
                } else {
                    assertContainsText('extendThemeOptions', $provider, 'Additive option method is missing.');
                }
            } finally {
                removeDirectory($root);
            }
        }
    } finally {
        removeDirectory($fixture['root']);
    }
});

test('standalone themes localize Airside assets and preserve the source', function (): void {
    $fixture = airsideFixture();
    $before = snapshot($fixture['airside']);
    $root = temporaryDirectory();
    copyProject($root);

    try {
        $result = runProcess([
            PHP_BINARY,
            'configure.php',
            '--registry-id=acme/dispatch-sky',
            '--name=Dispatch Sky',
            '--type=theme',
            '--theme-mode=standalone',
            '--airside='.$fixture['airside'],
            '--phpvms-root='.$fixture['phpvms'],
            '--no-interaction',
        ], $root);

        assertSameValue(0, $result['exit'], 'Standalone theme configuration failed: '.$result['stderr']);
        $manifest = jsonFile($root.'/manifest.json');
        $composer = jsonFile($root.'/composer.json');
        $package = jsonFile($root.'/package.json');
        $theme = jsonFile($root.'/theme.json');
        $provider = file_get_contents($root.'/app/Providers/DispatchSkyThemeServiceProvider.php');
        assertSameValue('acme/dispatch-sky', $manifest['registry_id'] ?? null, 'Standalone manifest registry ID differs.');
        assertSameValue('acme/dispatch-sky', $composer['name'] ?? null, 'Standalone Composer name differs.');
        assertTrue(array_key_exists('extends', $theme) && $theme['extends'] === null, 'Standalone theme still extends Airside.');
        assertTrue(is_string($provider), 'Standalone provider is missing.');
        assertContainsText("Blade::directive('dispatchSkyVite'", $provider, 'Standalone Vite directive differs.');
        assertContainsText('from "../lib/passkeys"', (string) file_get_contents($root.'/resources/js/islands/passkeys.ts'), 'Passkeys import was not localized.');
        assertTrue(is_file($root.'/resources/vendor/tallstackui/css/v4.css'), 'TallStackUI CSS was not localized.');
        assertTrue(is_file($root.'/resources/vendor/render-hook.blade.php'), 'Render hook view was not localized.');
        assertTrue(!array_key_exists('@phpvms/passkeys', $package['dependencies'] ?? []), 'Workspace passkeys dependency remains.');
        assertSameValue('^0.4.1', $package['dependencies']['@laravel/passkeys'] ?? null, 'Published passkeys dependency is missing.');
        assertSameValue('^21.0.0', $package['devDependencies']['happy-dom'] ?? null, 'Standalone DOM test environment is missing.');
        assertContainsText('environment: "happy-dom"', (string) file_get_contents($root.'/vitest.config.ts'), 'Standalone Vitest environment differs.');
        assertSameValue($before, snapshot($fixture['airside']), 'Standalone configuration changed the Airside source.');
        assertTrue(is_file($root.'/.agents/skills/phpvms-theme-development/SKILL.md'), 'Bundled theme skill was removed.');

        $zip = $root.'/build/theme.zip';
        $build = runProcess([PHP_BINARY, 'scripts/build-release.php', $zip], $root);
        assertSameValue(0, $build['exit'], 'Standalone theme release build failed: '.$build['stderr']);
        $archive = new ZipArchive();
        assertSameValue(true, $archive->open($zip), 'Unable to open standalone theme ZIP.');
        assertTrue($archive->locateName('theme.json') !== false, 'Standalone theme ZIP lacks theme.json.');
        assertTrue($archive->locateName('resources/vendor/tallstackui/css/v4.css') !== false, 'Standalone theme ZIP lacks localized assets.');
        assertTrue($archive->locateName('stubs/settings.stub') === false, 'Standalone theme ZIP contains generator stubs.');
        $archive->close();
    } finally {
        removeDirectory($root);
        removeDirectory($fixture['root']);
    }
});

test('theme validation fails without partial writes', function (): void {
    $fixture = airsideFixture();
    $root = temporaryDirectory();
    copyProject($root);
    $before = snapshot($root);

    try {
        $result = runProcess([
            PHP_BINARY,
            'configure.php',
            '--registry-id=acme/bad-theme',
            '--name=Bad Theme',
            '--type=theme',
            '--airside='.$fixture['airside'],
            '--override=../../.env',
            '--no-interaction',
        ], $root);

        assertSameValue(1, $result['exit'], 'Unsafe theme override was accepted.');
        assertSameValue($before, snapshot($root), 'Failed theme configuration changed project files.');
    } finally {
        removeDirectory($root);
        removeDirectory($fixture['root']);
    }
});

test('interactive configuration accepts the documented answers', function (): void {
    ['root' => $root, 'result' => $result] = configuredCopy(true);

    try {
        assertSameValue(0, $result['exit'], 'Interactive configuration failed: '.$result['stderr']);
        assertTrue(
            str_contains($result['stdout'], 'Configuration complete.') || str_contains($result['stdout'], 'Already configured'),
            'Interactive configuration did not complete or recognize an existing configuration.',
        );
        assertConfiguredIdentity($root);
    } finally {
        removeDirectory($root);
    }
});

test('invalid registry IDs fail before any file changes', function (): void {
    $root = temporaryDirectory();
    copyProject($root);
    $before = snapshot($root);

    try {
        $result = runProcess([
            PHP_BINARY,
            'configure.php',
            '--registry-id=Acme/Dispatch',
            '--name=Acme Dispatch',
            '--description=Dispatch tools',
            '--no-interaction',
        ], $root);
        assertSameValue(1, $result['exit'], 'Invalid registry ID was accepted.');
        assertContainsText('lowercase author/package pair', $result['stderr'], 'Invalid registry ID error is not specific.');
        assertSameValue($before, snapshot($root), 'Invalid registry ID changed files.');
    } finally {
        removeDirectory($root);
    }
});

test('invalid descriptions fail before any file changes', function (): void {
    $root = temporaryDirectory();
    copyProject($root);
    $before = snapshot($root);

    try {
        $result = runProcess([
            PHP_BINARY,
            'configure.php',
            '--registry-id=acme/dispatch',
            '--name=Acme Dispatch',
            '--description= Dispatch tools ',
            '--no-interaction',
        ], $root);
        assertSameValue(1, $result['exit'], 'Invalid description was accepted.');
        assertContainsText('must not be empty or start or end with whitespace', $result['stderr'], 'Invalid description error is not specific.');
        assertSameValue($before, snapshot($root), 'Invalid description changed files.');
    } finally {
        removeDirectory($root);
    }
});

test('configuration preserves Git metadata and unknown user files', function (): void {
    $root = temporaryDirectory();
    copyProject($root);
    mkdir($root.'/.git', 0777, true);
    mkdir($root.'/notes', 0777, true);
    file_put_contents($root.'/.git/sentinel', 'git metadata');
    file_put_contents($root.'/notes/custom.txt', 'keep me');

    try {
        $result = runProcess([
            PHP_BINARY,
            'configure.php',
            '--registry-id=acme/dispatch',
            '--name=Acme Dispatch',
            '--description=Dispatch tools',
            '--no-interaction',
        ], $root);
        assertSameValue(0, $result['exit'], 'Configuration failed: '.$result['stderr']);
        assertSameValue('git metadata', file_get_contents($root.'/.git/sentinel'), 'Git metadata changed.');
        assertSameValue('keep me', file_get_contents($root.'/notes/custom.txt'), 'Unknown user file changed.');
    } finally {
        removeDirectory($root);
    }
});

test('rerunning configuration makes no further changes', function (): void {
    ['root' => $root, 'result' => $first] = configuredCopy();

    try {
        assertSameValue(0, $first['exit'], 'Initial configuration failed: '.$first['stderr']);
        $before = snapshot($root);
        $second = runProcess([
            PHP_BINARY,
            'configure.php',
            '--registry-id=acme/dispatch',
            '--name=Acme Dispatch',
            '--description=Dispatch tools',
            '--no-interaction',
        ], $root);
        assertSameValue(0, $second['exit'], 'Repeated configuration failed: '.$second['stderr']);
        assertSameValue($before, snapshot($root), 'Repeated configuration changed files.');
    } finally {
        removeDirectory($root);
    }
});

test('release builder creates a ZIP with runtime files at its root', function (): void {
    $root = temporaryDirectory();
    copyProject($root);
    $manifest = jsonFile($root.'/manifest.json');
    $registryId = $manifest['registry_id'] ?? null;
    $version = $manifest['version'] ?? null;
    assertTrue(is_string($registryId) && is_string($version), 'Copy manifest lacks registry_id or version.');
    $zipPath = $root.'/build/'.str_replace('/', '-', $registryId).'-'.$version.'.zip';

    try {
        $result = runProcess([PHP_BINARY, 'scripts/build-release.php'], $root);
        assertSameValue(0, $result['exit'], 'Release build failed: '.$result['stderr']);
        assertTrue(is_file($zipPath), 'Release ZIP name was not derived from registry_id and version.');
        $archive = new ZipArchive();
        assertSameValue(true, $archive->open($zipPath), 'Release ZIP cannot be opened.');
        $entries = [];

        for ($index = 0; $index < $archive->numFiles; $index++) {
            $entries[] = $archive->getNameIndex($index);
        }

        $archive->close();
        assertTrue(in_array('manifest.json', $entries, true), 'Release ZIP does not contain manifest.json at its root.');
        assertTrue(in_array('composer.json', $entries, true), 'Release ZIP does not contain composer.json at its root.');
        $provider = $manifest['providers'][0] ?? null;
        assertTrue(is_string($provider), 'Copy manifest lacks a provider.');
        $providerPath = 'app/Providers/'.substr($provider, (int) strrpos($provider, '\\') + 1).'.php';
        assertTrue(in_array($providerPath, $entries, true), 'Release ZIP does not contain its manifest provider.');
        assertTrue(in_array('config/'.$manifest['alias'].'.php', $entries, true), 'Release ZIP does not contain config files.');
        $tableStem = str_replace(['/', '-', '.'], '_', $registryId);
        $migrationEntries = array_values(array_filter(
            $entries,
            static fn (string $entry): bool => preg_match('#^database/migrations/.+_create_'.preg_quote($tableStem, '#').'_example_records_table\.php$#', $entry) === 1,
        ));
        assertSameValue(1, count($migrationEntries), 'Release ZIP migration filename does not match its registry identity.');
        $migrationSource = file_get_contents('zip://'.$zipPath.'#'.$migrationEntries[0]);
        assertTrue(is_string($migrationSource), 'Release ZIP migration cannot be read.');
        assertContainsText("'{$tableStem}_example_records'", $migrationSource, 'Release ZIP table does not begin with the registry author and package identity.');
        assertTrue(in_array('resources/views/index.blade.php', $entries, true), 'Release ZIP does not contain resource files.');
        assertTrue(in_array('routes/web.php', $entries, true), 'Release ZIP does not contain route files.');
        assertTrue(in_array('README.md', $entries, true), 'Release ZIP does not contain README.md.');
        assertTrue(in_array('LICENSE', $entries, true), 'Release ZIP does not contain LICENSE.');
    } finally {
        removeDirectory($root);
    }
});

test('release ZIP excludes development-only files', function (): void {
    $root = temporaryDirectory();
    copyProject($root);
    mkdir($root.'/.agents/skills/example', 0777, true);
    mkdir($root.'/.vscode', 0777, true);
    mkdir($root.'/secrets', 0777, true);
    file_put_contents($root.'/.agents/skills/example/SKILL.md', 'development guidance');
    file_put_contents($root.'/.vscode/settings.json', '{}');
    file_put_contents($root.'/.env.local', 'APP_KEY=secret');
    file_put_contents($root.'/auth.json', '{}');
    file_put_contents($root.'/secrets/signing.key', 'secret');
    file_put_contents($root.'/secrets/certificate.pem', 'secret');
    file_put_contents($root.'/secrets/certificate.p12', 'secret');
    file_put_contents($root.'/secrets/certificate.pfx', 'secret');
    $zipRoot = temporaryDirectory();
    $zipPath = $zipRoot.'/addon-kit.zip';

    try {
        $result = runProcess([PHP_BINARY, 'scripts/build-release.php', $zipPath], $root);
        assertSameValue(0, $result['exit'], 'Release build failed: '.$result['stderr']);
        $archive = new ZipArchive();
        assertSameValue(true, $archive->open($zipPath), 'Release ZIP cannot be opened.');
        $entries = [];

        for ($index = 0; $index < $archive->numFiles; $index++) {
            $entries[] = (string) $archive->getNameIndex($index);
        }

        $archive->close();
        $forbiddenPrefixes = ['.agents/skills/', '.git/', '.github/', '.vscode/', 'build/', 'scripts/', 'src/', 'stubs/', 'tests/', 'vendor/'];
        $forbiddenFiles = ['.gitignore', 'configure.php', 'vitest.config.ts', '.env.local', 'auth.json', 'secrets/signing.key', 'secrets/certificate.pem', 'secrets/certificate.p12', 'secrets/certificate.pfx'];

        foreach ($forbiddenFiles as $forbiddenFile) {
            assertTrue(!in_array($forbiddenFile, $entries, true), sprintf('Release ZIP contains development or credential file [%s].', $forbiddenFile));
        }

        foreach ($entries as $entry) {
            foreach ($forbiddenPrefixes as $prefix) {
                assertTrue(!str_starts_with($entry, $prefix), sprintf('Release ZIP contains development path [%s].', $entry));
            }
        }
    } finally {
        removeDirectory($root);
        removeDirectory($zipRoot);
    }
});

test('GitHub source archives retain the standalone configurator and skills', function (): void {
    $attributes = file_get_contents(__DIR__.'/../.gitattributes');

    assertTrue(is_string($attributes), '.gitattributes cannot be read.');

    foreach (['/.agents/skills export-ignore', '/configure.php export-ignore', '/src export-ignore'] as $excluded) {
        assertTrue(!str_contains($attributes, $excluded), sprintf('Source archives exclude required path rule [%s].', $excluded));
    }
});

$failures = 0;

foreach ($tests as $name => $test) {
    try {
        $test();
        fwrite(STDOUT, "PASS  {$name}\n");
    } catch (Throwable $throwable) {
        $failures++;
        fwrite(STDERR, "FAIL  {$name}\n{$throwable->getMessage()}\n");
    }
}

fwrite(STDOUT, sprintf("\n%d passed, %d failed.\n", count($tests) - $failures, $failures));
exit($failures === 0 ? 0 : 1);
