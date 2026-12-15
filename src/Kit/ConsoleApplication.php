<?php

declare(strict_types=1);

namespace PhpVms\AddonKit\Kit;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class ConsoleApplication
{
    /** @param list<string> $arguments */
    public function run(array $arguments, string $root): int
    {
        try {
            $options = $this->parse(array_slice($arguments, 1));

            if ($options['help']) {
                $this->usage();

                return 0;
            }

            $interactive = !$options['non-interactive'] && $this->isInteractive();
            $registryId = $options['registry-id'] ?? ($interactive ? $this->prompt('Registry ID (author/package)') : null);
            $displayName = $options['display-name'] ?? ($interactive ? $this->prompt('Display name') : null);
            $description = $options['description'] ?? ($interactive ? $this->optionalPrompt('Description (Enter to keep the current description)') : null);

            if ($registryId === null || $displayName === null) {
                throw new InvalidArgumentException('Registry ID and display name are required in non-interactive mode.');
            }

            $target = AddonIdentity::target($registryId, $displayName);
            $type = $options['type'] ?? 'module';

            if (!in_array($type, ['module', 'theme'], true)) {
                throw new InvalidArgumentException('Type must be module or theme.');
            }

            if ($type === 'theme') {
                return $this->runTheme($options, $target, $description, $root, $interactive);
            }

            if ($options['theme-mode'] !== null
                || $options['airside'] !== null
                || $options['phpvms-root'] !== null
                || $options['theme-options'] !== null
                || $options['overrides'] !== []) {
                throw new InvalidArgumentException('Theme options require --type=theme.');
            }

            $plan = (new Configurator())->plan($root, $target, $description);

            if ($plan->isEmpty()) {
                fwrite(STDOUT, "Already configured; no changes are needed.\n");

                return 0;
            }

            fwrite(STDOUT, sprintf(
                "\nRegistry ID: %s\nDisplay name: %s\nAlias: %s\nNamespace: %s\nProvider: %s\n\n",
                $target->registryId,
                $target->displayName,
                $target->alias,
                $target->namespace,
                $target->provider,
            ));

            foreach ($plan->descriptions() as $index => $description) {
                fwrite(STDOUT, sprintf('  %d. %s%s', $index + 1, $description, PHP_EOL));
            }

            if ($options['dry-run']) {
                fwrite(STDOUT, "\nDry run only; no files were changed.\n");

                return 0;
            }

            if ($interactive && !$options['yes'] && !$this->confirm("\nApply these changes?")) {
                fwrite(STDOUT, "No files were changed.\n");

                return 0;
            }

            $plan->apply();
            fwrite(STDOUT, "\nConfiguration complete.\n");

            return 0;
        } catch (Throwable $throwable) {
            fwrite(STDERR, 'Error: '.$throwable->getMessage().PHP_EOL);

            return 1;
        }
    }

    /**
     * @param array{
     *     registry-id: ?string,
     *     display-name: ?string,
     *     description: ?string,
     *     type: ?string,
     *     theme-mode: ?string,
     *     airside: ?string,
     *     phpvms-root: ?string,
     *     theme-options: ?string,
     *     overrides: list<string>,
     *     non-interactive: bool,
     *     dry-run: bool,
     *     yes: bool,
     *     help: bool
     * } $options
     */
    private function runTheme(array $options, AddonIdentity $target, ?string $description, string $root, bool $interactive): int
    {
        $mode = $options['theme-mode'] ?? 'derived';
        $airside = $options['airside'];

        if ($airside === null && $interactive) {
            $airside = $this->prompt('Local Airside source path');
        }

        if ($airside === null || $airside === '') {
            throw new InvalidArgumentException('A local Airside source is required for theme configuration.');
        }

        $optionsMode = $options['theme-options'] ?? ($mode === 'standalone' ? 'replacement' : 'inherited');
        $themes = new ThemeConfigurator();
        $themes->configure(
            $root,
            $target,
            $mode,
            $airside,
            $options['overrides'],
            $optionsMode,
            $options['phpvms-root'],
            $description,
            false,
        );

        fwrite(STDOUT, sprintf(
            "\nRegistry ID: %s\nDisplay name: %s\nType: theme\nTheme mode: %s\nTheme options: %s\n\n",
            $target->registryId,
            $target->displayName,
            $mode,
            $optionsMode,
        ));

        if ($options['dry-run']) {
            fwrite(STDOUT, "Dry run only; no files were changed.\n");

            return 0;
        }

        if ($interactive && !$options['yes'] && !$this->confirm('Replace the module runtime with this theme?')) {
            fwrite(STDOUT, "No files were changed.\n");

            return 0;
        }

        $themes->configure(
            $root,
            $target,
            $mode,
            $airside,
            $options['overrides'],
            $optionsMode,
            $options['phpvms-root'],
            $description,
        );
        fwrite(STDOUT, "Configuration complete.\n");

        return 0;
    }

    /**
     * @param list<string> $arguments
     * @return array{
     *     registry-id: ?string,
     *     display-name: ?string,
     *     description: ?string,
     *     type: ?string,
     *     theme-mode: ?string,
     *     airside: ?string,
     *     phpvms-root: ?string,
     *     theme-options: ?string,
     *     overrides: list<string>,
     *     non-interactive: bool,
     *     dry-run: bool,
     *     yes: bool,
     *     help: bool
     * }
     */
    private function parse(array $arguments): array
    {
        $options = [
            'registry-id'     => null,
            'display-name'    => null,
            'description'     => null,
            'type'            => null,
            'theme-mode'      => null,
            'airside'         => null,
            'phpvms-root'     => null,
            'theme-options'   => null,
            'overrides'       => [],
            'non-interactive' => false,
            'dry-run'         => false,
            'yes'             => false,
            'help'            => false,
        ];
        $positionals = [];

        for ($index = 0; $index < count($arguments); $index++) {
            $argument = $arguments[$index];

            if ($argument === '--no-interaction' || $argument === '--non-interactive') {
                $options['non-interactive'] = true;
            } elseif ($argument === '--dry-run') {
                $options['dry-run'] = true;
            } elseif ($argument === '--yes' || $argument === '-y') {
                $options['yes'] = true;
            } elseif ($argument === '--help' || $argument === '-h') {
                $options['help'] = true;
            } elseif (preg_match('/^--(?:registry-id|display-name|name|description|type|theme-mode|airside|phpvms-root|theme-options|override)=(.*)$/', $argument, $match) === 1) {
                $key = match (true) {
                    str_starts_with($argument, '--registry-id=')   => 'registry-id',
                    str_starts_with($argument, '--description=')   => 'description',
                    str_starts_with($argument, '--type=')          => 'type',
                    str_starts_with($argument, '--theme-mode=')    => 'theme-mode',
                    str_starts_with($argument, '--airside=')       => 'airside',
                    str_starts_with($argument, '--phpvms-root=')   => 'phpvms-root',
                    str_starts_with($argument, '--theme-options=') => 'theme-options',
                    str_starts_with($argument, '--override=')      => 'overrides',
                    default                                        => 'display-name',
                };

                if ($key === 'overrides') {
                    $options['overrides'][] = $match[1];
                } else {
                    $options[$key] = $match[1];
                }
            } elseif (in_array($argument, ['--registry-id', '--display-name', '--name', '--description', '--type', '--theme-mode', '--airside', '--phpvms-root', '--theme-options', '--override'], true)) {
                $value = $arguments[++$index] ?? null;

                if ($value === null || str_starts_with($value, '-')) {
                    throw new InvalidArgumentException(sprintf('Option [%s] requires a value.', $argument));
                }

                $key = match ($argument) {
                    '--registry-id'   => 'registry-id',
                    '--description'   => 'description',
                    '--type'          => 'type',
                    '--theme-mode'    => 'theme-mode',
                    '--airside'       => 'airside',
                    '--phpvms-root'   => 'phpvms-root',
                    '--theme-options' => 'theme-options',
                    '--override'      => 'overrides',
                    default           => 'display-name',
                };

                if ($key === 'overrides') {
                    $options['overrides'][] = $value;
                } else {
                    $options[$key] = $value;
                }
            } elseif (str_starts_with($argument, '-')) {
                throw new InvalidArgumentException(sprintf('Unknown option [%s].', $argument));
            } else {
                $positionals[] = $argument;
            }
        }

        if (count($positionals) > 2) {
            throw new InvalidArgumentException('Expected at most a registry ID and display name.');
        }

        $options['registry-id'] ??= $positionals[0] ?? null;
        $options['display-name'] ??= $positionals[1] ?? null;

        return $options;
    }

    private function prompt(string $label): string
    {
        fwrite(STDOUT, $label.': ');
        $value = fgets(STDIN);

        if ($value === false) {
            throw new RuntimeException('Input ended before configuration was complete.');
        }

        return trim($value);
    }

    private function confirm(string $label): bool
    {
        fwrite(STDOUT, $label.' [y/N] ');
        $value = fgets(STDIN);

        return $value !== false && in_array(strtolower(trim($value)), ['y', 'yes'], true);
    }

    private function optionalPrompt(string $label): ?string
    {
        $value = $this->prompt($label);

        return $value === '' ? null : $value;
    }

    private function isInteractive(): bool
    {
        return function_exists('stream_isatty') && stream_isatty(STDIN);
    }

    private function usage(): void
    {
        fwrite(STDOUT, <<<'TEXT'
Configure this phpVMS addon kit.

Usage:
  php configure.php [options] <author/package> "Display Name"

Options:
  --registry-id <id>       Exact lowercase author/package registry ID
  --name <name>            Separate human-readable addon name
  --description <text>     Description for manifest.json and composer.json
  --type <type>            module (default) or theme
  --theme-mode <mode>      derived (default) or standalone
  --airside <path>         Local Airside theme source used for theme scaffolding
  --phpvms-root <path>     phpVMS root used to localize standalone theme assets
  --theme-options <mode>   inherited, replacement, or additive
  --override <path>        Airside view copied into a derived theme; repeatable
  --no-interaction         Require all input on the command line
  --dry-run                Validate and show the complete plan without writing
  --yes, -y                Skip the interactive confirmation
  --help, -h               Show this help

TEXT);
    }
}
