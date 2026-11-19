# Changelog

## 0.1.0 - Unreleased

### Added

- Menu definitions in project config (`pNav.menus.{uid}`): handle, name, site mode (shared or independent), maximum depth and allowed node kinds, edited by admins in the control panel where admin changes are allowed.
- Menu trees stored per menu and site (or once for a shared menu) in the `pnav_trees` table. Deleting a menu deletes its trees.
- Node kinds: element links, custom URLs, email addresses, phone numbers, headings and child entries. Links use the value format of Craft's Link field, with its URL suffix, target, title, class, rel and ARIA label, plus free key/value attributes and a title override.
- A resolver that takes element titles and URLs from the live element in the current site, leaves out disabled, expired and deleted elements with everything below them, and expands child-entry nodes within the menu's depth.
- Active states per request: current by element or path, active by structure ancestry, URL path, a configurable relation field or an active child, with `Plugin::EVENT_MODIFY_ACTIVE`.
- `craft.pNav.tree()`, `craft.pNav.activeNode()` and `craft.pNav.render()`, with nodes that answer to Verbb Navigation's property names.
- Resolved trees cached per menu and site through craft-kit, tagged with the elements they loaded and `p::nav:{handle}`, which menu and tree saves invalidate.
- `p-nav/trees/export` and `p-nav/trees/import` for moving trees between environments.
