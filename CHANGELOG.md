# Changelog

## 0.1.1

- fix: reach user-menu-hook items from the mobile drawer, not just the topbar

## 0.1.0 Initial release
- NavitagionItemsPlugin()
- NavigationItemsRegistry (singleton) accumulates items per (hook, group),
- ->id() groups items under a menu of your own
- the view recognises only the one standard location it truly belongs to. Anywhere 
  else it is a plain <ul> of links with an extra-navigation-<group> class
- make USER_MENU_BEFORE and USER_MENU_AFTER available even when  no user connected
- replace user menu with login button/menu if no user connected
