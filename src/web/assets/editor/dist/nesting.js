/**
 * Parallelogram Nav: which level a dragged item may land on.
 *
 * While an item is dragged, the pointer's horizontal position asks for a
 * level: one indent to the right of the item above makes it that item's
 * child, further left takes it out a level. The level actually used stays
 * between two limits, so the tree stays whole:
 *
 * - no deeper than one below the item above it (or the same level, when
 *   that item can't have children), and never deeper than the menu allows
 *   once the item's own children are counted;
 * - no shallower than the item below it, so an item in the middle of a list
 *   can't be taken out and strand the items after it.
 *
 * Levels count from 1 at the top of the menu.
 */

/**
 * The levels the item may take where it is, or null when none fits.
 *
 * @param {object} limits
 * @param {number|null} limits.prevLevel Level of the item above, or null at the top of the menu.
 * @param {boolean} limits.prevTakesChildren Whether the item above can have children.
 * @param {number|null} limits.nextLevel Level of the item below, or null at the end of the menu.
 * @param {number|null} limits.maxDepth The menu's deepest level, or null for no limit.
 * @param {number} limits.height Levels the dragged item spans, itself and its children.
 * @returns {{min: number, max: number}|null}
 */
export function levelRange({ prevLevel, prevTakesChildren, nextLevel, maxDepth, height }) {
  const below = prevLevel === null ? 1 : prevLevel + (prevTakesChildren ? 1 : 0);
  const max = maxDepth === null ? below : Math.min(below, maxDepth - height + 1);
  const min = nextLevel === null ? 1 : nextLevel;

  return max < min ? null : { min, max };
}

/**
 * The level the pointer asks for: how many indents the item's left edge has
 * moved from the menu's left edge.
 *
 * @param {object} position
 * @param {number} position.rowLeft Where the item's left edge would be.
 * @param {number} position.treeLeft The menu's left edge.
 * @param {number} position.indent The width of one level.
 * @returns {number}
 */
export function levelAt({ rowLeft, treeLeft, indent }) {
  return 1 + Math.round((rowLeft - treeLeft) / indent);
}

/**
 * The level to use: the one asked for, kept within the range; null when no
 * level fits.
 *
 * @param {number} asked
 * @param {{min: number, max: number}|null} range
 * @returns {number|null}
 */
export function targetLevel(asked, range) {
  return range === null ? null : Math.min(range.max, Math.max(range.min, asked));
}
