const assert = require('node:assert/strict');
const test = require('node:test');
const {parseLyrics, currentLyric, bufferedRanges, sleepExpired} = require('../public/assets/js/player-extras.js');

test('plain text and empty lyrics', () => {
  assert.deepEqual(parseLyrics(' First line\r\nSecond line '), {timed: [], plain: 'First line\nSecond line'});
  assert.deepEqual(parseLyrics('[ar: Artist only]'), {timed: [], plain: ''});
  assert.deepEqual(parseLyrics(null), {timed: [], plain: ''});
});

test('LRC timestamps, repeated tags, metadata, and offset are sorted', () => {
  const {timed} = parseLyrics('[ti: Demo]\n[00:02.5][01:00.123] Chorus\n[00:01.01] Start\n[00:65] Invalid\n[offset:+250]');
  assert.deepEqual(timed, [
    {time: 1.26, text: 'Start'}, {time: 2.75, text: 'Chorus'}, {time: 60.373, text: 'Chorus'}
  ]);
  assert.equal(currentLyric(timed, 1.259), -1);
  assert.equal(currentLyric(timed, 2.75), 1);
  assert.equal(currentLyric(timed, 1.5), 0);
  assert.equal(currentLyric(timed, 100), 2);
  assert.deepEqual(parseLyrics('[offset:-500]\n[00:00.250] Early\n[00:01]').timed, [
    {time: 0, text: 'Early'}, {time: 0.5, text: ''}
  ]);
});

test('TimeRanges retain gaps and clamp to known duration', () => {
  const ranges = {length: 3, start: i => [-1, 40, 101][i], end: i => [10, 110, 120][i]};
  assert.deepEqual(bufferedRanges(ranges, 100), [[0, 10], [40, 60]]);
  assert.deepEqual(bufferedRanges(ranges, Infinity), []);
  assert.deepEqual(bufferedRanges(ranges, NaN), []);
  assert.deepEqual(bufferedRanges({length: 0}, 100), []);
});

test('sleep uses the absolute deadline even after background suspension', () => {
  const timer = {mode: '5', until: 600000};
  assert.equal(sleepExpired(timer, 599999), false);
  assert.equal(sleepExpired(timer, 600000), true);
  assert.equal(sleepExpired(timer, 1200000), true);
  assert.equal(sleepExpired({mode: 'track', track: '1'}, 1200000), false);
  assert.equal(sleepExpired(null, 1200000), false);
});
