<?php

declare(strict_types=1);

namespace Modules\AddonKit\Settings;

use App\Contracts\Addons\AddonSettings;
use App\Support\Settings\SettingField;

final class AddonKitSettings extends AddonSettings
{
    #[SettingField(
        label: 'Show the PIREP detail example',
        description: 'Adds a small reference panel to the PIREP detail render hook.',
    )]
    public bool $show_pirep_detail = false;

    #[SettingField(
        label: 'Add a briefing notice',
        description: 'Adds a reference notice through the flight briefing filter.',
    )]
    public bool $add_briefing_notice = false;

    #[SettingField(
        label: 'Require a route before bidding',
        description: 'Denies the bid gate when a flight has no route.',
    )]
    public bool $require_route_for_bids = false;
}
