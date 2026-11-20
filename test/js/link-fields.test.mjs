import assert from 'node:assert/strict';
import { describe, it } from 'node:test';

import {
  attributeProblem,
  attributesFromRows,
  downloadFields,
  downloadValue,
  joinSuffix,
  linkAttributes,
  relFrom,
  relValues,
  rowsFromAttributes,
  splitSuffix,
} from '../../src/web/assets/editor/dist/link-fields.js';

describe('splitSuffix', () => {
  it('splits a query string from an anchor', () => {
    assert.deepEqual(splitSuffix('?tab=residential#team'), { query: 'tab=residential', anchor: 'team' });
  });

  it('reads an anchor on its own', () => {
    assert.deepEqual(splitSuffix('#team'), { query: '', anchor: 'team' });
  });

  it('reads a query string on its own', () => {
    assert.deepEqual(splitSuffix('?page=2'), { query: 'page=2', anchor: '' });
  });

  it('reads nothing from an empty or missing suffix', () => {
    assert.deepEqual([splitSuffix(''), splitSuffix(undefined)], [{ query: '', anchor: '' }, { query: '', anchor: '' }]);
  });
});

describe('joinSuffix', () => {
  it('joins a query string and an anchor as Craft stores them', () => {
    assert.equal(joinSuffix('tab=residential', 'team'), '?tab=residential#team');
  });

  it('ignores a leading ? or # typed into either field', () => {
    assert.equal(joinSuffix('?tab=residential', '#team'), '?tab=residential#team');
  });

  it('leaves out an empty part', () => {
    assert.deepEqual([joinSuffix('', 'team'), joinSuffix('page=2', ''), joinSuffix('', '')], ['#team', '?page=2', '']);
  });

  it('round-trips with splitSuffix', () => {
    const { query, anchor } = splitSuffix('?a=1&b=2#here');
    assert.equal(joinSuffix(query, anchor), '?a=1&b=2#here');
  });
});

describe('relValues and relFrom', () => {
  it('orders known values and keeps unknown ones after them', () => {
    assert.deepEqual(relValues('me custom nofollow'), ['nofollow', 'me', 'custom']);
  });

  it('adds noopener when the link opens a new window', () => {
    assert.equal(relFrom(['nofollow'], true), 'nofollow noopener');
  });

  it('leaves noopener off a link in the same window unless chosen', () => {
    assert.equal(relFrom(['sponsored'], false), 'sponsored');
  });

  it('gives an empty rel when nothing is chosen', () => {
    assert.equal(relFrom([], false), '');
  });
});

describe('download', () => {
  it('stores 1 to keep the file name, the name to rename it, or nothing', () => {
    assert.deepEqual([downloadValue(true, ''), downloadValue(true, ' Brochure.pdf '), downloadValue(false, 'x')], ['1', 'Brochure.pdf', '']);
  });

  it('reads the fields back from a stored value', () => {
    assert.deepEqual([downloadFields('1'), downloadFields('Brochure.pdf'), downloadFields(undefined)], [
      { on: true, name: '' },
      { on: true, name: 'Brochure.pdf' },
      { on: false, name: '' },
    ]);
  });
});

describe('attributeProblem', () => {
  it('accepts ordinary attribute names', () => {
    assert.deepEqual(['data-track', 'aria-describedby', 'x:y'].map(attributeProblem), [null, null, null]);
  });

  it('refuses names the menu sets itself, in any case', () => {
    assert.ok(['href', 'CLASS', 'aria-current'].every(name => attributeProblem(name)?.includes('set by the menu')));
  });

  it('refuses names that are not attribute names', () => {
    assert.ok(['1st', 'has space', ''].every(name => attributeProblem(name)?.includes('valid attribute name')));
  });
});

describe('custom attribute rows', () => {
  it('turns rows into attributes, leaving out blank names', () => {
    assert.deepEqual(attributesFromRows([{ name: ' data-track ', value: ' nav ' }, { name: '', value: 'x' }]), { 'data-track': 'nav' });
  });

  it('turns stored attributes back into rows', () => {
    assert.deepEqual(rowsFromAttributes({ 'data-track': 'nav' }), [{ name: 'data-track', value: 'nav' }]);
  });

  it('gives no rows for no attributes', () => {
    assert.deepEqual(rowsFromAttributes(undefined), []);
  });
});

describe('linkAttributes', () => {
  it('keeps only the attributes that have values', () => {
    assert.deepEqual(linkAttributes({ open: '', anchor: 'team' }), { urlSuffix: '#team' });
  });

  it('builds every attribute from the modal', () => {
    assert.deepEqual(
      linkAttributes({
        open: '_blank',
        anchor: 'team',
        query: 'tab=1',
        linkTitle: ' Tip ',
        ariaLabel: 'Read more',
        linkId: 'nav-x',
        className: 'big',
        hreflang: 'fr',
        rel: ['nofollow'],
        download: true,
        downloadName: '',
      }),
      {
        target: '_blank',
        urlSuffix: '?tab=1#team',
        title: 'Tip',
        ariaLabel: 'Read more',
        id: 'nav-x',
        class: 'big',
        hreflang: 'fr',
        rel: 'nofollow noopener',
        download: '1',
      },
    );
  });
});
