<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\View\PanelsRenderHook;
use Magicoli\ExtraNavigationItems\NavigationItemsPlugin;
use Magicoli\ExtraNavigationItems\NavigationItemsRegistry;

test('gives each instance a distinct id, so every registration survives Filament dedup', function (): void {
    // Filament stores plugins by getId(); a shared id would drop one registration's items. The
    // merging happens in the registry instead, so every instance keeps its own id.
    expect(NavigationItemsPlugin::make()->getId())->not->toBe(NavigationItemsPlugin::make()->getId());
});

test('adds items to the default USER_MENU_BEFORE menu', function (): void {
    NavigationItemsPlugin::make()
        ->items([NavigationItem::make()->label('Shortcut')->url('https://example.test')])
        ->boot(Filament::getDefaultPanel());

    expect(app(NavigationItemsRegistry::class)->render(PanelsRenderHook::USER_MENU_BEFORE))->toContain('Shortcut');
});

test('merges two registrations at the same hook into one menu, in order', function (): void {
    $registry = app(NavigationItemsRegistry::class);
    $registry->push(
        PanelsRenderHook::FOOTER,
        PanelsRenderHook::FOOTER,
        [
            NavigationItem::make()->label('First')->url('https://a.test'),
        ],
        NavigationItemsPlugin::VIEW,
    );
    $registry->push(
        PanelsRenderHook::FOOTER,
        PanelsRenderHook::FOOTER,
        [
            NavigationItem::make()->label('Second')->url('https://b.test'),
        ],
        NavigationItemsPlugin::VIEW,
    );

    $html = $registry->render(PanelsRenderHook::FOOTER);

    // One menu (one <ul>, one group class), both items, in registration order.
    expect(substr_count($html, 'extra-navigation-'))
        ->toBe(1)
        ->and(strpos($html, 'First'))
        ->toBeLessThan(strpos($html, 'Second'));
});

test('keeps a separate menu when a registration is given its own id', function (): void {
    $registry = app(NavigationItemsRegistry::class);
    $registry->push(
        PanelsRenderHook::FOOTER,
        'credits',
        [
            NavigationItem::make()->label('Credit')->url('https://a.test'),
        ],
        NavigationItemsPlugin::VIEW,
    );
    $registry->push(
        PanelsRenderHook::FOOTER,
        'links',
        [
            NavigationItem::make()->label('Link')->url('https://b.test'),
        ],
        NavigationItemsPlugin::VIEW,
    );

    $html = $registry->render(PanelsRenderHook::FOOTER);

    expect(substr_count($html, 'extra-navigation-'))
        ->toBe(2)
        ->and($html)
        ->toContain('extra-navigation-credits')
        ->toContain('extra-navigation-links')
        ->toContain('Credit')
        ->toContain('Link');
});

test('filters items by isVisible() at render time', function (): void {
    app(NavigationItemsRegistry::class)->push(
        PanelsRenderHook::FOOTER,
        PanelsRenderHook::FOOTER,
        [
            NavigationItem::make()->label('Shown')->url('https://a.test'),
            NavigationItem::make()->label('Hidden')->url('https://b.test')->visible(false),
        ],
        NavigationItemsPlugin::VIEW,
    );

    expect(app(NavigationItemsRegistry::class)->render(PanelsRenderHook::FOOTER))
        ->toContain('Shown')
        ->not->toContain('Hidden');
});

test('renders through Filament\'s own item component at the user menu', function (): void {
    // The one standard location it recognises: items sit inside the user menu, in the topbar or the
    // sidebar, so they render as that position's own navigation item.
    $rendered = view(NavigationItemsPlugin::VIEW, [
        'items' => [NavigationItem::make()->label('Docs')->url('https://example.test')],
        'hookName' => PanelsRenderHook::USER_MENU_BEFORE,
    ])->render();

    expect(str_contains($rendered, 'fi-topbar-nav-groups') || str_contains($rendered, 'fi-sidebar-group-items'))
        ->toBeTrue()
        ->and($rendered)
        ->toContain('Docs');
});

test('renders a plain list anywhere else, with no topbar or sidebar classes', function (): void {
    // At any other hook it is a menu of its own — a plain <ul> of links, never the main nav's markup.
    $rendered = view(NavigationItemsPlugin::VIEW, [
        'items' => [NavigationItem::make()->label('Docs')->url('https://example.test')],
        'hookName' => PanelsRenderHook::FOOTER,
        'group' => 'footer',
    ])->render();

    expect($rendered)
        ->toContain('extra-navigation-footer')
        ->toContain('<li')
        ->toContain('href="https://example.test"')
        ->not->toContain('<footer')
        ->not->toContain('fi-topbar')
        ->not->toContain('fi-sidebar');
});

test('renders items with no group when the view is borrowed directly', function (): void {
    // A host rendering the view itself passes items only; the plain menu then carries no extra class.
    $rendered = view(NavigationItemsPlugin::VIEW, [
        'items' => [NavigationItem::make()->label('Docs')->url('https://example.test')],
    ])->render();

    expect($rendered)->toContain('Docs')->toContain('https://example.test')->not->toContain('extra-navigation-');
});

test('forceSidebar renders sidebar-item markup at the user menu regardless of UserMenuPosition', function (): void {
    // The mobile drawer fallback (NavigationItemsRegistry::renderForSidebarFallback()) needs
    // sidebar-item markup even when the panel's real UserMenuPosition is Topbar - it renders into
    // the sidebar drawer, not wherever the on-screen trigger lives.
    $rendered = view(NavigationItemsPlugin::VIEW, [
        'items' => [NavigationItem::make()->label('Docs')->url('https://example.test')],
        'hookName' => PanelsRenderHook::USER_MENU_BEFORE,
        'forceSidebar' => true,
    ])->render();

    expect($rendered)
        ->toContain('fi-sidebar-group-items')
        ->not->toContain('fi-topbar-nav-groups')
        ->toContain('Docs');
});

test('renderForSidebarFallback renders the same items as render(), with sidebar markup', function (): void {
    app(NavigationItemsRegistry::class)->push(
        PanelsRenderHook::USER_MENU_BEFORE,
        PanelsRenderHook::USER_MENU_BEFORE,
        [
            NavigationItem::make()->label('Mobile shortcut')->url('https://example.test'),
        ],
        NavigationItemsPlugin::VIEW,
    );

    $html = app(NavigationItemsRegistry::class)->renderForSidebarFallback(PanelsRenderHook::USER_MENU_BEFORE);

    expect($html)
        ->toContain('fi-sidebar-group-items')
        ->toContain('Mobile shortcut');
});

test('lets a host override the default view', function (): void {
    $plugin = NavigationItemsPlugin::make()->view('host::custom-navigation');

    expect((new ReflectionProperty($plugin, 'view'))->getValue($plugin))
        ->toBe('host::custom-navigation')
        ->and(NavigationItemsPlugin::VIEW)
        ->toBe('extra-navigation-items::navigation-items');
});

test('offers the filament-panels view overrides opt-in, never applying them automatically', function (): void {
    // The user-menu / topbar / sidebar overrides are forks of Filament's own views, so they are
    // published, not forced: a host opts in with `vendor:publish --tag=extra-navigation-items-overrides`.
    $paths = \Illuminate\Support\ServiceProvider::pathsToPublish(
        \Magicoli\ExtraNavigationItems\ExtraNavigationItemsServiceProvider::class,
        'extra-navigation-items-overrides',
    );

    $source = array_key_first($paths);

    expect($paths)
        ->not->toBeEmpty()->and(is_file($source . '/components/user-menu.blade.php'))->toBeTrue()->and(is_file($source
        . '/livewire/topbar.blade.php'))->toBeTrue()->and(is_file($source . '/livewire/sidebar.blade.php'))->toBeTrue()
        // Not applied on its own: the stock Filament view (under vendor/filament) still wins.
        ->and(view('filament-panels::components.user-menu')->getPath())->toContain('vendor/filament')->and(
            view('filament-panels::components.user-menu')->getPath(),
        )
        ->not->toContain('resources/views/filament-panels');
});
