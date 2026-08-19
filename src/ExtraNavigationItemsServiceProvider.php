<?php

declare(strict_types=1);

namespace Magicoli\ExtraNavigationItems;

use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class ExtraNavigationItemsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        // Registers the 'extra-navigation-items::' view namespace against resources/views —
        // navigation-items.blade.php, see NavigationItemsPlugin::VIEW. Run straight from the
        // package: nothing to publish, no host copy to drift from it.
        $package->name('extra-navigation-items')->hasViews();
    }

    public function packageRegistered(): void
    {
        // Shared across every NavigationItemsPlugin instance in a request, so calls at the same
        // hook merge into one menu instead of each standing up its own. See NavigationItemsRegistry.
        $this->app->singleton(NavigationItemsRegistry::class);
    }

    public function packageBooted(): void
    {
        // The package's own stylesheet, served by Filament: the footer (this package's own view)
        // and the user-menu trigger from the published override are markup that should look right
        // out of the box. A host may restyle by publishing the -styles group.
        FilamentAsset::register([
            Css::make('extra-navigation-items', __DIR__ . '/../resources/css/extra-navigation-items.css'),
        ], package: 'magicoli/extra-navigation-items');

        // The Filament view overrides — user-menu, topbar and sidebar — are OPT-IN, published into
        // the host's own resources/views/vendor/filament-panels. They make the user menu, and the
        // USER_MENU_BEFORE/AFTER hooks inside it, render whether or not a user is signed in — which
        // is what places this package's items correctly on a public page. They are forks of
        // Filament's own views, version-coupled by nature, so they are never applied automatically:
        //
        //     php artisan vendor:publish --tag=extra-navigation-items-overrides
        //
        $this->publishes([
            __DIR__ . '/../resources/views/filament-panels' => resource_path('views/vendor/filament-panels'),
        ], 'extra-navigation-items-overrides');

        // The styling, publishable to be OVERRIDDEN — never needed for the package to work.
        $this->publishes([
            __DIR__ . '/../resources/css' => resource_path('css/vendor/extra-navigation-items'),
        ], 'extra-navigation-items-styles');
    }
}
