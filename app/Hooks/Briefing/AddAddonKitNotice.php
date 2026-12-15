<?php

declare(strict_types=1);

namespace Modules\AddonKit\Hooks\Briefing;

use App\Contracts\Addons\Attributes\AddonListener;
use App\Enums\BriefingItemKind;
use App\Features\Hooks\Listeners\FilterListener;
use App\Hooks\Filters\FilterBriefingTimeline;
use App\Http\Data\BriefingTimelineItemData;

#[AddonListener]
final class AddAddonKitNotice extends FilterListener
{
    /**
     * @return list<BriefingTimelineItemData>
     */
    public function filter(FilterBriefingTimeline $hook): array
    {
        if (!addon_setting('phpvms/addon-kit', 'add_briefing_notice', false)) {
            return $hook->value;
        }

        return [
            ...$hook->value,
            new BriefingTimelineItemData(
                kind: BriefingItemKind::Notice,
                anchor: $hook->flight->dpt_airport_id,
                title: 'phpVMS Addon Kit example notice',
                detail: 'This item was added by a filter listener.',
                source: 'phpvms/addon-kit',
            ),
        ];
    }
}
