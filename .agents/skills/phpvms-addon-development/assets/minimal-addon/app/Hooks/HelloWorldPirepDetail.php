<?php

declare(strict_types=1);

namespace Example\HelloWorld\Hooks;

use App\Contracts\Addons\Attributes\AddonListener;
use App\Features\Hooks\Fill;
use App\Features\Hooks\Listeners\RenderListener;
use App\Hooks\Slots\SlotPirepDetail;

#[AddonListener]
final class HelloWorldPirepDetail extends RenderListener
{
    public function render(SlotPirepDetail $hook): void
    {
        if (!addon_setting('hello-world', 'enabled')) {
            return;
        }

        $hook->add(Fill::html('<p>Hello from the example addon.</p>'));
    }
}
