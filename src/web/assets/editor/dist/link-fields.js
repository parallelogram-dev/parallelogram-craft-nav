/**
 * Parallelogram Nav: turning the item modal's fields into a stored link and back.
 *
 * A link is kept as Craft's Link field keeps it, so stored menus stay compatible with it: the query
 * string and the anchor are stored together as `urlSuffix` (`?tab=residential#team`), and the
 * modal shows them as two fields. `download` is `1` to download the file under its own name, or the
 * name to save it as. Opening in a new window always adds `noopener` to the relationship.
 */

export const REL_VALUES = ['nofollow', 'sponsored', 'ugc', 'noopener', 'noreferrer', 'external', 'me'];
export const RESERVED_ATTRIBUTES = ['href', 'class', 'aria-current'];

const ATTRIBUTE_NAME = /^[A-Za-z_:][-A-Za-z0-9_:.]*$/;

/**
 * Splits a stored URL suffix into its query string and anchor.
 *
 * @param {string|undefined|null} suffix e.g. "?tab=residential#team"
 * @returns {{ query: string, anchor: string }} e.g. { query: "tab=residential", anchor: "team" }
 */
export function splitSuffix(suffix) {
  const text = String(suffix ?? '').trim();
  const at = text.indexOf('#');
  const query = (at < 0 ? text : text.slice(0, at)).replace(/^\?/, '').trim();
  const anchor = at < 0 ? '' : text.slice(at + 1).trim();
  return { query, anchor };
}

/**
 * Joins a query string and an anchor into a stored URL suffix, ignoring a leading `?` or `#`.
 *
 * @param {string} query
 * @param {string} anchor
 * @returns {string}
 */
export function joinSuffix(query, anchor) {
  const q = String(query ?? '').trim().replace(/^\?/, '');
  const a = String(anchor ?? '').trim().replace(/^#/, '');
  return `${q ? `?${q}` : ''}${a ? `#${a}` : ''}`;
}

/**
 * The relationship values in a stored `rel`, in their usual order, then any others as written.
 *
 * @param {string|undefined|null} rel
 * @returns {string[]}
 */
export function relValues(rel) {
  const given = String(rel ?? '').split(/\s+/).filter(Boolean);
  const known = REL_VALUES.filter(value => given.includes(value));
  return [...known, ...given.filter(value => !REL_VALUES.includes(value))];
}

/**
 * A stored `rel` from chosen values: `noopener` is added when the link opens a new window.
 *
 * @param {Iterable<string>} chosen
 * @param {boolean} newWindow
 * @returns {string}
 */
export function relFrom(chosen, newWindow) {
  const values = new Set([...chosen].map(value => value.trim()).filter(Boolean));
  if (newWindow) values.add('noopener');
  return relValues([...values].join(' ')).join(' ');
}

/**
 * The stored `download` value: '' for none, '1' to keep the file's name, or the name to save it as.
 *
 * @param {boolean} on
 * @param {string} name
 * @returns {string}
 */
export function downloadValue(on, name) {
  if (!on) return '';
  const text = String(name ?? '').trim();
  return text === '' ? '1' : text;
}

/**
 * The modal's download fields for a stored value.
 *
 * @param {string|undefined|null} value
 * @returns {{ on: boolean, name: string }}
 */
export function downloadFields(value) {
  const text = String(value ?? '').trim();
  return { on: text !== '', name: text === '1' ? '' : text };
}

/**
 * Why a custom attribute name can't be used, or null when it can.
 *
 * @param {string} name
 * @returns {string|null}
 */
export function attributeProblem(name) {
  const text = String(name ?? '').trim();
  if (!ATTRIBUTE_NAME.test(text)) return `“${text}” isn’t a valid attribute name.`;
  if (RESERVED_ATTRIBUTES.includes(text.toLowerCase())) return `“${text}” is set by the menu itself.`;
  return null;
}

/**
 * Custom attributes from repeater rows, leaving out blank names.
 *
 * @param {Array<{ name?: string, value?: string }>} rows
 * @returns {Record<string, string>}
 */
export function attributesFromRows(rows) {
  const attributes = {};
  for (const row of rows ?? []) {
    const name = String(row?.name ?? '').trim();
    if (name !== '') attributes[name] = String(row?.value ?? '').trim();
  }
  return attributes;
}

/**
 * Repeater rows for stored custom attributes.
 *
 * @param {Record<string, string>|undefined|null} attributes
 * @returns {Array<{ name: string, value: string }>}
 */
export function rowsFromAttributes(attributes) {
  return Object.entries(attributes ?? {}).map(([name, value]) => ({ name, value: String(value ?? '') }));
}

/**
 * A stored link's attributes from the modal's values, leaving out empty ones.
 *
 * @param {{ open?: string, anchor?: string, query?: string, linkTitle?: string, ariaLabel?: string,
 *   linkId?: string, className?: string, hreflang?: string, rel?: Iterable<string>,
 *   download?: boolean, downloadName?: string }} values
 * @returns {Record<string, string>}
 */
export function linkAttributes(values) {
  const newWindow = values.open === '_blank';
  const attributes = {
    target: newWindow ? '_blank' : '',
    urlSuffix: joinSuffix(values.query ?? '', values.anchor ?? ''),
    title: String(values.linkTitle ?? '').trim(),
    ariaLabel: String(values.ariaLabel ?? '').trim(),
    id: String(values.linkId ?? '').trim(),
    class: String(values.className ?? '').trim(),
    hreflang: String(values.hreflang ?? '').trim(),
    rel: relFrom(values.rel ?? [], newWindow),
    download: downloadValue(Boolean(values.download), values.downloadName ?? ''),
  };
  return Object.fromEntries(Object.entries(attributes).filter(([, value]) => value !== ''));
}
