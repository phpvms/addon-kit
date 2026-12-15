<?php

declare(strict_types=1);

namespace Modules\AddonKit\Hooks\Pireps;

use App\Contracts\Addons\Attributes\AddonListener;
use App\Features\Hooks\Fill;
use App\Features\Hooks\Listeners\RenderListener;
use App\Hooks\Slots\SlotPirepDetail;

#[AddonListener]
final class ShowAddonKitDetails extends RenderListener
{
    public function render(SlotPirepDetail $hook): void
    {
        if (!addon_setting('phpvms/addon-kit', 'show_pirep_detail', false)) {
            return;
        }

        $hook->add(Fill::view('addon-kit::hooks.pirep-detail', [
            'pirep' => $hook->pirep,
        ]));
    }
}
