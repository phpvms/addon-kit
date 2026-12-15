<?php

declare(strict_types=1);

namespace Modules\AddonKit\Listeners;

use App\Contracts\Addons\Attributes\AddonListener;
use Illuminate\Support\Facades\Log;
use Modules\AddonKit\Events\ExampleRecordCreated;

#[AddonListener]
final class LogExampleRecordCreated
{
    public function handle(ExampleRecordCreated $event): void
    {
        if (!config('addon-kit.log_record_events', true)) {
            return;
        }

        Log::info('phpVMS Addon Kit example record created.', [
            'record_id' => $event->record->getKey(),
            'user_id'   => $event->record->user_id,
        ]);
    }
}
