const test = require('node:test');
const assert = require('node:assert/strict');
const {fadeGains, fadeWindow, canPreload, headroom, normalizationDb, mixGains} = require('../public/assets/js/player-engine.js');

test('equal-power curve and 0/1/5/12 second settings', () => {
  for (const seconds of [0, 1, 5, 12]) assert.equal(fadeWindow(seconds, 120, 120, 1), seconds);
  assert.deepEqual(fadeGains(0), [1, 0]);
  assert.ok(Math.abs(fadeGains(1)[0]) < 1e-12);
  for (const t of [.1, .5, .9]) {
    const [out, incoming] = fadeGains(t);
    assert.ok(Math.abs(out ** 2 + incoming ** 2 - 1) < 1e-12);
  }
});
test('short tracks, 2x playback and indefinite duration bound overlaps', () => {
  assert.equal(fadeWindow(12, 6, 30, 1), 3);
  assert.equal(fadeWindow(12, 60, 8, 2), 2);
  assert.equal(fadeWindow(5, Infinity, 12, 1), 0);
  assert.equal(fadeWindow(5, 12, NaN, 1), 0);
});
test('preload respects save-data, offline and slow links', () => {
  assert.equal(canPreload(undefined, true), true);
  assert.equal(canPreload({}, false), false);
  assert.equal(canPreload({saveData:true}, true), false);
  assert.equal(canPreload({effectiveType:'slow-2g'}, true), false);
  assert.equal(canPreload({effectiveType:'3g', downlink:.5}, true), false);
});
test('EQ headroom only attenuates positive gain', () => {
  assert.equal(headroom([0, -5, 0]), 1);
  assert.ok(Math.abs(headroom([3, -5, 3]) - 10 ** (-6/20)) < 1e-12);
});
test('normalization uses separate LUFS, true peak and ReplayGain fields', () => {
  const measured = {status:'analyzed', integrated:-24, truePeak:-10};
  assert.equal(normalizationDb('quiet',measured),6);
  assert.equal(normalizationDb('loud',measured),8);
  assert.equal(normalizationDb('normal',{...measured,truePeak:0}),-2);
  assert.equal(normalizationDb('normal',{...measured,status:'stale'}),null);
  assert.equal(normalizationDb('normal',{...measured,truePeak:null}),null);
  assert.equal(normalizationDb('normal',{status:'analyzed',truePeak:-12,replayGain:{reference:-18,gain:2}}),6);
  assert.equal(normalizationDb('normal',{status:'analyzed',replayGain:{reference:-18,gain:2,samplePeak:.1}}),null);
  assert.equal(normalizationDb('off',measured),null);
});

test('normalization crossfade bounds the sum even for correlated peaks', () => {
  for (let i = 0; i <= 100; i++) {
    const [left,right] = mixGains(i/100,true);
    assert.ok(left + right <= 1 + Number.EPSILON);
  }
  assert.ok(mixGains(.5,false).reduce((a,b)=>a+b) > 1.4);
});
