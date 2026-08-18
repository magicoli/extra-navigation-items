<?php

declare(strict_types=1);

use Filament\Navigation\NavigationItem;
use Filament\View\PanelsRenderHook;
use Magicoli\ExtraNavigationItems\NavigationItemsPlugin;

it('keys getId() by the render hook, so two instances at different hooks never collide', function (): void {
    // Filament stores plugins by getId() — $panel->plugins[$plugin->getId()] = $plugin (see
    // Panel::plugin()). A host attaching this plugin twice on one panel (its own shortcuts
    // alongside a footer, say) needs both to survive registration, not have the second overwrite
    // the first.
    $shortcuts = NavigationItemsPlugin::make();
    $footer = NavigationItemsPlugin::make()->renderHook(PanelsRenderHook::FOOTER);

    expect($shortcuts->getId())->not->toBe($footer->getId());
});

it('defaults to USER_MENU_BEFORE', function (): void {
    expect(NavigationItemsPlugin::make()->getId())
        ->toBe('navigation-items-plugin:' . PanelsRenderHook::USER_MENU_BEFORE);
});

it('filters items by isVisible() before boot() ever hands them to the view', function (): void {
    $plugin = NavigationItemsPlugin::make()->items([
        NavigationItem::make()->label('Shown')->url('https://example.test/shown'),
        NavigationItem::make()->label('Hidden')->url('https://example.test/hidden')->visible(false),
    ]);

    $visible = (new ReflectionMethod($plugin, 'visibleItems'))->invoke($plugin);

    expect($visible)->toHaveCount(1)->and($visible[0]->getLabel())->toBe('Shown');
});

it('renders items through the panel navigation chrome, with no hookName required', function (): void {
    // The way ReportIssuePlugin borrows this view — items only, no hookName. A missing hook is
    // simply "not the footer": the sidebar/topbar item component renders the label and URL.
    $rendered = view(NavigationItemsPlugin::VIEW, [
        'items' => [NavigationItem::make()->label('Docs')->url('https://example.test')],
    ])->render();

    expect($rendered)->toContain('Docs')->toContain('https://example.test');
});

it('renders a plain link row at the footer, not the navigation chrome', function (): void {
    $rendered = view(NavigationItemsPlugin::VIEW, [
        'items' => [NavigationItem::make()->label('Docs')->url('https://example.test')],
        'hookName' => PanelsRenderHook::FOOTER,
    ])->render();

    expect($rendered)
        ->toContain('<footer')
        ->toContain('Docs')
        ->toContain('href="https://example.test"')
        ->not->toContain('fi-sidebar-group-items')
        ->not->toContain('fi-topbar-nav-groups');
});

it('lets a host override the default view', function (): void {
    $plugin = NavigationItemsPlugin::make()->view('host::custom-navigation');

    $view = new ReflectionProperty($plugin, 'view');

    expect($view->getValue($plugin))
        ->toBe('host::custom-navigation')
        ->and(NavigationItemsPlugin::VIEW)
        ->toBe('extra-navigation-items::navigation-items');
});
