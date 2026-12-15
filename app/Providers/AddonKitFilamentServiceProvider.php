<?php

declare(strict_types=1);

namespace Modules\AddonKit\Providers;

use App\Contracts\Addons\AddonServiceProvider;
use Filament\Panel;
use Modules\AddonKit\FilamentExamples\Pages\AddonKitExamples;
use Modules\AddonKit\Settings\AddonKitSettings;
use Override;

/**
 * Opt-in Filament panel example. Replace the stock provider in manifest.json
 * with this provider to use it; do not list both providers.
 */
final class AddonKitFilamentServiceProvider extends AddonServiceProvider
{
    #[Override]
    public function registerSettings(): array
    {
        return [AddonKitSettings::class];
    }

    #[Override]
    public function registerAdminFilamentPanel(Panel $panel): Panel
    {
        return $panel
            ->brandName('phpVMS Addon Kit')
            ->pages([AddonKitExamples::class]);
    }

    #[Override]
    protected function addonNamespace(): string
    {
        return 'addon-kit';
    }
}
