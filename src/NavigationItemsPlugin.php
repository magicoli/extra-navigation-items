<?php

declare(strict_types=1);

namespace Magicoli\ExtraNavigationItems;

use Filament\Contracts\Plugin;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\View\PanelsRenderHook;

/**
 * A list of NavigationItem — the same arguments $panel->navigationItems() takes — rendered at a
 * render hook instead of inside the panel's own navigation, so it can reach every page of every
 * panel rather than just one panel's own destinations. Typical uses:
 *
 * - Cross-panel shortcuts, left at the default hook: right before the user menu, wherever it
 *   lives — top right when the panel has a topbar, above it in the sidebar otherwise.
 * - A credit line / external link at the bottom of a panel, via ->renderHook(PanelsRenderHook::
 *   FOOTER).
 * - A single entry point borrowed by another plugin (a "report an issue" button, say) through
 *   this class's VIEW rather than bespoke markup that would look out of place next to real
 *   navigation.
 *
 * Each call ADDS to the one menu at its hook rather than standing up a separate one: two callers
 * at the same hook — a panel's own shortcuts and a module's extra entry, say — build a single menu
 * in registration order, with no second strip and its stray spacing. The merging happens in
 * {@see NavigationItemsRegistry}. A caller that genuinely wants an independent second menu at a
 * shared hook gives it its own id() — the exception, not the default.
 *
 * Deliberately not called "secondary navigation": Filament already documents that term for
 * navigation *inside* a page, which this is not.
 *
 * VIEW renders through Filament's own <x-filament-panels::sidebar.item> or ::topbar.item> —
 * whichever the current UserMenuPosition matches, the same components the main nav uses — rather
 * than bespoke markup: that is what gets these items sidebar-collapse tooltips, active-state
 * highlighting and the exact visual language of the host panel's own navigation for free, with no
 * CSS of this package's own to keep in sync with a host's theme. At FOOTER it renders a plain nav
 * row instead — the footer hook has no navigation chrome to borrow. A host wanting a completely
 * different rendering can supply its own view via view().
 *
 * No URL-required filtering, unlike NavigationManager's own pipeline for a panel's own
 * navigationItems() (`filled($item->getChildItems()) || filled($item->getUrl())`, see
 * FilamentManager::getNavigation()): that rule exists so the panel's own clickable navigation
 * never links nowhere — it is not a property every NavigationItem must have, and a host may
 * legitimately want a label-only entry (a footer app-name/version line) through this plugin.
 */
class NavigationItemsPlugin implements Plugin
{
    /** The view VIEW renders by default — sidebar/topbar item chrome, or a footer nav row. */
    public const VIEW = 'extra-navigation-items::navigation-items';

    /** @var array<int, NavigationItem> */
    protected array $items = [];

    protected string $renderHookName = PanelsRenderHook::USER_MENU_BEFORE;

    protected ?string $groupId = null;

    protected string $view = self::VIEW;

    public static function make(): static
    {
        return app(static::class);
    }

    /** @param  array<int, NavigationItem>  $items */
    public function items(array $items): static
    {
        $this->items = $items;

        return $this;
    }

    /** Override the default placement (e.g. PanelsRenderHook::FOOTER). */
    public function renderHook(string $hookName): static
    {
        $this->renderHookName = $hookName;

        return $this;
    }

    /**
     * Group these items under a menu id of your own instead of the default (the hook), to keep a
     * separate, independent menu at a hook another registration already uses.
     */
    public function id(string $id): static
    {
        $this->groupId = $id;

        return $this;
    }

    /** Override the default sidebar/topbar/footer rendering with a host's own view. */
    public function view(string $view): static
    {
        $this->view = $view;

        return $this;
    }

    /**
     * Unique per instance, deliberately: Filament stores plugins by getId() (Panel::plugin,
     * `$this->plugins[$plugin->getId()] = $plugin`), so a shared id would let a second registration
     * silently replace the first and drop its items. Every instance must survive that dedup to
     * reach the registry — where the actual merging happens, by hook or by id().
     */
    public function getId(): string
    {
        return 'navigation-items-plugin:' . spl_object_id($this);
    }

    public function register(Panel $panel): void
    {
        //
    }

    public function boot(Panel $panel): void
    {
        app(NavigationItemsRegistry::class)->push(
            $this->renderHookName,
            $this->groupId ?? $this->renderHookName,
            $this->items,
            $this->view,
        );
    }
}
