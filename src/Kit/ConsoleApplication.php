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
     * @param  list<string>                                                                                                                          $arguments
     * @return array{registry-id: ?string, display-name: ?string, description: ?string, non-interactive: bool, dry-run: bool, yes: bool, help: bool}
     */
    private function parse(array $arguments): array
    {
        $options = [
            'registry-id'     => null,
            'display-name'    => null,
            'description'     => null,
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
            } elseif (preg_match('/^--(?:registry-id|display-name|name|description)=(.*)$/', $argument, $match) === 1) {
                $key = match (true) {
                    str_starts_with($argument, '--registry-id=') => 'registry-id',
                    str_starts_with($argument, '--description=') => 'description',
                    default                                      => 'display-name',
                };
                $options[$key] = $match[1];
            } elseif (in_array($argument, ['--registry-id', '--display-name', '--name', '--description'], true)) {
                $value = $arguments[++$index] ?? null;

                if ($value === null || str_starts_with($value, '-')) {
                    throw new InvalidArgumentException(sprintf('Option [%s] requires a value.', $argument));
                }

                $key = match ($argument) {
                    '--registry-id' => 'registry-id',
                    '--description' => 'description',
                    default         => 'display-name',
                };
                $options[$key] = $value;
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
  --no-interaction         Require all input on the command line
  --dry-run                Validate and show the complete plan without writing
  --yes, -y                Skip the interactive confirmation
  --help, -h               Show this help

TEXT);
    }
}
