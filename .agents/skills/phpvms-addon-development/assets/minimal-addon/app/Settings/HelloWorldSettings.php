<?php

declare(strict_types=1);

namespace Example\HelloWorld\Settings;

use App\Contracts\Addons\AddonSettings;
use App\Support\Settings\SettingField;

final class HelloWorldSettings extends AddonSettings
{
    #[SettingField(label: 'Show hello-world message')]
    public bool $enabled = true;
}
