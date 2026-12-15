<?php

declare(strict_types=1);

namespace Modules\AddonKit\Models;

use App\Contracts\Addons\Attributes\AddonModel;
use Illuminate\Database\Eloquent\Model;

#[AddonModel]
final class ExampleRecord extends Model
{
    protected $table = 'phpvms_addon_kit_example_records';

    /** @var list<string> */
    protected $fillable = ['user_id', 'title'];
}
