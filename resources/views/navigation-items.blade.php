{{--
    Items placed at the user menu (the plugin's default) sit INSIDE it — in the topbar or the
    sidebar, whichever the panel puts the user menu in — so there, and only there, they render
    through Filament's own item component for that position and inherit its exact look. That is the
    one standard location this recognises.

    At every other hook this is a menu of its own, with no business borrowing the main navigation's
    markup or classes: it renders a plain <ul> of links, the same wherever it lands, told apart only
    by an extra-navigation-<group> class (the group being the hook, or an explicit id()) for a host
    that wants to style one placement. It never depends on where the main navigation sits.

    $hookName / $group may be absent when a host borrows this view directly (view(
    NavigationItemsPlugin::VIEW, ['items' => ...])); it then renders the plain list with no class.
--}}
@php
    use Filament\Enums\UserMenuPosition;
    use Filament\View\PanelsRenderHook;
    use Illuminate\Support\Str;

    $atUserMenu = in_array(
        $hookName ?? null,
        [PanelsRenderHook::USER_MENU_BEFORE, PanelsRenderHook::USER_MENU_AFTER],
        true,
    );
    // forceSidebar: the sidebar override's mobile fallback (see NavigationItemsRegistry::
    // renderForSidebarFallback()) renders these items with sidebar-item markup even when the
    // panel's real UserMenuPosition is Topbar — that markup is what the mobile drawer needs,
    // regardless of where the on-screen user-menu trigger itself lives.
    $inSidebar = $atUserMenu && ($forceSidebar ?? (filament()->getUserMenuPosition() === UserMenuPosition::Sidebar));
    $groupClass = filled($group ?? null) ? 'extra-navigation-' . Str::slug($group) : null;
@endphp

@if ($atUserMenu && $inSidebar)
    {{-- fi-sidebar-group-items (gap-y-1), not fi-sidebar-nav-groups: that one carries gap-y-7,
    meant to separate whole groups in the main scrollable nav, and produces a visibly oversized gap
    in a compact strip like this. This is the class real ungrouped items sit in already — see
    Filament's own sidebar/group.blade.php, its inner <ul>. --}}
    <ul @class(['fi-sidebar-group-items', $groupClass])>
        @foreach ($items as $item)
            <x-filament-panels::sidebar.item
                :active="$item->isActive()"
                :icon="$item->getIcon()"
                :should-open-url-in-new-tab="$item->shouldOpenUrlInNewTab()"
                :url="$item->getUrl()"
            >
                {{ $item->getLabel() }}
            </x-filament-panels::sidebar.item>
        @endforeach
    </ul>
@elseif ($atUserMenu)
    <ul @class(['fi-topbar-nav-groups', $groupClass])>
        @foreach ($items as $item)
            <x-filament-panels::topbar.item
                :active="$item->isActive()"
                :icon="$item->getIcon()"
                :should-open-url-in-new-tab="$item->shouldOpenUrlInNewTab()"
                :url="$item->getUrl()"
            >
                {{ $item->getLabel() }}
            </x-filament-panels::topbar.item>
        @endforeach
    </ul>
@else
    <ul @class(['extra-navigation', $groupClass])>
        @foreach ($items as $item)
            <li>
                @if ($item->getUrl())
                    <a
                        href="{{ $item->getUrl() }}"
                        @if ($item->shouldOpenUrlInNewTab()) target="_blank" rel="noopener" @endif
                    >
                        @if ($item->getIcon())
                            <x-filament::icon :icon="$item->getIcon()" />
                        @endif
                        {{ $item->getLabel() }}
                    </a>
                @else
                    <span>
                        @if ($item->getIcon())
                            <x-filament::icon :icon="$item->getIcon()" />
                        @endif
                        {{ $item->getLabel() }}
                    </span>
                @endif
            </li>
        @endforeach
    </ul>
@endif
