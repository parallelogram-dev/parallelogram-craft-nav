# Parallelogram Nav

Navigation menus for Craft CMS 5. Menus are defined in project config, so they deploy with the code. Their trees are edited per site, active states are worked out per page, and resolved trees are cached with tags so a full-page cache purges the pages that show a menu when anything in it changes.

> **Status:** 0.1.0 in development. This release has menu definitions, tree storage, the resolver, active states, the Twig API, caching and tree export and import. The drag-tree editor, per-site overrides for shared menus, version history and the Verbb Navigation importer come in later phases. Until the editor lands, trees are loaded with `p-nav/trees/import`.

## Requirements

- PHP 8.3 or later
- Craft CMS 5.6 or later

## Menus

Admins create menus under **Navigation** in the control panel (where admin changes are allowed). Each menu has:

- **Name** and **handle**, the handle being what templates use.
- **Sites**: *shared* (one tree, with links resolved in each site) or *independent* (a separate tree per site).
- **Levels**: how deep the tree may go, or any depth.
- **Kinds of node** editors may add.

Menus are stored under `pNav.menus` in project config. Deleting a menu deletes its trees.

## Nodes

| Kind | What it is |
|---|---|
| Element link | An entry, category, asset or any other element Craft's Link field supports. Its title is the element's live title in the current site unless the node overrides it. |
| Custom URL | An absolute, root-relative, fragment or query URL. |
| Email address | A `mailto:` link. Without a title it shows the address. |
| Phone number | A `tel:` link. Without a title it shows the number. |
| Heading | A title with no link, rendered as a `<span>`. |
| Child entries | A structure entry's live children, in structure order, down to a set number of levels. An optional lightswitch field leaves an entry out, along with everything below it. |

Links are stored in the value format of Craft's own Link field (`{"type": "entry", "value": "{entry:12@1:url}"}`), with the Link field's URL suffix, target, title, class, rel and ARIA label. Any node can also carry free key/value attributes.

Disabled, expired and deleted elements are left out on the front end, along with any nodes below them.

## Templates

```twig
{# Loop over a menu's nodes #}
<ul>
  {% for node in craft.pNav.tree('mainMenu') %}
    <li class="{{ node.active ? 'is-active' }}">
      {% if node.isPassive() %}
        <span>{{ node.title }}</span>
      {% else %}
        <a href="{{ node.url }}" {{ node.newWindow ? 'target="_blank"' }}>{{ node.title }}</a>
      {% endif %}
    </li>
  {% endfor %}
</ul>

{# Or render nested BEM lists #}
{{ craft.pNav.render('mainMenu', { block: 'menu', depth: 2 }) }}

{# The node for the page being viewed #}
{% set here = craft.pNav.activeNode('mainMenu') %}
```

Nodes answer to the property names Verbb Navigation's nodes use, so most templates move across unchanged: `url`, `title`, `active`, `classes`, `customAttributes`, `hasActiveChild`, `children`, `newWindow`, `element` and `isPassive()`. They also have `id`, `kind`, `level`, `current` and `linkAttributes`.

`craft.pNav.activeNode()` returns the deepest *current* node, or failing that the deepest *active* one. Given a handle it searches that menu; without one it searches every menu in name order.

`render()` outputs:

```html
<ul class="nav">
  <li class="nav__item nav__item--active nav__item--has-children">
    <a class="nav__link nav__link--active" href="/projects">Projects</a>
    <ul class="nav__list nav__list--level-2">
      <li class="nav__item nav__item--current nav__item--active">
        <a class="nav__link nav__link--current nav__link--active" href="/projects/house" aria-current="page">House</a>
      </li>
    </ul>
  </li>
</ul>
```

`block` sets the BEM block (`nav` by default) and `depth` the number of levels.

## Active states

A node is **current** when it links to the page being viewed: its element is the page's element, or its URL's path is the page's path.

A node is **active** when it's current, or:

- the page is a structure descendant of the node's element,
- the page's URL sits below the node's URL path (`/projects/house` below `/projects`; nothing sits below the home page this way),
- the page's element relates to the node's element through the **active relation field** setting (products active under their category nodes, say), or
- one of the node's children is active.

Modules can change any node's active state:

```php
use parallelogram\nav\events\ModifyActiveEvent;
use parallelogram\nav\Plugin;
use yii\base\Event;

Event::on(Plugin::class, Plugin::EVENT_MODIFY_ACTIVE, function (ModifyActiveEvent $event) {
    if ($event->node?->id === 'shop' && str_starts_with($event->page?->path ?? '', '/cart')) {
        $event->active = true;
    }
});
```

Active states are worked out for each request and never cached.

## Caching

Each menu's resolved tree is cached per site in Craft's data cache through Parallelogram Craft Kit. It carries the tags of every element it loaded, the tags of its child-entry queries, and the menu's own `p::nav:{handle}` tag. When a page shows the menu, those tags are added to the page as well. So:

- saving a linked element, or adding, moving or saving a child entry, purges the cached tree and the pages showing it;
- saving a menu's tree, or changing its definition (including through a project config deploy), invalidates `p::nav:{handle}`, which Parallelogram Cache uses to purge the pages showing it.

## Moving trees between environments

```bash
php craft p-nav/trees/export trees.json
php craft p-nav/trees/export --menu=mainMenu
php craft p-nav/trees/import trees.json
```

Exports are keyed by menu handle, then by site handle, with `*` for a shared menu's single tree. Imports match menus and sites by handle and report anything they skip: menus or sites that aren't there, a site mode that doesn't match, or a tree that doesn't fit its menu.

## Settings

| Setting | |
|---|---|
| Active relation field | A relation field's handle. A page whose element relates to a node's element through it makes that node active. Leave blank to turn this off. |

## Development

```bash
composer install
composer check
```

The Craft integration suite runs from the sandbox project against its own install, under the `pnv_` table prefix:

```bash
cd ../parallelogram-craft-sandbox
bash vendor/parallelogram/craft-nav/test/Craft/install-test-db.sh
vendor/bin/phpunit -c vendor/parallelogram/craft-nav/phpunit.craft.xml
```

## Licence

Proprietary: see [LICENSE.md](LICENSE.md).
