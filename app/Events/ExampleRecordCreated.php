<?php

declare(strict_types=1);

namespace Modules\AddonKit\Events;

use App\Contracts\Event;
use Modules\AddonKit\Models\ExampleRecord;

final class ExampleRecordCreated extends Event
{
    public function __construct(public ExampleRecord $record) {}
}
