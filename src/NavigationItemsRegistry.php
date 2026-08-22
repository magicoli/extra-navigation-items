<?php

declare(strict_types=1);

namespace Magicoli\ExtraNavigationItems;

use Filament\Navigation\NavigationItem;
use Filament\Support\Facades\FilamentView;

/**
 * The shared home of every menu {@see NavigationItemsPlugin} builds.
 *
 * One menu lives at each (render hook, group) pair — the group being the hook itself by default,
 * so repeated registrations at the same hook add to the SAME menu rather than each standing up a
 * separate one. A caller who genuinely wants a second, independent menu at a shared hook gives it
 * its own group id; that is the exception, not the default.
 *
 * Bound as a singleton (see the service provider) so every plugin instance across a request pushes
 * into the same store. The hook's render is wired exactly once, the first time anything registers
 * there, and reads the accumulated items at render time — so an item declared late still shows,
 * and each item's visibility closure is evaluated against the current request, not at boot.
 */
class NavigationItemsRegistry
{
    /**
     * hook => group => menu.
     *
     * @var array<string, array<string, array{items: array<int, NavigationItem>, view: string}>>
     */
    protected array $menus = [];

    /** @var array<string, true> Hooks whose render callback is already registered. */
    protected array $rendered = [];

    /**
     * Add items to the menu at $hook, under $group (the hook itself by default). The first call
     * for a hook wires its render; every call merges its items into the group's list.
     *
     * @param  array<int, NavigationItem>  $items
     */
    public function push(string $hook, string $group, array $items, string $view): void
    {
        $this->menus[$hook][$group]['items'] = array_merge($this->menus[$hook][$group]['items'] ?? [], $items);
        $this->menus[$hook][$group]['view'] = $view;

        if (!isset($this->rendered[$hook])) {
            $this->rendered[$hook] = true;

            FilamentView::registerRenderHook($hook, fn(): string => $this->render($hook));
        }
    }

    /**
     * Every menu at $hook, one after another. Each group is rendered through its own view; items
     * are filtered by isVisible() here, per render, mirroring what Filament's own NavigationManager
     * does before a NavigationGroup/item component ever sees an item.
     */
    public function render(string $hook): string
    {
        $html = '';

        foreach ($this->menus[$hook] ?? [] as $group => $menu) {
            $items = collect($menu['items'])
                ->filter(fn(NavigationItem $item): bool => $item->isVisible())
                ->values()
                ->all();

            if ($items !== []) {
                $html .= view($menu['view'], [
                    'items' => $items,
                    'hookName' => $hook,
                    'group' => $group,
                ])->render();
            }
        }

        return $html;
    }

    /**
     * Same items as {@see render()}, but forced into the sidebar-item markup regardless of the
     * panel's actual UserMenuPosition.
     *
     * USER_MENU_BEFORE/AFTER render exactly once, wherever the panel's single user-menu component
     * lives — the topbar when UserMenuPosition is Topbar (Filament's default with topNavigation()).
     * There, Filament's own CSS hides `.fi-topbar-nav-groups` below its `lg` breakpoint, since the
     * topbar's duplicate of the panel's real navigation exists only for desktop — its mobile
     * fallback is the sidebar drawer the hamburger opens, which the SAME navigation always renders
     * into regardless of position. This package's items have no such standing duplicate: at
     * Topbar position, the sidebar's own user-menu (and the hook inside it) never renders at all,
     * so on mobile the items are hidden in the topbar and absent from the drawer — reachable
     * nowhere. The published sidebar override calls this to add that missing duplicate, wrapped in
     * a mobile-only class so it does not double up with the topbar copy on desktop.
     */
    public function renderForSidebarFallback(string $hook): string
    {
        $html = '';

        foreach ($this->menus[$hook] ?? [] as $group => $menu) {
            $items = collect($menu['items'])
                ->filter(fn(NavigationItem $item): bool => $item->isVisible())
                ->values()
                ->all();

            if ($items !== []) {
                $html .= view($menu['view'], [
                    'items' => $items,
                    'hookName' => $hook,
                    'group' => $group,
                    'forceSidebar' => true,
                ])->render();
            }
        }

        return $html;
    }
}
