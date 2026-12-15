<?php

declare(strict_types=1);

namespace Modules\AddonKit\Providers;

use App\Contracts\Addons\AddonServiceProvider;
use Modules\AddonKit\Settings\AddonKitSettings;
use Override;

final class AddonKitServiceProvider extends AddonServiceProvider
{
    #[Override]
    public function registerSettings(): array
    {
        return [AddonKitSettings::class];
    }

    #[Override]
    protected function addonNamespace(): string
    {
        return 'addon-kit';
    }
}
