/**
 * Parallelogram Nav: what each row of the tree editor says, and the keyboard shortcuts.
 *
 * Everything here is plain data in and out, so it runs under Node's test runner as well as in the
 * control panel.
 */

/**
 * The `{refHandle}:{id}` key of the element a link names, or null.
 *
 * @param {{ value?: string }|null|undefined} link
 * @returns {string|null}
 */
export function elementKey(link) {
  const match = /^\{([a-zA-Z]\w*):(\d+)(?:@\d+)?:url\}$/.exec(link?.value ?? '');
  return match ? `${match[1]}:${match[2]}` : null;
}

/**
 * The key of the element a node names: its linked element, or the entry its child entries come from.
 *
 * @param {{ kind: string, link?: object|null, auto?: { entryId?: number }|null }} node
 * @returns {string|null}
 */
export function nodeKey(node) {
  return node.kind === 'autoChildren' ? (node.auto?.entryId ? `entry:${node.auto.entryId}` : null) : elementKey(node.link);
}

/**
 * The path of a URL, for the muted line under a row's title.
 *
 * @param {string|undefined|null} url
 * @returns {string}
 */
export function pathOf(url) {
  if (!url) return '';
  try {
    return new URL(url, 'https://example.invalid').pathname;
  } catch {
    return url;
  }
}

/**
 * The muted line under a row's title: what it is, where it lives and its address.
 *
 * @param {{ kind: string, link?: { value?: string }|null, auto?: { depth?: number }|null }} node
 * @param {{ type?: string, group?: string, url?: string }|null|undefined} card The linked element's card.
 * @param {(message: string, params?: object) => string} [t]
 * @returns {string}
 */
export function metaLine(node, card, t = message => message) {
  const value = node.link?.value ?? '';

  switch (node.kind) {
    case 'element':
      return [card?.type, card?.group, pathOf(card?.url)].filter(Boolean).join(' · ') || t('Link to an element');
    case 'url':
      return [t('Web address'), value].filter(Boolean).join(' · ');
    case 'email':
      return [t('Email'), value.replace(/^mailto:/, '')].filter(Boolean).join(' · ');
    case 'phone':
      return [t('Phone'), value.replace(/^tel:/, '')].filter(Boolean).join(' · ');
    case 'heading':
      return t('Heading');
    case 'autoChildren': {
      const depth = Math.max(1, Number(node.auto?.depth) || 1);
      return [t('Child entries'), depth === 1 ? t('one level') : t('{n} levels', { n: depth })].join(' · ');
    }
    default:
      return node.kind;
  }
}

/**
 * The second line of a row: a short label for the pill (the entry type, category group or volume,
 * or what kind of link it is) and the address beside it.
 *
 * @param {{ kind: string, link?: { value?: string }|null, auto?: { depth?: number }|null }} node
 * @param {{ type?: string, group?: string, url?: string }|null|undefined} card The linked element's card.
 * @param {(message: string, params?: object) => string} [t]
 * @returns {{ label: string, detail: string }}
 */
export function rowMeta(node, card, t = message => message) {
  const value = node.link?.value ?? '';

  switch (node.kind) {
    case 'element':
      return { label: card?.group || card?.type || t('Link to an element'), detail: pathOf(card?.url) };
    case 'url':
      return { label: t('Web address'), detail: value };
    case 'email':
      return { label: t('Email'), detail: value.replace(/^mailto:/, '') };
    case 'phone':
      return { label: t('Phone'), detail: value.replace(/^tel:/, '') };
    case 'heading':
      return { label: t('Heading'), detail: '' };
    case 'autoChildren': {
      const depth = Math.max(1, Number(node.auto?.depth) || 1);
      return { label: t('Child entries'), detail: depth === 1 ? t('one level') : t('{n} levels', { n: depth }) };
    }
    default:
      return { label: node.kind, detail: '' };
  }
}

/**
 * How many items a tree holds at every level, and how many are hidden in a site.
 *
 * @param {Array<{ sites?: Record<string, { hidden?: boolean }>, children?: any[] }>} nodes
 * @param {string} siteUid The site whose hiding counts, or '' for none.
 * @returns {{ total: number, hidden: number }}
 */
export function countNodes(nodes, siteUid) {
  let total = 0;
  let hidden = 0;

  for (const node of nodes ?? []) {
    total += 1;
    if (siteUid && node.sites?.[siteUid]?.hidden) hidden += 1;
    const below = countNodes(node.children, siteUid);
    total += below.total;
    hidden += below.hidden;
  }

  return { total, hidden };
}

/**
 * The action a key press asks of a focused row, or null. Shortcuts are ignored while typing.
 *
 * @param {{ key: string, altKey?: boolean, metaKey?: boolean, ctrlKey?: boolean, shiftKey?: boolean, typing?: boolean }} press
 * @returns {'up'|'down'|'indent'|'outdent'|'edit'|'visibility'|null}
 */
export function shortcut(press) {
  if (press.typing || press.metaKey || press.ctrlKey) return null;

  if (press.altKey && !press.shiftKey) {
    return { ArrowUp: 'up', ArrowDown: 'down', ArrowRight: 'indent', ArrowLeft: 'outdent' }[press.key] ?? null;
  }

  if (press.altKey) return null;
  if (press.key === 'Enter') return 'edit';
  if (press.key === 'h' || press.key === 'H') return 'visibility';
  return null;
}

/**
 * A copy of a node and everything below it, with new IDs.
 *
 * @template {{ id: string, children?: any[] }} T
 * @param {T} node
 * @param {() => string} newId
 * @returns {T}
 */
export function duplicate(node, newId) {
  const copy = structuredClone(node);
  const renumber = item => {
    item.id = newId();
    (item.children ?? []).forEach(renumber);
  };
  renumber(copy);
  return copy;
}
