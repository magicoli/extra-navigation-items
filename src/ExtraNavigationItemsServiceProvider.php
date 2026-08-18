<?php

declare(strict_types=1);

namespace Magicoli\ExtraNavigationItems;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class ExtraNavigationItemsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        // Registers the 'extra-navigation-items::' view namespace against resources/views —
        // currently just navigation-items.blade.php, see NavigationItemsPlugin::VIEW. Run straight
        // from the package: nothing to publish, no host copy to drift from it. Publishing still
        // works for anyone wanting their own copy to restyle.
        $package->name('extra-navigation-items')->hasViews();
    }
}
