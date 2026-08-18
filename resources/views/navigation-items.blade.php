{{--
    No styling of our own outside the footer branch, which has nothing in Filament to delegate to:
    everywhere else this renders each item through Filament's own navigation item component, the
    same one the host panel's main nav uses — sidebar where the user menu itself lives in the
    sidebar, topbar otherwise. See NavigationItemsPlugin.

    $hookName may be absent: a host borrowing this view directly (view(NavigationItemsPlugin::VIEW,
    ['items' => ...])) need not pass it, and a missing hook simply means "not the footer".
--}}
@php
    $inFooter = ($hookName ?? null) === \Filament\View\PanelsRenderHook::FOOTER;
    $inSidebar = filament()->getUserMenuPosition() === \Filament\Enums\UserMenuPosition::Sidebar;
@endphp

@if ($inFooter)
    <footer class="bottom-bar">
        @foreach ($items as $item)
            <nav class="flex items-center gap-2">
                @if ($item->getIcon())
                    <x-dynamic-component :component="$item->getIcon()" class="h-4 w-4" />
                @endif
                @if ($item->getUrl())
                    <a
                        href="{{ $item->getUrl() }}"
                        @if ($item->shouldOpenUrlInNewTab()) target="_blank" @endif
                        class="hover:text-primary-600 dark:hover:text-primary-400"
                    >
                        {{ $item->getLabel() }}
                    </a>
                @else
                    {{ $item->getLabel() }}
                @endif
            </nav>
        @endforeach
    </footer>
@elseif ($inSidebar)
    {{-- fi-sidebar-group-items (gap-y-1), not fi-sidebar-nav-groups: that one carries gap-y-7,
    meant to separate whole groups in the main scrollable nav, and produces a visibly oversized
    gap between items in this compact strip. This is the class real ungrouped items sit in
    already — see Filament's own sidebar/group.blade.php, its inner <ul>. --}}
    <ul class="fi-sidebar-group-items">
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
@else
    <ul class="fi-topbar-nav-groups">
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
@endif
