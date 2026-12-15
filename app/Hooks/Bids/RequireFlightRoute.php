<?php

declare(strict_types=1);

namespace Modules\AddonKit\Hooks\Bids;

use App\Contracts\Addons\Attributes\AddonListener;
use App\Features\Hooks\GateResponse;
use App\Features\Hooks\Listeners\GateListener;
use App\Hooks\Gates\GatePlacingBid;

#[AddonListener]
final class RequireFlightRoute extends GateListener
{
    public function check(GatePlacingBid $hook): GateResponse
    {
        if (!addon_setting('phpvms/addon-kit', 'require_route_for_bids', false) || filled($hook->flight->route)) {
            return $hook->allow();
        }

        return $hook->deny('This flight needs a route before a bid can be placed.');
    }
}
