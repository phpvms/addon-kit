<?php

declare(strict_types=1);

namespace Example\HelloWorld\Providers;

use App\Contracts\Addons\AddonServiceProvider;
use Example\HelloWorld\Settings\HelloWorldSettings;

final class HelloWorldServiceProvider extends AddonServiceProvider
{
    /**
     * @return list<class-string<HelloWorldSettings>>
     */
    public function registerSettings(): array
    {
        return [HelloWorldSettings::class];
    }
}
