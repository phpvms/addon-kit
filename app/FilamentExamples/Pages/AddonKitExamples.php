<?php

declare(strict_types=1);

namespace Modules\AddonKit\FilamentExamples\Pages;

use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Modules\AddonKit\Models\ExampleRecord;
use Override;

final class AddonKitExamples extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Phosphor::FlaskLight;

    protected static ?string $navigationLabel = 'phpVMS Addon Kit examples';

    protected string $view = 'addon-kit::filament.pages.addon-kit-examples';

    #[Override]
    public function getHeading(): string
    {
        return 'phpVMS Addon Kit examples';
    }

    #[Override]
    public function getSubheading(): ?string
    {
        return 'A deliberately opt-in Filament page for phpVMS Addon Kit reference code.';
    }

    public function recordCount(): int
    {
        return ExampleRecord::query()
            ->where('user_id', Auth::id())
            ->count();
    }
}
