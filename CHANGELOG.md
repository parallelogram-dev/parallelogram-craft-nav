# Changelog

## 1.0.0-rc2 - 2026-12-10

Use this rather than 1.0.0-rc1. Packagist stores a tag's commit when it first sees the tag and does not re-read it, so moving 1.0.0-rc1 never reached it: it still serves that version at `a0719a62`, the commit before the 0.1.1 fix, and an install of 1.0.0-rc1 from Packagist gets `DateTimeImmutable $date` and the internal error with it. A new tag is read fresh, which is the whole reason this one exists.

No source changed between the re-tagged 1.0.0-rc1 and this release; `src/` is byte for byte identical. Relative to the 1.0.0-rc1 that Packagist actually publishes, though, this carries the 0.1.1 fix.

### Changed
- mago moves from 1.60.2 to 1.62.0, matching the rest of the plugins.

## 1.0.0-rc1 - 2026-12-10

Re-tagged. The tag previously pointed at `a0719a62`, which predates the 0.1.1 fix below, so the first 1.0.0-rc1 shipped the internal error that 0.1.1 had already fixed — and because 1.0.0-rc1 sorts above 0.1.1, moving to `^1.0` would have reintroduced it. If you installed the earlier 1.0.0-rc1, clear the Composer cache for this package and reinstall; a cached tag will not pick up the new reference on its own. Packagist never picked the move up at all, so 1.0.0-rc2 supersedes this release; prefer it.

### Fixed
- The regression test for 0.1.1 could not have caught the bug it covered. It formatted a version saved moments earlier, and `Formatter::asTimestamp()` answers "Today" without reaching the method that fails. It now runs over four ages, including one past a week, and fails on 0.1.1's parent commit.

### Fixed
- The Craft suite failed on the first run after a fresh install. Plugin install migrations echo their progress, which counts as sent headers in the CLI, so every session opened later in the run threw. The bootstrap now discards that output. It went unnoticed locally because only the first run installs, and it would have made CI red every time, since CI always installs then runs once.

### Added
- CI runs the Craft integration suite, the way `craft-images` already does: it needs a `SANDBOX_TOKEN` secret with read access to `parallelogram-dev/parallelogram-craft-sandbox`, and without it the job warns and skips rather than failing. It checks out the sandbox alone and rewrites its `composer.json` to keep this plugin, `craft-kit` and `craft-images` (which the sandbox's project config expects), pointing the path repository at the checkout under test.

## 0.1.1 - 2026-12-10

### Fixed
- The tree editor and version history failed with an internal error once a menu had a saved version **more than a week old**. `craft\i18n\Formatter::formatDateWithoutIntl()` takes `int|string|DateTime`, so the `DateTimeImmutable` held for a version's saved date raised a `TypeError`; it is now a `DateTime`. Only the oldest of `asTimestamp()`'s four branches calls `asDate()`, which is why a freshly saved menu looked fine for seven days. This affects every Craft 5.7 to 5.12, not 5.12 alone.

## 1.0.0-rc1 (superseded) - 2026-12-03

### Changed
- First release candidate, published publicly on Packagist. No code changes since the previous release. This is the tag that was moved; see the entry above.

## 0.1.0 - 2026-11-23

### Added

- The plugin registers craft-kit's CP UI kit (`CpUi::register()`), and the tree editor takes the ParallelogramJS drag engine from it instead of shipping its own copy.
- Menu definitions in project config (`pNav.menus.{uid}`): handle, name, site mode (shared or independent), maximum depth and allowed node kinds, edited by admins in the control panel where admin changes are allowed.
- Menu trees stored per menu and site (or once for a shared menu) in the `pnav_trees` table. Deleting a menu deletes its trees.
- Node kinds: element links, custom URLs, email addresses, phone numbers, headings and child entries. Links use the value format of Craft's Link field, with its URL suffix, target, title, class, rel and ARIA label, plus free key/value attributes and a title override.
- A resolver that takes element titles and URLs from the live element in the current site, leaves out disabled, expired and deleted elements with everything below them, and expands child-entry nodes within the menu's depth.
- Active states per request: current by element or path, active by structure ancestry, URL path, a configurable relation field or an active child, with `Plugin::EVENT_MODIFY_ACTIVE`.
- `craft.pNav.tree()`, `craft.pNav.activeNode()` and `craft.pNav.render()`, with nodes that answer to Verbb Navigation's property names.
- Resolved trees cached per menu and site through craft-kit, tagged with the elements they loaded and `p::nav:{handle}`, which menu and tree saves invalidate.
- `p-nav/trees/export` and `p-nav/trees/import` for moving trees between environments.
- A control panel tree editor: drag to reorder and nest items (using the ParallelogramJS drag engine from craft-kit's CP UI kit), buttons to move items from the keyboard, a form per kind of item with Craft's element chooser, live element titles as placeholders, and an unsaved-changes warning. Saving checks the whole tree against the menu and shows problems beside the items they're about.
- In shared menus, an eye button after each item's grip shows or hides it on the site being edited, including on single-site installs, where hidden items were previously unmarked and couldn't be shown again. Hidden items stay in the editor, faded and marked **Hidden**.
- Dragging nests items: moving right makes an item a child of the one above, moving left takes it out a level, within the menu's levels and without stranding items below. The drop position is a thin accent line at the target depth instead of a grey gap.
- The editor shows a loading message, with Save off, until the tree is drawn, and an error (Save still off) if the script fails or never runs. Saves that would empty a menu with items are refused unless confirmed (`confirmEmpty`).
- An **Edit “{menu}”** user permission per menu (`p-nav:edit:{menuUid}`). **Parallelogram Nav** opens on the first menu a user may edit, with the others as tabs and each menu's broken links counted in its header; admins reach a menu's settings from the cog, and breadcrumbs lead back through Navigation and the menu.
- Shared menus can give a node its own title on a site, or hide it there with everything below it. The overrides are stored with the shared tree under each site's UID, applied before the tree is resolved and cached for that site, and edited from a site switcher in the tree editor.
- Version history: the latest 20 saves of each menu per site (or per shared menu) are kept in the `pnav_versions` table, with who saved each and when. A save that changes nothing adds no version. The control panel lists them, previews one read-only, and restores one as a new version; the menu's edit permission covers all three.
- The tree editor flags element links and child-entry parents that won't show on the front end: disabled, expired, not live yet, or missing.
- A redesigned **Menus** list: a table with each menu's item count (`N items (M hidden)`), broken links, when it was last saved and by whom, and whether it's shared, plus **New menu** and **Settings** for admins.
- A redesigned tree editor, on craft-kit's CP UI kit: the count and last save under the heading; 48px thumbnails from Craft's own element thumbnails (or Craft's image icon); status dots, badges after the title and a muted line saying what each item links to; a **…** menu per item (edit, open in the control panel, copy link, move, indent, outdent, duplicate, delete) instead of row buttons; keyboard shortcuts (⌥ with the arrows, Enter, H, ⌘S); a grouped **Add item** menu where entries can be picked several at a time; an empty state; and an admin-only Advanced switch.
- An item modal (craft-kit's PModal) with a footer that stays visible: the link with **Change link**, **Title in the menu**, **Open in**, **Jump to a section**, **Show in the menu**, and **More link options** (tooltip, screen reader label, relationship chips with explanations, download, ID), with the query string, class, language and custom attributes in Advanced mode.
- Links keep Craft's Link field `id` and `download` attributes again, plus `hreflang`, and render them. A `download` of `1` downloads a file under its own name; any other value is the name to save it as.
- Custom attributes named `href`, `class` or `aria-current`, or with names that aren't valid attribute names, are refused when a tree is saved.
- With more than one menu, the tree editor shows the menus as Craft's own card tabs in the content pane's header (craft-kit's `pk.tabs()`), the same tabs Feed Me uses, linking to each menu's editor.
- Each item's second line is a small outline label on a muted blue saying what it is (the entry type, category group or volume, or Web address, Email, Phone, Heading or Child entries), then its address.
- Versions saved with no one signed in (imports and other command-line saves) read **Imported**; a version by a user who's been deleted reads **A deleted user**.

### Fixed

- Hidden items fade their image, title and address while their **Hidden** badge stays at full strength.
- Empty child lists no longer show as small marks under every item; they only take up room while an item is being dragged.
- The item count and last save show once, under the heading, with only the count in the editor's toolbar.
