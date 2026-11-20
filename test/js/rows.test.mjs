import assert from 'node:assert/strict';
import { describe, it } from 'node:test';

import { countNodes, duplicate, elementKey, metaLine, nodeKey, pathOf, rowMeta, shortcut } from '../../src/web/assets/editor/dist/rows.js';

describe('rowMeta', () => {
  it('labels an element link by its entry type, group or volume, then its path', () => {
    assert.deepEqual(
      [
        rowMeta({ kind: 'element' }, { type: 'Entry', group: 'Project Page', url: 'https://x.test/project' }),
        rowMeta({ kind: 'element' }, { type: 'Entry', group: '', url: '' }),
        rowMeta({ kind: 'element' }, null),
      ],
      [
        { label: 'Project Page', detail: '/project' },
        { label: 'Entry', detail: '' },
        { label: 'Link to an element', detail: '' },
      ],
    );
  });

  it('labels other kinds plainly, with what they point at', () => {
    assert.deepEqual(
      [
        rowMeta({ kind: 'url', link: { value: 'https://x.test' } }),
        rowMeta({ kind: 'email', link: { value: 'mailto:hi@x.test' } }),
        rowMeta({ kind: 'phone', link: { value: 'tel:+61123' } }),
        rowMeta({ kind: 'heading' }),
        rowMeta({ kind: 'autoChildren', auto: { depth: 1 } }),
        rowMeta({ kind: 'autoChildren', auto: { depth: 3 } }, null, (message, params) => message.replace('{n}', params?.n ?? '')),
        rowMeta({ kind: 'mystery' }),
      ],
      [
        { label: 'Web address', detail: 'https://x.test' },
        { label: 'Email', detail: 'hi@x.test' },
        { label: 'Phone', detail: '+61123' },
        { label: 'Heading', detail: '' },
        { label: 'Child entries', detail: 'one level' },
        { label: 'Child entries', detail: '3 levels' },
        { label: 'mystery', detail: '' },
      ],
    );
  });
});

describe('elementKey and nodeKey', () => {
  it('reads the element a reference tag names, with or without a site', () => {
    assert.deepEqual([elementKey({ value: '{entry:12:url}' }), elementKey({ value: '{asset:7@2:url}' })], ['entry:12', 'asset:7']);
  });

  it('gives null for anything that is not a reference tag', () => {
    assert.deepEqual([elementKey({ value: 'https://x.test' }), elementKey(null)], [null, null]);
  });

  it('names the parent entry of child entries', () => {
    assert.equal(nodeKey({ kind: 'autoChildren', auto: { entryId: 5 } }), 'entry:5');
  });

  it('gives null for child entries with no entry yet', () => {
    assert.equal(nodeKey({ kind: 'autoChildren', auto: null }), null);
  });

  it('names the linked element of an element link', () => {
    assert.equal(nodeKey({ kind: 'element', link: { value: '{category:3:url}' } }), 'category:3');
  });
});

describe('pathOf', () => {
  it('shows the path of a full URL', () => {
    assert.equal(pathOf('https://ifarchitecture.com.au/project/apex-house?x=1'), '/project/apex-house');
  });

  it('gives an empty string without a URL', () => {
    assert.equal(pathOf(''), '');
  });
});

describe('metaLine', () => {
  it('describes an element link by type, group and path', () => {
    assert.equal(
      metaLine({ kind: 'element' }, { type: 'Entry', group: 'Projects', url: 'https://x.test/project' }),
      'Entry · Projects · /project',
    );
  });

  it('falls back when an element link has no card', () => {
    assert.equal(metaLine({ kind: 'element' }, null), 'Link to an element');
  });

  it('describes other kinds plainly', () => {
    assert.deepEqual(
      [
        metaLine({ kind: 'url', link: { value: 'https://x.test' } }),
        metaLine({ kind: 'email', link: { value: 'mailto:hi@x.test' } }),
        metaLine({ kind: 'phone', link: { value: 'tel:+61123' } }),
        metaLine({ kind: 'heading' }),
        metaLine({ kind: 'autoChildren', auto: { depth: 1 } }),
        metaLine({ kind: 'autoChildren', auto: { depth: 3 } }, null, (message, params) => message.replace('{n}', params?.n ?? '')),
        metaLine({ kind: 'mystery' }),
      ],
      ['Web address · https://x.test', 'Email · hi@x.test', 'Phone · +61123', 'Heading', 'Child entries · one level', 'Child entries · 3 levels', 'mystery'],
    );
  });
});

describe('countNodes', () => {
  const tree = [
    { sites: { a: { hidden: true } }, children: [{ children: [] }] },
    { children: [{ sites: { a: { hidden: true } }, children: [] }, { sites: { b: { hidden: true } } }] },
  ];

  it('counts every level and the items hidden in the site', () => {
    assert.deepEqual(countNodes(tree, 'a'), { total: 5, hidden: 2 });
  });

  it('counts nothing hidden without a site', () => {
    assert.deepEqual(countNodes(tree, ''), { total: 5, hidden: 0 });
  });
});

describe('shortcut', () => {
  it('moves, indents and outdents with the option key and arrows', () => {
    assert.deepEqual(
      ['ArrowUp', 'ArrowDown', 'ArrowRight', 'ArrowLeft'].map(key => shortcut({ key, altKey: true })),
      ['up', 'down', 'indent', 'outdent'],
    );
  });

  it('edits with Enter and hides with H', () => {
    assert.deepEqual([shortcut({ key: 'Enter' }), shortcut({ key: 'h' }), shortcut({ key: 'H' })], ['edit', 'visibility', 'visibility']);
  });

  it('ignores shortcuts while typing, with ⌘ or Ctrl, or with Shift and the option key', () => {
    assert.deepEqual(
      [
        shortcut({ key: 'h', typing: true }),
        shortcut({ key: 'ArrowUp', altKey: true, metaKey: true }),
        shortcut({ key: 'Enter', ctrlKey: true }),
        shortcut({ key: 'ArrowUp', altKey: true, shiftKey: true }),
        shortcut({ key: 'x', altKey: true }),
        shortcut({ key: 'q' }),
      ],
      [null, null, null, null, null, null],
    );
  });
});

describe('duplicate', () => {
  it('copies a node and everything below it with new IDs', () => {
    let n = 0;
    const copy = duplicate({ id: 'a', title: 'A', children: [{ id: 'b', children: [] }] }, () => `new${++n}`);
    assert.deepEqual(copy, { id: 'new1', title: 'A', children: [{ id: 'new2', children: [] }] });
  });
});
