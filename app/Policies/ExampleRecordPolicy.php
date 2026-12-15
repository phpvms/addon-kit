<?php

declare(strict_types=1);

namespace Modules\AddonKit\Policies;

use App\Contracts\Addons\Attributes\PolicyFor;
use App\Models\User;
use Modules\AddonKit\Models\ExampleRecord;

#[PolicyFor(ExampleRecord::class)]
final class ExampleRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ExampleRecord $record): bool
    {
        return $record->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, ExampleRecord $record): bool
    {
        return $record->user_id === $user->id;
    }
}
