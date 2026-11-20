/**
 * Parallelogram Nav: the control panel tree editor.
 *
 * The tree is a nested list of `.p-nav-node` items, each keeping its stored node (without children)
 * in `data-node`. Each row shows a drag handle, a visibility eye (shared menus), a 48px thumbnail
 * (the linked element's, or Craft's image icon), the title with any status badges, a muted line
 * saying what it links to, and a "…" menu. Clicking a row, or pressing Enter on it, opens the item
 * modal (craft-kit's PModal); ⌥ with the arrow keys moves, indents and outdents it, and H hides or
 * shows it.
 *
 * The ParallelogramJS drag engine (from craft-kit's UI kit) moves items within and between the lists,
 * refusing a drop inside the item itself or deeper than the menu allows; the pointer's horizontal
 * position picks the level, within the limits in `nesting.js`.
 *
 * Saving posts the whole tree; the server checks it against the menu and answers with problems keyed
 * by node ID. The page starts with a loading message and Save switched off. Only once the tree is
 * drawn does the editor become ready; if building it fails, or this script never runs, the page says
 * so and Save stays off, so an empty editor can never be saved over a menu.
 */
import { countLabel, initAll } from '@parallelogram/ui-kit/kit.js';
import { Sortable } from '@parallelogram-js/core/draggable.js';
import { levelAt, levelRange, targetLevel } from './nesting.js';
import { countNodes, duplicate, elementKey, metaLine, nodeKey, rowMeta, shortcut } from './rows.js';
import {
  attributeProblem,
  attributesFromRows,
  downloadFields,
  linkAttributes,
  relValues,
  rowsFromAttributes,
  splitSuffix,
} from './link-fields.js';

const LIST = '[data-p-nav-list]';
const NODE = '.p-nav-node';
const ROW = ':scope > .p-nav-node__row';
const LINK_KINDS = ['element', 'url', 'email', 'phone'];
const BAD_STATUS = { missing: 'danger', disabled: 'warning', expired: 'warning', pending: 'warning' };

const root = document.querySelector('[data-p-nav-editor]');

if (root) {
  try {
    start(root);
  } catch (error) {
    fail(root, error);
  }
}

function fail(editor, error) {
  editor.dataset.state = 'failed';
  editor.querySelector('[data-p-nav-loading]')?.setAttribute('hidden', '');
  editor.querySelector('[data-p-nav-failed]')?.removeAttribute('hidden');
  console.error(error);
}

function t(message, params) {
  return window.Craft ? Craft.t('p-nav', message, params) : message.replace(/\{(\w+)\}/g, (_, key) => params?.[key] ?? '');
}

function announce(message) {
  window.Craft?.cp?.announce?.(message);
}

function newId() {
  return window.crypto?.randomUUID?.() ?? `n${Date.now().toString(36)}${Math.random().toString(36).slice(2, 8)}`;
}

function icon(name) {
  const span = document.createElement('span');
  span.className = 'pk-icon';
  span.setAttribute('aria-hidden', 'true');
  const source = ['p-nav-icons', 'pk-icons']
    .map(id => document.getElementById(id)?.content?.querySelector(`[data-icon="${name}"]`))
    .find(Boolean);
  if (source) span.append(...[...source.childNodes].map(node => node.cloneNode(true)));
  return span;
}

function make(tag, className = '', text = '') {
  const element = document.createElement(tag);
  if (className) element.className = className;
  if (text) element.textContent = text;
  return element;
}

function childList(item) {
  return item.querySelector(`:scope > ${LIST}`);
}

function items(list) {
  return list ? [...list.children].filter(child => child.matches(NODE)) : [];
}

function typing(target) {
  return Boolean(target?.closest?.('input, textarea, select, [contenteditable], p-select'));
}

function start(editor) {
  const payload = JSON.parse(editor.dataset.payload);
  const maxDepth = payload.menu.maxDepth;
  const titles = { ...payload.titles };
  const statuses = { ...payload.statuses };
  const cards = { ...(payload.cards ?? {}) };
  const site = payload.site;
  const kindLabels = Object.fromEntries(payload.kinds.map(kind => [kind.value, kind.label]));
  const tree = editor.querySelector(LIST);
  const empty = editor.querySelector('[data-p-nav-empty]');
  const messages = editor.querySelector('[data-p-nav-messages]');
  const addButton = editor.querySelector('[data-p-nav-add]');
  const addMenu = editor.querySelector('[data-p-nav-add-menu]');
  const rowMenu = document.querySelector('[data-p-nav-row-menu]');
  const modal = document.getElementById('p-nav-item');
  const form = modal.querySelector('[data-p-nav-form]');
  const draft = { item: null, isNew: false, applied: false, element: null, auto: null, rows: [], aside: false };
  const indent = Number.parseFloat(getComputedStyle(editor).getPropertyValue('--p-nav-indent')) || 34;
  let dirty = false;
  let drag = null;
  let menuFor = null;

  document.body.append(addMenu, rowMenu);

  const sorter = new Sortable([], {
    draggable: NODE,
    handle: '.p-nav-node__grip',
    attribute: 'data-sortable',
    mirror: { appendTo: document.body },
  });

  function level(list) {
    let depth = 0;
    for (let element = list; element && element !== editor; element = element.parentElement) {
      if (element.matches(LIST)) depth += 1;
    }
    return depth;
  }

  function levelOf(item) {
    return level(item.parentElement);
  }

  function height(item) {
    return 1 + Math.max(0, ...items(childList(item)).map(height));
  }

  function fits(item, list) {
    if (!list || item.contains(list)) return false;
    return maxDepth === null || level(list) + height(item) - 1 <= maxDepth;
  }

  function nodeOf(item) {
    return JSON.parse(item.dataset.node);
  }

  function override(node) {
    return site.visibility ? node.sites?.[site.uid] ?? null : null;
  }

  function hiddenHere(node) {
    return Boolean(override(node)?.hidden);
  }

  function liveTitle(node) {
    const key = nodeKey(node);
    if (node.kind === 'autoChildren') {
      return t('Children of {title}', { title: titles[key] ?? `#${node.auto?.entryId ?? '?'}` });
    }
    return key ? titles[key] ?? '' : '';
  }

  function label(node) {
    const title = override(node)?.title?.trim() || node.title?.trim();
    if (title) return title;

    const value = node.link?.value ?? '';
    switch (node.kind) {
      case 'element':
        return liveTitle(node) || t('(unavailable)');
      case 'autoChildren':
        return liveTitle(node);
      case 'email':
        return value.replace(/^mailto:/, '');
      case 'phone':
        return value.replace(/^tel:/, '');
      default:
        return value || t('(untitled)');
    }
  }

  function badges(node) {
    const list = [];
    const status = statuses[nodeKey(node)];
    if (hiddenHere(node)) list.push([site.overrides ? t('Hidden on {site}', { site: site.name }) : t('Hidden'), '']);
    if (status) list.push([t(payload.statusLabels[status] ?? status), BAD_STATUS[status] ?? 'warning']);
    return list;
  }

  function counts() {
    const { total, hidden } = countNodes(serialize(tree), site.visibility ? site.uid : '');
    const text = countLabel(total, hidden, { one: t('item'), many: t('items'), hidden: t('hidden') });
    editor.querySelector('[data-p-nav-count]').textContent = text;
  }

  function show(item) {
    const node = nodeOf(item);
    const key = nodeKey(node);
    const card = key ? cards[key] : null;
    const row = item.querySelector(ROW);
    const name = label(node);
    const wasTitle = node.kind === 'element' && liveTitle(node) && name !== liveTitle(node) ? liveTitle(node) : '';
    const status = statuses[key];

    const thumb = row.querySelector('.p-nav-node__thumb');
    thumb.replaceChildren();
    thumb.classList.toggle('is-placeholder', !card?.thumb);
    if (card?.thumb) {
      const image = make('img');
      image.src = card.thumb;
      image.alt = '';
      image.loading = 'lazy';
      thumb.append(image);
    } else {
      thumb.append(icon('image'));
    }

    const dot = row.querySelector('.p-nav-node__status');
    dot.hidden = !key;
    dot.className = `p-nav-node__status status ${status ?? 'live'}`;
    dot.title = status ? t(payload.statusLabels[status] ?? status) : t('Live');

    row.querySelector('.p-nav-node__name').textContent = name;
    row.querySelector('.p-nav-node__was').textContent = wasTitle ? t('was “{title}”', { title: wasTitle }) : '';
    row.querySelector('.p-nav-node__badges').replaceChildren(...badges(node).map(([text, kind]) => {
      const badge = make('span', `pk-badge${kind ? ` pk-badge--${kind}` : ''}`, text);
      return badge;
    }));
    const meta = rowMeta(node, card, t);
    row.querySelector('.p-nav-node__meta').replaceChildren(
      make('span', 'p-nav-node__pill', meta.label),
      ...(meta.detail ? [make('span', 'p-nav-node__detail', meta.detail)] : []),
    );
    row.querySelector('.p-nav-node__kind').textContent = kindLabels[node.kind] ?? node.kind;
    row.querySelector('.p-nav-node__more').setAttribute('aria-label', t('Actions for {item}', { item: name }));
    row.querySelector('.p-nav-node__main').setAttribute('aria-label', t('Edit {item}', { item: name }));
    item.classList.toggle('is-hidden-here', hiddenHere(node));

    const eye = row.querySelector('.p-nav-node__eye');
    if (eye) {
      const hidden = hiddenHere(node);
      eye.setAttribute('aria-pressed', String(!hidden));
      eye.replaceChildren(icon(hidden ? 'eye-slash' : 'eye'));
      eye.title = hidden ? t('Hidden: click to show') : t('Shown: click to hide');
      eye.setAttribute('aria-label', `${site.overrides ? t('Show on {site}', { site: site.name }) : t('Show in menu')}: ${name}`);
    }
  }

  function setHidden(item, hidden) {
    const node = nodeOf(item);
    const sites = { ...(node.sites ?? {}) };
    const title = sites[site.uid]?.title ?? '';

    if (title || hidden) sites[site.uid] = { title, hidden };
    else delete sites[site.uid];

    if (Object.keys(sites).length) node.sites = sites;
    else delete node.sites;

    item.dataset.node = JSON.stringify(node);
    show(item);
    changed();
    announce(hidden ? t('{item} hidden.', { item: label(node) }) : t('{item} shown.', { item: label(node) }));
  }

  function build(node) {
    const { children = [], ...data } = node;
    const item = make('li', 'p-nav-node');
    const row = make('div', 'p-nav-node__row');
    const grip = make('span', 'p-nav-node__grip');
    const main = make('div', 'p-nav-node__main');
    const thumb = make('span', 'p-nav-node__thumb');
    const text = make('span', 'p-nav-node__text');
    const title = make('span', 'p-nav-node__title');
    const more = make('button', 'p-nav-node__more');
    const kind = make('span', 'pk-badge p-nav-node__kind');
    const errors = make('ul', 'errors');

    item.dataset.node = JSON.stringify(data);
    item.dataset.nodeId = data.id;
    grip.title = t('Drag to move');
    grip.setAttribute('aria-hidden', 'true');
    grip.append(icon('grip-dots-vertical'));
    main.tabIndex = 0;
    main.setAttribute('role', 'button');
    main.dataset.action = 'edit';
    title.append(make('span', 'p-nav-node__status status'), make('span', 'p-nav-node__name'), make('span', 'p-nav-node__was'), make('span', 'p-nav-node__badges'));
    text.append(title, make('span', 'p-nav-node__meta'));
    main.append(thumb, text);
    kind.dataset.pkAdvanced = '';
    more.type = 'button';
    more.dataset.action = 'menu';
    more.setAttribute('aria-haspopup', 'menu');
    more.append(icon('ellipsis'));
    errors.hidden = true;

    row.append(grip);
    if (site.visibility) {
      const eye = make('button', 'p-nav-node__eye');
      eye.type = 'button';
      eye.dataset.action = 'visibility';
      row.append(eye);
    }
    row.append(main, kind, more);
    item.append(row, errors);

    if (data.kind !== 'autoChildren') {
      const list = make('ol', 'p-nav-tree');
      list.dataset.pNavList = '';
      children.forEach(child => list.append(build(child)));
      item.append(list);
      sorter.addContainer(list);
    }

    show(item);
    return item;
  }

  function serialize(list) {
    return items(list).map(item => ({ ...nodeOf(item), children: serialize(childList(item)) }));
  }

  function refresh() {
    empty.hidden = items(tree).length > 0;
    counts();
  }

  function changed() {
    dirty = true;
    refresh();
  }

  function canMove(item, action) {
    const previous = item.previousElementSibling;
    return {
      up: Boolean(previous),
      down: Boolean(item.nextElementSibling),
      outdent: Boolean(item.parentElement.closest(NODE)),
      indent: Boolean(previous) && fits(item, childList(previous)),
    }[action] ?? false;
  }

  function move(item, action) {
    if (!canMove(item, action)) return;

    const previous = item.previousElementSibling;
    if (action === 'up') previous.before(item);
    else if (action === 'down') item.nextElementSibling.after(item);
    else if (action === 'indent') childList(previous).append(item);
    else item.parentElement.closest(NODE).after(item);

    changed();
    item.querySelector(`${ROW} .p-nav-node__main`)?.focus();
    announce(t('{item}: level {level}, position {position}.', {
      item: label(nodeOf(item)),
      level: levelOf(item),
      position: items(item.parentElement).indexOf(item) + 1,
    }));
  }

  function remove(item) {
    if (window.confirm(t('Delete “{item}” and everything below it?', { item: label(nodeOf(item)) }))) {
      item.remove();
      changed();
      return true;
    }
    return false;
  }

  function linkUrl(node) {
    const key = nodeKey(node);
    if (node.kind === 'element') return key ? cards[key]?.url ?? '' : '';
    return `${node.link?.value ?? ''}${node.link?.urlSuffix ?? ''}`;
  }

  async function copy(node) {
    const url = linkUrl(node);
    if (!url) {
      window.Craft?.cp?.displayError?.(t('This item has no link to copy.'));
      return;
    }
    try {
      await navigator.clipboard.writeText(url);
      window.Craft?.cp?.displayNotice?.(t('Link copied.'));
    } catch {
      window.prompt(t('Copy the link:'), url);
    }
  }

  function closeMenus() {
    rowMenu.hidden = true;
    addMenu.hidden = true;
    addButton.setAttribute('aria-expanded', 'false');
    menuFor = null;
  }

  function place(menu, anchor, alignEnd) {
    const box = anchor.getBoundingClientRect();
    menu.hidden = false;
    const width = menu.offsetWidth;
    const left = alignEnd ? box.right - width : box.left;
    menu.style.left = `${Math.max(8, Math.min(left, window.innerWidth - width - 8)) + window.scrollX}px`;
    menu.style.top = `${box.bottom + 4 + window.scrollY}px`;
  }

  function openRowMenu(item, button) {
    closeMenus();
    menuFor = item;
    const node = nodeOf(item);
    const key = nodeKey(node);
    rowMenu.querySelectorAll('[data-act]').forEach(control => {
      const act = control.dataset.act;
      control.disabled = ['up', 'down', 'indent', 'outdent'].includes(act) ? !canMove(item, act)
        : act === 'open' ? !(key && cards[key]?.editUrl)
        : act === 'copy' ? !linkUrl(node)
        : false;
    });
    place(rowMenu, button, true);
    rowMenu.querySelector('[data-act]:not(:disabled)')?.focus();
  }

  function field(name) {
    return form.querySelector(`[name="${name}"]:not([type="hidden"])`);
  }

  function typeFor(refHandle) {
    return payload.types.find(type => type.refHandle === refHandle);
  }

  function setChip(ref) {
    const key = ref ? `${ref.refHandle}:${ref.id}` : null;
    const card = key ? cards[key] : null;
    const thumb = form.querySelector('[data-p-nav-chip-thumb]');
    const status = statuses[key];
    thumb.replaceChildren();
    thumb.classList.toggle('is-placeholder', !card?.thumb);
    if (card?.thumb) {
      const image = make('img');
      image.src = card.thumb;
      image.alt = '';
      thumb.append(image);
    } else {
      thumb.append(icon('image'));
    }
    form.querySelector('[data-p-nav-chip-title]').textContent = key ? titles[key] ?? `#${ref.id}` : t('Nothing chosen yet');
    form.querySelector('[data-p-nav-chip-status]').className = `status ${key ? status ?? 'live' : ''}`;
    form.querySelector('[data-p-nav-chip-meta]').textContent = key ? metaLine({ kind: 'element' }, card, t) : '';
  }

  function remember(refHandle, element) {
    const key = `${refHandle}:${element.id}`;
    titles[key] = element.label;
    const status = String(element.status ?? 'live');
    if (status === 'live' || status === 'enabled') delete statuses[key];
    else statuses[key] = ['pending', 'expired'].includes(status) ? status : 'disabled';
    cards[key] = { thumb: cards[key]?.thumb ?? null, url: element.url ?? '', group: cards[key]?.group ?? '', type: typeFor(refHandle)?.label ?? '', editUrl: cards[key]?.editUrl ?? '' };
    return key;
  }

  function chooser(refHandle, multiSelect, onSelect, onCancel = () => {}) {
    const type = typeFor(refHandle);
    if (!type || !window.Craft?.createElementSelectorModal) {
      onCancel();
      return;
    }
    let chosen = false;
    Craft.createElementSelectorModal(type.class, {
      multiSelect,
      criteria: { siteId: payload.siteId },
      onSelect: elements => {
        chosen = true;
        onSelect(elements);
      },
      onHide: () => {
        if (!chosen) onCancel();
      },
    });
  }

  function changeLink() {
    const auto = draft.item && nodeOf(draft.item).kind === 'autoChildren';
    const refHandle = auto ? 'entry' : draft.element?.refHandle ?? payload.types[0]?.refHandle ?? 'entry';
    draft.aside = true;
    modal.close();
    const reopen = () => {
      draft.aside = false;
      modal.open();
    };
    chooser(refHandle, false, ([element]) => {
      if (element) {
        remember(refHandle, element);
        const ref = { refHandle, id: Number(element.id) };
        if (auto) draft.auto = ref;
        else draft.element = ref;
        setChip(ref);
        field('title').placeholder = element.label;
      }
      reopen();
    }, reopen);
  }

  function setRel(values) {
    form.querySelectorAll('[data-p-nav-rel] [data-value]').forEach(chip => {
      chip.setAttribute('aria-pressed', String(values.includes(chip.dataset.value)));
    });
  }

  function relChosen() {
    return [...form.querySelectorAll('[data-p-nav-rel] [aria-pressed="true"]')].map(chip => chip.dataset.value);
  }

  function mountAttributes(rows) {
    const holder = form.querySelector('[data-p-nav-attributes]');
    const repeater = make('div', 'pk-repeater');
    const config = make('script');
    repeater.dataset.pkRepeater = '';
    config.type = 'application/json';
    config.dataset.pkConfig = '';
    config.textContent = JSON.stringify({
      name: 'customAttributes',
      mode: 'json',
      addLabel: t('Add attribute'),
      rows,
      fields: [
        { name: 'name', label: t('Name'), required: true, pattern: '(?!(?:[Hh][Rr][Ee][Ff]|[Cc][Ll][Aa][Ss][Ss]|[Aa][Rr][Ii][Aa]-[Cc][Uu][Rr][Rr][Ee][Nn][Tt])$)[A-Za-z_:][-A-Za-z0-9_:.]*', patternMessage: t('Use a valid attribute name other than href, class or aria-current.'), placeholder: 'data-track' },
        { name: 'value', label: t('Value') },
      ],
    });
    repeater.append(config);
    holder.replaceChildren(repeater);
    draft.rows = rows;
    initAll(holder);
  }

  function open(item, isNew) {
    closeMenus();
    const node = nodeOf(item);
    const link = node.link ?? {};
    const key = elementKey(node.link);
    const [refHandle, id] = key ? key.split(':') : [node.refHandle ?? payload.types[0]?.refHandle ?? 'entry', null];
    const suffix = splitSuffix(link.urlSuffix);
    const download = downloadFields(link.download);

    draft.item = item;
    draft.isNew = isNew;
    draft.applied = false;
    draft.element = id ? { refHandle, id: Number(id) } : null;
    draft.auto = node.auto ? { refHandle: 'entry', id: node.auto.entryId } : null;

    form.querySelectorAll('[data-p-nav-kinds]').forEach(section => {
      section.hidden = !section.dataset.pNavKinds.split(' ').includes(node.kind);
    });
    form.querySelector('[data-p-nav-link-label]').textContent = node.kind === 'autoChildren' ? t('Child entries of') : t('Links to');

    field('title').value = node.title ?? '';
    field('title').placeholder = liveTitle(node) || (node.kind === 'heading' ? t('Heading text') : '');
    field('url').value = node.kind === 'url' ? link.value ?? '' : '';
    field('email').value = node.kind === 'email' ? (link.value ?? '').replace(/^mailto:/, '') : '';
    field('phone').value = node.kind === 'phone' ? (link.value ?? '').replace(/^tel:/, '') : '';
    field('depth').value = node.auto?.depth ?? 1;
    field('excludeField').value = node.auto?.excludeField ?? '';
    field('open').value = link.target === '_blank' ? '_blank' : '';
    field('anchor').value = suffix.anchor;
    field('query').value = suffix.query;
    field('linkTitle').value = link.title ?? '';
    field('ariaLabel').value = link.ariaLabel ?? '';
    field('linkId').value = link.id ?? '';
    field('class').value = link.class ?? '';
    field('hreflang').value = link.hreflang ?? '';
    field('download').checked = download.on;
    field('downloadName').value = download.name;
    form.querySelector('[data-p-nav-download]').hidden = !(node.kind === 'element' && refHandle === 'asset');
    setRel(relValues(link.rel));
    form.querySelector('[data-p-nav-rel-help]').textContent = '';

    if (site.overrides) field('siteTitle').value = override(node)?.title ?? '';
    const shown = form.querySelector('[data-p-nav-shown]');
    shown?.setAttribute('aria-checked', String(!hiddenHere(node)));

    setChip(node.kind === 'autoChildren' ? draft.auto : draft.element);
    mountAttributes(rowsFromAttributes(node.attributes));
    form.querySelectorAll('.errors[data-p-nav-form-error]').forEach(error => error.remove());
    modal.querySelector('[slot="title"]').textContent = isNew ? t('New item') : t('Edit item');
    modal.open();
  }

  function formError(message) {
    const error = make('ul', 'errors');
    error.dataset.pNavFormError = '';
    error.append(make('li', '', message));
    form.prepend(error);
  }

  function linkValue(kind) {
    return {
      element: draft.element ? `{${draft.element.refHandle}:${draft.element.id}:url}` : '',
      url: field('url').value.trim(),
      email: field('email').value.trim() ? `mailto:${field('email').value.trim()}` : '',
      phone: field('phone').value.trim() ? `tel:${field('phone').value.replace(/\s+/g, '')}` : '',
    }[kind] ?? '';
  }

  function apply() {
    form.querySelectorAll('.errors[data-p-nav-form-error]').forEach(error => error.remove());
    const item = draft.item;
    const node = nodeOf(item);
    const value = linkValue(node.kind);
    const attributes = attributesFromRows(draft.rows);
    const badName = Object.keys(attributes).map(attributeProblem).find(Boolean);

    if (LINK_KINDS.includes(node.kind) && !value) {
      formError(node.kind === 'element' ? t('Choose what this item links to.') : t('Enter where this item links to.'));
      return false;
    }
    if (node.kind === 'autoChildren' && !draft.auto) {
      formError(t('Choose the entry whose children are listed.'));
      return false;
    }
    if (node.kind === 'heading' && !field('title').value.trim()) {
      formError(t('A heading needs a title.'));
      return false;
    }
    if (badName) {
      formError(badName);
      return false;
    }

    node.title = field('title').value.trim();
    node.link = LINK_KINDS.includes(node.kind)
      ? {
          type: { element: draft.element?.refHandle ?? 'entry', url: 'url', email: 'email', phone: 'tel' }[node.kind],
          value,
          ...linkAttributes({
            open: field('open').value,
            anchor: field('anchor').value,
            query: field('query').value,
            linkTitle: field('linkTitle').value,
            ariaLabel: field('ariaLabel').value,
            linkId: field('linkId').value,
            className: field('class').value,
            hreflang: field('hreflang').value,
            rel: relChosen(),
            download: field('download').checked && draft.element?.refHandle === 'asset',
            downloadName: field('downloadName').value,
          }),
        }
      : null;
    node.auto = node.kind === 'autoChildren'
      ? { entryId: draft.auto.id, depth: Math.max(1, Number.parseInt(field('depth').value, 10) || 1), excludeField: field('excludeField').value.trim() }
      : null;
    node.attributes = attributes;
    delete node.refHandle;

    if (site.visibility) {
      const sites = { ...(node.sites ?? {}) };
      const title = site.overrides ? field('siteTitle').value.trim() : sites[site.uid]?.title ?? '';
      const hidden = form.querySelector('[data-p-nav-shown]')?.getAttribute('aria-checked') === 'false';
      if (title || hidden) sites[site.uid] = { title, hidden };
      else delete sites[site.uid];
      if (Object.keys(sites).length) node.sites = sites;
      else delete node.sites;
    }

    item.dataset.node = JSON.stringify(node);
    draft.applied = true;
    show(item);
    changed();
    return true;
  }

  function addNodes(kind, refHandle) {
    closeMenus();

    if (kind === 'element') {
      chooser(refHandle, refHandle === 'entry', elements => {
        let last = null;
        for (const element of elements) {
          remember(refHandle, element);
          last = build({ id: newId(), kind: 'element', title: '', link: { type: refHandle, value: `{${refHandle}:${element.id}:url}` }, auto: null, attributes: {}, children: [] });
          tree.append(last);
        }
        if (last) {
          changed();
          last.querySelector(`${ROW} .p-nav-node__main`)?.focus();
          announce(elements.length === 1 ? t('1 item added.') : t('{n} items added.', { n: elements.length }));
        }
      });
      return;
    }

    const item = build({ id: newId(), kind, title: '', link: null, auto: null, attributes: {}, children: [] });
    tree.append(item);
    refresh();
    open(item, true);
  }

  function clearErrors() {
    messages.replaceChildren();
    editor.querySelectorAll(`${NODE} > .errors`).forEach(list => {
      list.replaceChildren();
      list.hidden = true;
      list.parentElement.classList.remove('has-errors');
    });
  }

  function showErrors(data) {
    const general = make('ul', 'errors');
    for (const message of data.errors ?? []) general.append(make('li', '', message));

    for (const [id, list] of Object.entries(data.nodeErrors ?? {})) {
      const item = editor.querySelector(`${NODE}[data-node-id="${CSS.escape(id)}"]`);
      const target = item?.querySelector(':scope > .errors') ?? general;
      for (const message of list) target.append(make('li', '', message));
      if (item) {
        target.hidden = false;
        item.classList.add('has-errors');
      }
    }

    if (general.children.length) messages.append(general);
  }

  async function save(confirmEmpty = false) {
    if (editor.dataset.state !== 'ready') return;
    clearErrors();

    try {
      const { data } = await Craft.sendActionRequest('POST', 'p-nav/editor/save', {
        data: {
          menuId: payload.menu.uid,
          siteId: payload.siteId,
          tree: JSON.stringify(serialize(tree)),
          confirmEmpty: confirmEmpty ? '1' : '',
        },
      });
      dirty = false;
      Craft.cp.displaySuccess(data.message);
    } catch (error) {
      const data = error?.response?.data ?? {};
      if (data.confirmEmpty && !confirmEmpty) {
        if (window.confirm(t('Remove every item from this menu?'))) await save(true);
        return;
      }
      showErrors(data);
      Craft.cp.displayError(data.message ?? t('Couldn’t save the menu.'));
    }
  }

  function flatOrder(placeholder) {
    return [...tree.querySelectorAll(NODE)].filter(item => item === placeholder
      || (!drag.item.contains(item) && !placeholder.contains(item)));
  }

  function relocate(placeholder, target) {
    const order = flatOrder(placeholder);
    const prev = order[order.indexOf(placeholder) - 1];

    if (!prev) {
      if (placeholder.parentElement !== tree) tree.prepend(placeholder);
      return;
    }

    if (target === levelOf(prev) + 1) {
      childList(prev).append(placeholder);
      return;
    }

    let anchor = prev;
    while (levelOf(anchor) > target) anchor = anchor.parentElement.closest(NODE);
    anchor.after(placeholder);
  }

  function nest(placeholder, clientX) {
    const order = flatOrder(placeholder);
    const at = order.indexOf(placeholder);
    const prev = order[at - 1] ?? null;
    const next = order[at + 1] ?? null;
    const range = levelRange({
      prevLevel: prev ? levelOf(prev) : null,
      prevTakesChildren: Boolean(prev && childList(prev)),
      nextLevel: next ? levelOf(next) : null,
      maxDepth,
      height: height(drag.item),
    });
    const asked = levelAt({ rowLeft: clientX - drag.grab, treeLeft: tree.getBoundingClientRect().left, indent });
    const target = targetLevel(asked, range);
    if (target !== null && target !== levelOf(placeholder)) relocate(placeholder, target);
  }

  payload.tree.forEach(node => tree.append(build(node)));
  sorter.addContainer(tree);
  refresh();

  editor.addEventListener('click', event => {
    const control = event.target.closest('[data-action]');
    const item = control?.closest(NODE);
    if (!item) return;

    const action = control.dataset.action;
    if (action === 'edit') open(item, false);
    else if (action === 'visibility') setHidden(item, !hiddenHere(nodeOf(item)));
    else if (action === 'menu') {
      if (menuFor === item && !rowMenu.hidden) closeMenus();
      else openRowMenu(item, control);
    }
  });

  editor.addEventListener('keydown', event => {
    const item = event.target.closest?.(NODE);
    if (!item || !event.target.closest('.p-nav-node__row') || event.target.closest('.p-nav-node__more')) return;

    const action = shortcut({ key: event.key, altKey: event.altKey, metaKey: event.metaKey, ctrlKey: event.ctrlKey, shiftKey: event.shiftKey, typing: typing(event.target) });
    if (!action || (action === 'visibility' && !site.visibility)) return;
    if (action === 'edit' && !event.target.closest('.p-nav-node__main')) return;

    event.preventDefault();
    if (action === 'edit') open(item, false);
    else if (action === 'visibility') setHidden(item, !hiddenHere(nodeOf(item)));
    else move(item, action);
  });

  rowMenu.addEventListener('click', event => {
    const act = event.target.closest('[data-act]')?.dataset.act;
    const item = menuFor;
    if (!act || !item) return;

    closeMenus();
    const node = nodeOf(item);
    if (act === 'edit') open(item, false);
    else if (act === 'open') window.open(cards[nodeKey(node)]?.editUrl, '_blank', 'noopener');
    else if (act === 'copy') copy(node);
    else if (act === 'duplicate') {
      const copyItem = build(duplicate({ ...node, children: serialize(childList(item)) }, newId));
      item.after(copyItem);
      changed();
      copyItem.querySelector(`${ROW} .p-nav-node__main`)?.focus();
    } else if (act === 'delete') remove(item);
    else move(item, act);
  });

  addButton.addEventListener('click', () => {
    const opening = addMenu.hidden;
    closeMenus();
    if (opening) {
      place(addMenu, addButton, false);
      addButton.setAttribute('aria-expanded', 'true');
      addMenu.querySelector('button')?.focus();
    }
  });

  addMenu.addEventListener('click', event => {
    const control = event.target.closest('[data-add]');
    if (control) addNodes(control.dataset.add, control.dataset.refHandle);
  });

  document.addEventListener('click', event => {
    if (!event.target.closest('[data-p-nav-row-menu], [data-p-nav-add-menu], [data-action="menu"], [data-p-nav-add]')) closeMenus();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && (!rowMenu.hidden || !addMenu.hidden)) {
      const back = menuFor?.querySelector(`${ROW} .p-nav-node__more`) ?? addButton;
      closeMenus();
      back.focus();
    }
  });

  form.addEventListener('click', event => {
    if (event.target.closest('[data-p-nav-change]')) changeLink();

    const chip = event.target.closest('[data-p-nav-rel] [data-value]');
    if (chip) {
      chip.setAttribute('aria-pressed', String(chip.getAttribute('aria-pressed') !== 'true'));
      form.querySelector('[data-p-nav-rel-help]').textContent = chip.dataset.help ?? '';
    }

    const shown = event.target.closest('[data-p-nav-shown]');
    if (shown) shown.setAttribute('aria-checked', String(shown.getAttribute('aria-checked') !== 'true'));
  });
  form.addEventListener('focusin', event => {
    const chip = event.target.closest('[data-p-nav-rel] [data-value]');
    if (chip) form.querySelector('[data-p-nav-rel-help]').textContent = chip.dataset.help ?? '';
  });
  form.addEventListener('submit', event => {
    event.preventDefault();
    if (apply()) modal.close();
  });
  form.addEventListener('pk-repeater:change', event => {
    draft.rows = event.detail?.rows ?? draft.rows;
  });

  modal.addEventListener('click', event => {
    if (event.target.closest('[data-pk-primary]')) {
      event.preventDefault();
      if (apply()) modal.close();
    } else if (event.target.closest('[data-pk-danger]') && draft.item) {
      if (draft.isNew) {
        draft.item.remove();
        draft.applied = true;
        refresh();
        modal.close();
      } else if (remove(draft.item)) {
        draft.applied = true;
        modal.close();
      }
    }
  });
  modal.addEventListener('p-modal:close', () => {
    if (draft.aside) return;
    if (draft.isNew && !draft.applied && draft.item?.isConnected) {
      draft.item.remove();
      refresh();
    }
    draft.item?.querySelector(`${ROW} .p-nav-node__main`)?.focus();
  });

  sorter.on('sortable:sort', event => {
    const { originalSource, overContainer } = event.dragEvent;
    if (!fits(originalSource, overContainer)) event.cancel();
  });
  sorter.on('drag:start', event => {
    closeMenus();
    editor.classList.add('is-dragging');
    const row = event.source.querySelector(ROW) ?? event.source;
    drag = { item: event.originalSource, grab: event.sensorEvent.clientX - row.getBoundingClientRect().left };
  });
  sorter.on('drag:stop', () => editor.classList.remove('is-dragging'));
  sorter.on('drag:move', event => {
    if (drag && event.source?.isConnected && event.sensorEvent?.pointerType !== 'keyboard') nest(event.source, event.sensorEvent.clientX);
  });
  sorter.on('sortable:stop', event => {
    const item = drag?.item ?? event.dragEvent?.originalSource;
    drag = null;
    editor.classList.remove('is-dragging');
    changed();
    if (item?.isConnected) {
      announce(t('{item}: level {level}, position {position}.', {
        item: label(nodeOf(item)),
        level: levelOf(item),
        position: items(item.parentElement).indexOf(item) + 1,
      }));
    }
  });

  document.querySelectorAll('[data-p-nav-save]').forEach(control => {
    control.addEventListener('click', () => save());
    control.disabled = false;
  });
  document.addEventListener('keydown', event => {
    if ((event.metaKey || event.ctrlKey) && event.key === 's' && !modal.hasAttribute('open')) {
      event.preventDefault();
      save();
    }
  });
  window.addEventListener('beforeunload', event => {
    if (dirty) {
      event.preventDefault();
      event.returnValue = '';
    }
  });

  editor.querySelector('[data-p-nav-loading]')?.setAttribute('hidden', '');
  const shortcuts = editor.querySelector('.p-nav-shortcuts');
  const pane = document.getElementById('content');
  if (shortcuts && pane) pane.after(shortcuts);
  document.querySelectorAll('[data-p-nav-ready]').forEach(element => element.removeAttribute('hidden'));
  editor.dataset.state = 'ready';
}
