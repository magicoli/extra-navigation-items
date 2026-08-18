<?php

declare(strict_types=1);

namespace Magicoli\ExtraNavigationItems\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;

/**
 * A minimal default panel, enough for filament() to resolve a current panel and for the
 * sidebar/topbar item components the view delegates to to render.
 */
class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('test')->path('test');
    }
}
