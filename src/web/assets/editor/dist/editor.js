/**
 * Parallelogram Nav: the control panel tree editor.
 *
 * The tree is a nested list of `.p-nav-node` items, each keeping its stored
 * node (without children) in `data-node`. The ParallelogramJS drag engine
 * moves items within and between the lists, refusing a drop inside the item
 * itself or deeper than the menu allows; buttons move, indent and outdent
 * items from the keyboard. Saving posts the whole tree, and the server
 * checks it against the menu and answers with problems keyed by node ID.
 *
 * Items whose element won't show on the front end (disabled, expired, not
 * live yet, or missing) carry a warning badge. In a shared menu, an eye
 * button after each item's grip shows or hides it on the shown site; with
 * more than one site, the dialog also sets that site's own title. Both are
 * kept in the node's `sites` map under the site's UID.
 *
 * Dragging nests items as well as reordering them: the pointer's horizontal
 * position picks the level, within the limits in `nesting.js`.
 *
 * The page starts with a loading message and Save switched off. Only once
 * the tree is drawn does the editor become ready; if building it fails, or
 * this script never runs, the page says so and Save stays off, so an empty
 * editor can never be saved over a menu.
 */
import { levelAt, levelRange, targetLevel } from './nesting.js';
import { Sortable } from './vendor/parallelogram-js/draggable.js';

const LIST = '[data-p-nav-list]';
const NODE = '.p-nav-node';
const LINK_KINDS = ['element', 'url', 'email', 'phone'];
const ATTRIBUTES = { urlSuffix: 'urlSuffix', linkTitle: 'title', class: 'class', rel: 'rel', ariaLabel: 'ariaLabel' };
const EYE = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 5C6.5 5 2.7 9.4 1.5 12c1.2 2.6 5 7 10.5 7s9.3-4.4 10.5-7C21.3 9.4 17.5 5 12 5Zm0 11.5a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9Zm0-2.5a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"/></svg>';
const EYE_OFF = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M3.3 2 2 3.3l3.1 3.1C3.4 7.8 2.2 9.6 1.5 12c1.2 2.6 5 7 10.5 7 2 0 3.8-.6 5.3-1.5l3.4 3.4 1.3-1.3L3.3 2Zm8.7 14.5a4.5 4.5 0 0 1-4.4-5.6l1.9 1.9a2 2 0 0 0 2.2 2.2l1.9 1.9c-.5.2-1 .3-1.6.3ZM12 5c-1.3 0-2.6.3-3.7.7l2.1 2.1a4.5 4.5 0 0 1 5.8 5.8l3 3c1.4-1.3 2.5-2.9 3.3-4.6C21.3 9.4 17.5 5 12 5Z"/></svg>';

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
  return window.Craft ? Craft.t('p-nav', message, params) : message;
}

function announce(message) {
  window.Craft?.cp?.announce?.(message);
}

function newId() {
  return window.crypto?.randomUUID?.() ?? `n${Date.now().toString(36)}${Math.random().toString(36).slice(2, 8)}`;
}

function elementKey(link) {
  const match = /^\{([a-zA-Z]\w*):(\d+)(?:@\d+)?:url\}$/.exec(link?.value ?? '');
  return match ? `${match[1]}:${match[2]}` : null;
}

function childList(item) {
  return item.querySelector(`:scope > ${LIST}`);
}

function items(list) {
  return list ? [...list.children].filter(child => child.matches(NODE)) : [];
}

function start(editor) {
  const payload = JSON.parse(editor.dataset.payload);
  const maxDepth = payload.menu.maxDepth;
  const titles = { ...payload.titles };
  const statuses = { ...payload.statuses };
  const site = payload.site;
  const kindLabels = Object.fromEntries(payload.kinds.map(kind => [kind.value, kind.label]));
  const tree = editor.querySelector(LIST);
  const empty = editor.querySelector('[data-p-nav-empty]');
  const messages = editor.querySelector('[data-p-nav-messages]');
  const dialog = document.querySelector('[data-p-nav-dialog]');
  const form = dialog.querySelector('[data-p-nav-form]');
  const draft = { item: null, isNew: false, element: null, auto: null };
  const indent = Number.parseFloat(getComputedStyle(editor).getPropertyValue('--p-nav-indent')) || 28;
  let dirty = false;
  let drag = null;

  const sorter = new Sortable([], {
    draggable: NODE,
    handle: '.p-nav-node__grip',
    attribute: 'data-sortable',
    mirror: { appendTo: document.body },
  });

  function level(list) {
    let depth = 0;

    for (let element = list; element && element !== editor; element = element.parentElement) {
      if (element.matches(LIST)) {
        depth += 1;
      }
    }

    return depth;
  }

  function height(item) {
    return 1 + Math.max(0, ...items(childList(item)).map(height));
  }

  function fits(item, list) {
    if (!list || item.contains(list)) {
      return false;
    }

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

  function visibilityLabel() {
    return site.overrides ? t('Show on {site}', { site: site.name }) : t('Show in menu');
  }

  function keyOf(node) {
    return node.kind === 'autoChildren' ? `entry:${node.auto?.entryId}` : elementKey(node.link);
  }

  function label(node) {
    const title = override(node)?.title?.trim() || node.title?.trim();

    if (title) {
      return title;
    }

    const value = node.link?.value ?? '';

    switch (node.kind) {
      case 'element':
        return titles[elementKey(node.link)] ?? t('(unavailable)');
      case 'email':
        return value.replace(/^mailto:/, '');
      case 'phone':
        return value.replace(/^tel:/, '');
      case 'autoChildren':
        return t('Children of {title}', { title: titles[`entry:${node.auto?.entryId}`] ?? `#${node.auto?.entryId ?? '?'}` });
      default:
        return value || t('(untitled)');
    }
  }

  function button(action, text, name) {
    const element = document.createElement('button');
    element.type = 'button';
    element.className = 'btn small';
    element.dataset.action = action;
    element.textContent = text;
    element.setAttribute('aria-label', name);
    return element;
  }

  function badges(node) {
    const list = [];
    const status = statuses[keyOf(node)];

    if (status) {
      list.push([status, t(payload.statusLabels[status] ?? status)]);
    }

    if (hiddenHere(node)) {
      list.push(['hidden', site.overrides ? t('Hidden on {site}', { site: site.name }) : t('Hidden')]);
    }

    return list;
  }

  function show(item) {
    const node = nodeOf(item);
    const name = label(node);
    const flags = item.querySelector(':scope > .p-nav-node__row .p-nav-node__badges');
    item.querySelector('.p-nav-node__title').textContent = name;
    item.querySelector('.p-nav-node__kind').textContent = kindLabels[node.kind] ?? node.kind;
    flags.replaceChildren(...badges(node).map(([kind, text]) => {
      const badge = document.createElement('span');
      badge.className = `p-nav-badge p-nav-badge--${kind}`;
      badge.textContent = text;
      return badge;
    }));
    item.classList.toggle('is-hidden-here', hiddenHere(node));
    item.querySelectorAll(':scope > .p-nav-node__row [data-action]').forEach(control => {
      control.setAttribute('aria-label', `${control.dataset.label} ${name}`);
    });

    const eye = item.querySelector(':scope > .p-nav-node__row [data-action="visibility"]');

    if (eye) {
      eye.setAttribute('aria-pressed', String(!hiddenHere(node)));
      eye.innerHTML = hiddenHere(node) ? EYE_OFF : EYE;
      eye.title = hiddenHere(node) ? t('Hidden: click to show') : t('Shown: click to hide');
    }
  }

  function setHidden(item, hidden) {
    const node = nodeOf(item);
    const sites = { ...(node.sites ?? {}) };
    const title = sites[site.uid]?.title ?? '';

    if (title || hidden) {
      sites[site.uid] = { title, hidden };
    } else {
      delete sites[site.uid];
    }

    if (Object.keys(sites).length) {
      node.sites = sites;
    } else {
      delete node.sites;
    }

    item.dataset.node = JSON.stringify(node);
    show(item);
    changed();
    announce(hidden ? t('{item} hidden.', { item: label(node) }) : t('{item} shown.', { item: label(node) }));
  }

  function build(node) {
    const item = document.createElement('li');
    const row = document.createElement('div');
    const grip = document.createElement('span');
    const text = document.createElement('span');
    const kind = document.createElement('span');
    const flags = document.createElement('span');
    const actions = document.createElement('span');
    const errors = document.createElement('ul');
    const { children = [], ...data } = node;

    item.className = 'p-nav-node';
    item.dataset.node = JSON.stringify(data);
    item.dataset.nodeId = data.id;
    row.className = 'p-nav-node__row';
    grip.className = 'p-nav-node__grip';
    grip.title = t('Drag to move');
    grip.setAttribute('aria-hidden', 'true');
    text.className = 'p-nav-node__title';
    kind.className = 'p-nav-node__kind light';
    flags.className = 'p-nav-node__badges';
    actions.className = 'p-nav-node__actions';
    errors.className = 'errors';
    errors.hidden = true;

    for (const [action, glyph, name] of [
      ['up', '↑', t('Move up')],
      ['down', '↓', t('Move down')],
      ['outdent', '←', t('Move out a level')],
      ['indent', '→', t('Move in a level')],
      ['edit', t('Edit'), t('Edit')],
      ['remove', '×', t('Remove')],
    ]) {
      const control = button(action, glyph, name);
      control.dataset.label = name;
      actions.append(control);
    }

    row.append(grip);

    if (site.visibility) {
      const eye = document.createElement('button');
      eye.type = 'button';
      eye.className = 'p-nav-node__eye';
      eye.dataset.action = 'visibility';
      eye.dataset.label = visibilityLabel();
      row.append(eye);
    }

    row.append(text, kind, flags, actions);
    item.append(row, errors);

    if (data.kind !== 'autoChildren') {
      const list = document.createElement('ol');
      list.className = 'p-nav-tree';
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

    editor.querySelectorAll(NODE).forEach(item => {
      const parent = item.parentElement.closest(NODE);
      const previous = item.previousElementSibling;
      const controls = item.querySelector(':scope > .p-nav-node__row');
      controls.querySelector('[data-action="up"]').disabled = !previous;
      controls.querySelector('[data-action="down"]').disabled = !item.nextElementSibling;
      controls.querySelector('[data-action="outdent"]').disabled = !parent;
      controls.querySelector('[data-action="indent"]').disabled = !previous || !fits(item, childList(previous));
    });
  }

  function changed() {
    dirty = true;
    refresh();
  }

  function move(item, action) {
    const previous = item.previousElementSibling;
    const next = item.nextElementSibling;
    const parent = item.parentElement.closest(NODE);

    if (action === 'up' && previous) {
      previous.before(item);
    } else if (action === 'down' && next) {
      next.after(item);
    } else if (action === 'indent' && previous && fits(item, childList(previous))) {
      childList(previous).append(item);
    } else if (action === 'outdent' && parent) {
      parent.after(item);
    } else {
      return;
    }

    changed();
    item.querySelector(`:scope > .p-nav-node__row [data-action="${action}"]`)?.focus();
    announce(t('{item}: level {level}, position {position}.', {
      item: label(nodeOf(item)),
      level: level(item.parentElement),
      position: items(item.parentElement).indexOf(item) + 1,
    }));
  }

  function field(name) {
    return form.elements.namedItem(name);
  }

  function typeFor(refHandle) {
    return payload.types.find(type => type.refHandle === refHandle);
  }

  function chosen(selector, ref) {
    const target = form.querySelector(selector);
    target.textContent = ref ? titles[`${ref.refHandle}:${ref.id}`] ?? `#${ref.id}` : t('None chosen');
    target.classList.toggle('light', !ref);
  }

  function choose(which) {
    const refHandle = which === 'auto' ? 'entry' : field('refHandle').value;
    const type = typeFor(refHandle);

    if (!type || !window.Craft?.createElementSelectorModal) {
      return;
    }

    Craft.createElementSelectorModal(type.class, {
      multiSelect: false,
      criteria: { siteId: payload.siteId },
      onSelect: ([element]) => {
        if (!element) {
          return;
        }

        const ref = { refHandle, id: Number(element.id) };
        titles[`${refHandle}:${element.id}`] = element.label;
        delete statuses[`${refHandle}:${element.id}`];
        draft[which === 'auto' ? 'auto' : 'element'] = ref;
        chosen(which === 'auto' ? '[data-p-nav-auto-label]' : '[data-p-nav-element-label]', ref);

        if (which === 'element') {
          field('title').placeholder = element.label;
        }
      },
    });
  }

  function open(item, isNew) {
    const node = nodeOf(item);
    const link = node.link ?? {};
    const key = elementKey(node.link);
    const [refHandle, id] = key ? key.split(':') : [payload.types[0]?.refHandle ?? 'entry', null];

    draft.item = item;
    draft.isNew = isNew;
    draft.element = id ? { refHandle, id: Number(id) } : null;
    draft.auto = node.auto ? { refHandle: 'entry', id: node.auto.entryId } : null;

    form.querySelectorAll('[data-p-nav-kinds]').forEach(section => {
      section.hidden = !section.dataset.pNavKinds.split(' ').includes(node.kind);
    });

    field('title').value = node.title ?? '';
    field('title').placeholder = node.kind === 'element' && key ? titles[key] ?? '' : '';
    field('refHandle').value = refHandle;
    field('url').value = node.kind === 'url' ? link.value ?? '' : '';
    field('email').value = node.kind === 'email' ? (link.value ?? '').replace(/^mailto:/, '') : '';
    field('phone').value = node.kind === 'phone' ? (link.value ?? '').replace(/^tel:/, '') : '';
    field('depth').value = node.auto?.depth ?? 1;
    field('excludeField').value = node.auto?.excludeField ?? '';
    field('newWindow').checked = link.target === '_blank';

    for (const [name, key] of Object.entries(ATTRIBUTES)) {
      field(name).value = link[key] ?? '';
    }

    field('attributes').value = Object.entries(node.attributes ?? {})
      .map(([name, value]) => `${name}=${value}`)
      .join('\n');

    if (site.overrides) {
      field('siteTitle').value = override(node)?.title ?? '';
      field('siteHidden').checked = Boolean(override(node)?.hidden);
    }

    chosen('[data-p-nav-element-label]', draft.element);
    chosen('[data-p-nav-auto-label]', draft.auto);
    form.querySelector('[data-p-nav-dialog-title]').textContent = isNew ? t('New item') : t('Edit item');
    dialog.showModal();
  }

  function linkFrom(kind) {
    const value = {
      element: draft.element ? `{${draft.element.refHandle}:${draft.element.id}:url}` : '',
      url: field('url').value.trim(),
      email: field('email').value.trim() ? `mailto:${field('email').value.trim()}` : '',
      phone: field('phone').value.trim() ? `tel:${field('phone').value.replace(/\s+/g, '')}` : '',
    }[kind];

    if (!LINK_KINDS.includes(kind) || !value) {
      return null;
    }

    const link = {
      type: { element: draft.element?.refHandle ?? 'entry', url: 'url', email: 'email', phone: 'tel' }[kind],
      value,
    };

    if (field('newWindow').checked) {
      link.target = '_blank';
    }

    for (const [name, key] of Object.entries(ATTRIBUTES)) {
      const text = field(name).value.trim();

      if (text) {
        link[key] = text;
      }
    }

    return link;
  }

  function attributesFrom(text) {
    const attributes = {};

    for (const line of text.split('\n')) {
      const at = line.indexOf('=');
      const name = (at < 0 ? line : line.slice(0, at)).trim();

      if (name) {
        attributes[name] = at < 0 ? '' : line.slice(at + 1).trim();
      }
    }

    return attributes;
  }

  function apply() {
    const item = draft.item;
    const node = nodeOf(item);

    node.title = field('title').value.trim();
    node.link = linkFrom(node.kind);
    node.auto = node.kind === 'autoChildren' && draft.auto
      ? { entryId: draft.auto.id, depth: Math.max(1, Number.parseInt(field('depth').value, 10) || 1), excludeField: field('excludeField').value.trim() }
      : null;
    node.attributes = attributesFrom(field('attributes').value);

    if (site.overrides) {
      const sites = { ...(node.sites ?? {}) };
      const title = field('siteTitle').value.trim();
      const hidden = field('siteHidden').checked;

      if (title || hidden) {
        sites[site.uid] = { title, hidden };
      } else {
        delete sites[site.uid];
      }

      if (Object.keys(sites).length) {
        node.sites = sites;
      } else {
        delete node.sites;
      }
    }

    item.dataset.node = JSON.stringify(node);
    show(item);
    changed();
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
    const general = document.createElement('ul');
    general.className = 'errors';

    for (const message of data.errors ?? []) {
      const entry = document.createElement('li');
      entry.textContent = message;
      general.append(entry);
    }

    for (const [id, list] of Object.entries(data.nodeErrors ?? {})) {
      const item = editor.querySelector(`${NODE}[data-node-id="${CSS.escape(id)}"]`);
      const target = item?.querySelector(':scope > .errors') ?? general;

      for (const message of list) {
        const entry = document.createElement('li');
        entry.textContent = message;
        target.append(entry);
      }

      if (item) {
        target.hidden = false;
        item.classList.add('has-errors');
      }
    }

    if (general.children.length) {
      messages.append(general);
    }
  }

  async function save(confirmEmpty = false) {
    if (editor.dataset.state !== 'ready') {
      return;
    }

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
        if (window.confirm(t('Remove every item from this menu?'))) {
          await save(true);
        }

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

  function relocate(placeholder, level) {
    const order = flatOrder(placeholder);
    const prev = order[order.indexOf(placeholder) - 1];

    if (!prev) {
      if (placeholder.parentElement !== tree) {
        tree.prepend(placeholder);
      }

      return;
    }

    if (level === levelOf(prev) + 1) {
      childList(prev).append(placeholder);
      return;
    }

    let anchor = prev;

    while (levelOf(anchor) > level) {
      anchor = anchor.parentElement.closest(NODE);
    }

    anchor.after(placeholder);
  }

  function levelOf(item) {
    return level(item.parentElement);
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

    if (target !== null && target !== levelOf(placeholder)) {
      relocate(placeholder, target);
    }
  }

  payload.tree.forEach(node => tree.append(build(node)));
  sorter.addContainer(tree);
  refresh();

  editor.addEventListener('click', event => {
    const control = event.target.closest('[data-action]');
    const item = control?.closest(NODE);

    if (!item) {
      return;
    }

    if (control.dataset.action === 'edit') {
      open(item, false);
    } else if (control.dataset.action === 'visibility') {
      setHidden(item, !hiddenHere(nodeOf(item)));
    } else if (control.dataset.action === 'remove') {
      if (window.confirm(t('Remove “{item}” and everything below it?', { item: label(nodeOf(item)) }))) {
        item.remove();
        changed();
      }
    } else {
      move(item, control.dataset.action);
    }
  });

  editor.querySelector('[data-p-nav-add]').addEventListener('click', () => {
    const kind = editor.querySelector('[data-p-nav-add-kind]').value;
    const item = build({ id: newId(), kind, title: '', link: null, auto: null, attributes: {}, children: [] });
    tree.append(item);
    refresh();
    open(item, true);
  });

  form.addEventListener('click', event => {
    const control = event.target.closest('[data-p-nav-choose]');

    if (control) {
      choose(control.dataset.pNavChoose);
    }
  });

  dialog.addEventListener('close', () => {
    if (dialog.returnValue === 'apply') {
      apply();
    } else if (draft.isNew) {
      draft.item.remove();
      refresh();
    }

    dialog.returnValue = '';
    draft.item?.querySelector('[data-action="edit"]')?.focus();
  });

  sorter.on('sortable:sort', event => {
    const { originalSource, overContainer } = event.dragEvent;

    if (!fits(originalSource, overContainer)) {
      event.cancel();
    }
  });
  sorter.on('drag:start', event => {
    const row = event.source.querySelector(':scope > .p-nav-node__row') ?? event.source;
    drag = { item: event.originalSource, grab: event.sensorEvent.clientX - row.getBoundingClientRect().left };
  });
  sorter.on('drag:move', event => {
    if (drag && event.source?.isConnected && event.sensorEvent?.pointerType !== 'keyboard') {
      nest(event.source, event.sensorEvent.clientX);
    }
  });
  sorter.on('sortable:stop', event => {
    const item = drag?.item ?? event.dragEvent?.originalSource;
    drag = null;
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
    if ((event.metaKey || event.ctrlKey) && event.key === 's' && !dialog.open) {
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
  editor.querySelector('[data-p-nav-ready]')?.removeAttribute('hidden');
  editor.dataset.state = 'ready';
}
