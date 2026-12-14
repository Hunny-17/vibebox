const test = require('node:test');
const assert = require('node:assert/strict');
const {elapsed} = require('../public/assets/js/playback-data.js');

test('playback rate separates wall and content time', () => {
  assert.deepEqual(elapsed({ms:1000,pos:2000},{ms:1250,pos:2500},2),{wall:250,content:500});
  assert.deepEqual(elapsed({ms:1000,pos:2000},{ms:1250,pos:2125},.5),{wall:250,content:125});
});

test('seeks, stalls, long hidden gaps and duplicate points are not progress', () => {
  const previous = {ms:1000,pos:2000};
  for (const point of [{ms:1250,pos:2000},{ms:1250,pos:1000},{ms:1250,pos:9500},{ms:4000,pos:5000},previous]) {
    assert.equal(elapsed(previous,point,1),null);
  }
  assert.equal(elapsed(null,{ms:1250,pos:2250},1),null);
});
