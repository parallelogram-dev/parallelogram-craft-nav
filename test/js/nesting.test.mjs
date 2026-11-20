import assert from 'node:assert/strict';
import { describe, it } from 'node:test';

import { levelAt, levelRange, targetLevel } from '../../src/web/assets/editor/dist/nesting.js';

describe('levelRange', () => {
  it('allows only the top level at the very top of the menu', () => {
    assert.deepEqual(levelRange({ prevLevel: null, prevTakesChildren: true, nextLevel: null, maxDepth: null, height: 1 }), { min: 1, max: 1 });
  });

  it('allows becoming a child of the item above', () => {
    assert.deepEqual(levelRange({ prevLevel: 1, prevTakesChildren: true, nextLevel: null, maxDepth: null, height: 1 }), { min: 1, max: 2 });
  });

  it('keeps an item level with one above that cannot have children', () => {
    assert.deepEqual(levelRange({ prevLevel: 2, prevTakesChildren: false, nextLevel: null, maxDepth: null, height: 1 }), { min: 1, max: 2 });
  });

  it('stops an item stranding the item below it', () => {
    assert.deepEqual(levelRange({ prevLevel: 2, prevTakesChildren: true, nextLevel: 2, maxDepth: null, height: 1 }), { min: 2, max: 3 });
  });

  it('counts the item’s own children against the menu’s depth', () => {
    assert.deepEqual(levelRange({ prevLevel: 1, prevTakesChildren: true, nextLevel: null, maxDepth: 2, height: 2 }), { min: 1, max: 1 });
  });

  it('finds no level when nothing fits', () => {
    assert.equal(levelRange({ prevLevel: 1, prevTakesChildren: true, nextLevel: 2, maxDepth: 2, height: 2 }), null);
  });
});

describe('levelAt', () => {
  it('rounds the left edge to the nearest indent', () => {
    assert.deepEqual(
      [0, 13, 15, 28, 60].map(offset => levelAt({ rowLeft: 100 + offset, treeLeft: 100, indent: 28 })),
      [1, 1, 2, 2, 3],
    );
  });
});

describe('targetLevel', () => {
  it('keeps the asked-for level within the range', () => {
    assert.deepEqual([0, 2, 5].map(asked => targetLevel(asked, { min: 1, max: 3 })), [1, 2, 3]);
  });

  it('gives no level when none fits', () => {
    assert.equal(targetLevel(2, null), null);
  });
});
