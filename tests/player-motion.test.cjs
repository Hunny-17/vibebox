const test = require('node:test');
const assert = require('node:assert/strict');
const {makeLimiter, makeAdaptive, dimensions, makeSignal, tiers} = require('../public/assets/js/player-motion.js');

test('adaptive controller requires sustained overload and has recovery hysteresis', () => {
  const decide = makeAdaptive();
  let t = 0;
  const steps = [];
  for (; t < 8000; t += 7) if (decide(t, 7, 16, 30, t % 35 === 0) === -1) steps.push(t);
  assert.ok(steps.length > 1 && steps[1] - steps[0] >= 3500);
  const healthyAt = t;
  let recovered = 0;
  for (; t < healthyAt + 18000; t += 7) {
    if (decide(t, 7, 0.3, 30, t % 35 === 0) === 1) { recovered = t; break; }
  }
  assert.ok(recovered >= healthyAt + 13000);
});
test('limiter keeps its deadline on a 144 Hz display and does not catch up in bursts', () => {
  for (const target of [15, 30, 60]) {
    const take = makeLimiter();
    let frames = 0;
    for (let i = 0; i < 1440; i++) if (take(i * 1000 / 144, target)) frames++;
    assert.ok(Math.abs(frames - target * 10) <= 1, String(frames));
    assert.equal(take(20000, target), true);
    assert.equal(take(20000, target), false);
  }
});
test('intentional 15/30 FPS caps do not cause downgrade', () => {
  for (const fps of [15, 30]) {
    const take = makeLimiter(), adapt = makeAdaptive();
    for (let t = 0; t < 20000; t += 7) {
      assert.notEqual(adapt(t, 7, 0.3, fps, take(t, fps)), -1);
    }
  }
});
test('replacing an analyser reapplies the FFT for the selected tier', () => {
  const signal = makeSignal();
  const node = () => ({context:{sampleRate:48000}, fftSize:2048, getFloatFrequencyData: a => a.fill(-Infinity)});
  const first = node(), replacement = node();
  signal(first, tiers[0], 50, 20);
  signal(replacement, tiers[0], 50, 20);
  assert.equal(first.fftSize, 512);
  assert.equal(replacement.fftSize, 512);
});
test('canvas backing size is bounded at fullscreen and high DPR', () => {
  const [w, h] = dimensions(3840, 2160, 2);
  assert.ok(w <= 1920 && h <= 1080 && w * h <= 1048576);
  assert.deepEqual(dimensions(320, 600, 1), [320, 600]);
});
test('FFT band output follows real input, then decays to rest with no fabricated beat', () => {
  const signal = makeSignal();
  let amplitude = -Infinity;
  let previous;
  const input = {context: {sampleRate: 48000}, getFloatFrequencyData(array) {
    if (previous) assert.equal(array, previous);
    previous = array;
    array.fill(-Infinity);
    array[3] = amplitude;
  }};
  const quiet = signal(input, tiers[2], 50, 50);
  assert.equal(quiet.phase, 0);
  assert.equal(quiet.bass, 0);
  amplitude = -28;
  const active = signal(input, tiers[2], 50, 50);
  const bass = active.bass;
  assert.ok(bass > 0 && active.mid === 0 && active.treble === 0);
  amplitude = -Infinity;
  assert.ok(signal(input, tiers[2], 50, 50).bass < bass);
  signal.reset();
  assert.equal(quiet.phase, 0);
  assert.equal(quiet.bass, 0);
});
