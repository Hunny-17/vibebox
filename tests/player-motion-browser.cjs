const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {createServer} = require('node:http');
const {execFileSync} = require('node:child_process');
const {chromium} = require(process.env.QA_PLAYWRIGHT || 'playwright');

const root = path.resolve(__dirname, '..');
const mode = process.argv[2] || 'regression';
const baseline = process.env.QA_MOTION_BASELINE;
const presets = ['ambient', 'liquid', 'spectrum', 'orb'];
const qualities = ['auto', 'high', 'balanced', 'battery'];
const widths = [1440, 320, 390];
const qualityTest = mode === 'quality' ? require('./player-quality-browser.cjs') : null;
const markup = execFileSync(process.env.QA_PHP || 'php', ['-r',
  "$_SESSION=['user_id'=>1]; require 'app/views/partials/player_bar.php';"
], {cwd: root, encoding: 'utf8'});
const html = '<!doctype html><html data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
  '<link rel="stylesheet" href="/assets/css/style.css" data-player-styles>' + fs.readFileSync(path.join(root, 'app/views/partials/styles.php'), 'utf8') +
  '<link rel="stylesheet" href="/assets/css/desktop.css" media="(min-width:768px)"><link rel="stylesheet" href="/assets/css/mobile.css" media="(max-width:767.98px)">' +
  ['player-extras', 'player-engine', 'player-motion', 'player-queue', 'player-experience', 'player', 'context-menu', 'navigation'].map(f => '<script defer src="/assets/js/' + f + '.js"></script>').join('') +
  '</head><body><div class="app-layout"><main><a href="/albums">Albums</a><form action="/logout" method="post"><button>Logout</button></form>' +
  [1, 2, 3].map(id => '<div class="song-row" data-song-id="' + id + '"><span class="song-title">QA ' + id +
    '</span><span class="song-artist">Fixture</span><button class="play-btn" data-src="/public/uploads/songs/' + id + '.wav">Play</button></div>').join('') +
  '</main></div>' + markup + '</body></html>';

function tone(hz) {
  const rate = 16000, count = rate * 36, b = Buffer.alloc(44 + 2 * count);
  b.write('RIFF'); b.writeUInt32LE(b.length - 8, 4); b.write('WAVEfmt ', 8);
  b.writeUInt32LE(16, 16); b.writeUInt16LE(1, 20); b.writeUInt16LE(1, 22);
  b.writeUInt32LE(rate, 24); b.writeUInt32LE(rate * 2, 28); b.writeUInt16LE(2, 32);
  b.writeUInt16LE(16, 34); b.write('data', 36); b.writeUInt32LE(count * 2, 40);
  if (hz) for (let i = 0; i < count; i++) b.writeInt16LE(Math.round(7600 * Math.sin(i * 2 * Math.PI * hz / rate) +
    3900 * Math.sin(i * 2 * Math.PI * 700 / rate) + 2300 * Math.sin(i * 2 * Math.PI * 3200 / rate)), 44 + i * 2);
  return b;
}
const tracks = [null, tone(110), tone(220), tone(0)];
const files = new Set(['style.css', 'desktop.css', 'mobile.css', 'player-extras.js', 'player-engine.js', 'player-motion.js',
  'player-queue.js', 'player-experience.js', 'player.js', 'context-menu.js', 'navigation.js']);
let origin, browser;
const server = createServer((req, res) => {
  const url = new URL(req.url, 'http://127.0.0.1');
  const send = (type, data) => res.writeHead(200, {'Content-Type': type}).end(data);
  if (url.pathname === '/' || url.pathname === '/albums') return send('text/html', html);
  if (qualityTest && url.pathname === '/songs/audio-quality') return send('application/json', JSON.stringify(qualityTest.metadata(url.searchParams.get('id'))));
  const name = path.posix.basename(url.pathname);
  if (url.pathname.startsWith('/assets/') && files.has(name)) {
    const src = baseline && ['player-motion.js', 'style.css'].includes(name)
      ? path.join(baseline, name === 'style.css' ? 'baseline.css' : 'baseline.js')
      : path.join(root, 'public', 'assets', name.endsWith('.js') ? 'js' : 'css', name);
    let data = fs.readFileSync(src, 'utf8');
    if (name === 'player-motion.js') {
      // Instruments only the local test response, not production code.
      data = data.replace('function render(now) {', 'function runRender(now) {')
        .replace('function refresh(unlock) {', `function render(now) {
          var before = qa.reads, begin = performance.now();
          runRender(now);
          qa.record(now, before !== qa.reads, performance.now() - begin, quality,
            typeof qualityStep === 'number' ? qualityStep : 0, canvas, geometry);
        }
        function refresh(unlock) {`);
    }
    return send(name.endsWith('.css') ? 'text/css' : 'application/javascript', data);
  }
  const id = Number(url.pathname.match(/\/([1-9])\.wav$/)?.[1]);
  if (id) {
    const b = qualityTest ? qualityTest.tracks[id] : tracks[id];
    if (!b) { res.writeHead(404).end(); return; }
    const range = req.headers.range, start = Number(range?.match(/bytes=(\d+)/)?.[1] || 0);
    res.writeHead(range ? 206 : 200, {
      'Content-Type': 'audio/wav', 'Accept-Ranges': 'bytes', 'Content-Length': b.length - start,
      ...(range ? {'Content-Range': 'bytes ' + start + '-' + (b.length - 1) + '/' + b.length} : {})
    }).end(b.subarray(start));
    return;
  }
  if (url.pathname === '/songs/lyrics') return send('application/json', JSON.stringify({lyrics: '[00:00] Fixture ' + url.searchParams.get('id')}));
  if (url.pathname.startsWith('/history/')) return send('application/json', '{"ok":true,"ticket":"qa","threshold":2}');
  res.writeHead(404).end();
});

async function session(width, reducedMotion = 'no-preference', init = null) {
  const mobile = width < 768;
  const ctx = await browser.newContext({
    viewport: {width, height: 840}, deviceScaleFactor: mobile ? 2 : 1.5,
    isMobile: mobile, hasTouch: mobile, reducedMotion
  });
  if (init) await ctx.addInitScript(init);
  await ctx.addInitScript(() => {
    window.BASE_URL = location.origin;
    window.CSRF_TOKEN = '';
    const qa = window.qa = {long: 0, samples: null, reads: 0, fft: 0, max: -Infinity,
      contexts: 0, analyzers: 0, inputs: 0, peak: 0};
    const AC = window.AudioContext, read = AnalyserNode.prototype.getFloatFrequencyData;
    const connect = AudioNode.prototype.connect, disconnect = AudioNode.prototype.disconnect;
    const edges = new WeakMap();
    window.AudioContext = class extends AC {
      constructor() { super(); qa.contexts++; }
      createAnalyser() { qa.analyzers++; return super.createAnalyser(); }
    };
    AnalyserNode.prototype.getFloatFrequencyData = function (data) {
      const before = performance.now(); read.call(this, data);
      qa.fftCost = performance.now() - before;
      qa.reads++; qa.fft = this.fftSize;
      if (!qa.samples) for (let i = 0; i < this.frequencyBinCount; i++) qa.max = Math.max(qa.max, data[i]);
    };
    AudioNode.prototype.connect = function (dest, ...rest) {
      const result = connect.call(this, dest, ...rest);
      if (dest instanceof AnalyserNode) {
        let set = edges.get(this);
        if (!set) { set = new Set(); edges.set(this, set); }
        if (!set.has(dest)) { set.add(dest); qa.peak = Math.max(qa.peak, ++qa.inputs); }
      }
      return result;
    };
    AudioNode.prototype.disconnect = function (dest, ...rest) {
      if (arguments.length) disconnect.call(this, dest, ...rest);
      else disconnect.call(this);
      const set = edges.get(this);
      if (!set) return;
      if (!arguments.length) { qa.inputs -= set.size; set.clear(); }
      else if (set.delete(dest)) qa.inputs--;
    };
    qa.record = (t, painted, work, tier, step, canvas, geometry) => {
      if (!qa.samples) return;
      qa.samples.push([t, painted, work, tier, step, painted ? qa.fftCost : 0]);
      if (canvas && geometry && !canvas.parentElement?.hidden) {
        const w = typeof geometry[0] === 'number' ? geometry[0] : geometry.width;
        qa.backing = [canvas.width, canvas.height, Number((canvas.width / w).toFixed(2))];
      } else qa.backing = null;
    };
    new PerformanceObserver(list => { qa.long += list.getEntries().length; }).observe({entryTypes: ['longtask']});
  });
  await ctx.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
  const p = await ctx.newPage();
  p.setDefaultTimeout(8000);
  await p.goto(origin);
  return [p, ctx];
}
const click = (p, selector) => p.locator(selector).evaluate(e => e.click());
const active = p => p.locator('#player-audio');
const scene = p => p.locator('#np-motion-stage canvas');
const ready = p => p.waitForFunction(() => !document.querySelector('#player-audio').paused && document.querySelector('#player-audio').readyState >= 3);
const play = (p, id) => p.locator('.song-row[data-song-id="' + id + '"] .play-btn').click();
const reads = p => p.evaluate(() => qa.reads);
async function openSettings(p) {
  await click(p, '#player-info');
  await click(p, '#np-settings-toggle');
  const detail = p.locator('details:has(#np-motion-preset)');
  if (!await detail.evaluate(e => e.open)) await detail.locator('summary').click();
}
async function preset(p, value) {
  await p.locator('#np-motion-preset').selectOption(value);
  const start = p.locator('#np-motion-start');
  if (await start.isVisible()) await start.click();
}
async function check(name, execute) { await execute(); console.log('PASS ' + name); }
async function measure(p, ms, width, presetName, requested) {
  await p.evaluate(() => { qa.samples = []; qa.long = 0; qa.backing = null; qa.start = performance.now(); });
  await p.waitForTimeout(ms);
  const result = await p.evaluate(() => {
    const now = performance.now(), rows = qa.samples;
    qa.samples = null;
    const frames = rows.filter(r => r[1]);
    const intervals = list => list.slice(1).map((r, i) => r[0] - list[i][0]);
    const stats = list => {
      list.sort((a, b) => a - b);
      const p = q => Number((list[Math.floor((list.length - 1) * q)] || 0).toFixed(2));
      return [p(.5), p(.95)];
    };
    const rates = [15, 30, 60], tierNames = ['battery', 'balanced', 'high'];
    const frequencies = {};
    for (const r of rows) frequencies[r[3]] = (frequencies[r[3]] || 0) + 1;
    const t = frames.at(-1)?.[3], target = rates[t] || 0;
    return {
      fps: Number((frames.length * 1000 / (now - qa.start)).toFixed(1)), target,
      tier: tierNames[t] || 'off', step: frames.at(-1)?.[4] || 0,
      changes: rows.slice(1).filter((r, i) => r[3] !== rows[i][3] || r[4] !== rows[i][4]).length,
      cpuMs: stats(frames.map(r => r[2])), fftMs: stats(frames.map(r => r[5])),
      intervalsMs: stats(intervals(frames)), rafMs: stats(intervals(rows)),
      expectedGap: Math.max(0, Math.round((now - qa.start) * target / 1000) - frames.length),
      backing: qa.backing, fft: qa.fft, long: qa.long, heap: performance.memory?.usedJSHeapSize,
      graph: [qa.contexts, qa.analyzers, qa.inputs, qa.peak]
    };
  });
  console.log('PROFILE ' + JSON.stringify({width, preset: presetName, requested, ...result}));
  return result;
}
async function bench() {
  for (const width of widths) {
    const [p, ctx] = await session(width);
    try {
      await play(p, 1); await ready(p); await openSettings(p);
      await click(p, '#btn-repeat'); await click(p, '#btn-repeat');
      await measure(p, 1200, width, 'off', 'off');
      for (const name of presets) for (const quality of qualities) {
        await preset(p, name);
        await p.locator('#np-motion-quality').selectOption(quality);
        await p.waitForTimeout(400);
        assert.ok((await measure(p, 1550, width, name, quality)).fps > 0);
      }
    } finally { await ctx.close(); }
  }
}
async function soak() {
  const [p, ctx] = await session(1440);
  try {
    await play(p, 1); await ready(p); await openSettings(p); await preset(p, 'ambient');
    await click(p, '#btn-repeat'); await click(p, '#btn-repeat');
    await p.waitForFunction(() => qa.reads > 5);
    const before = await p.evaluate(() => { gc(); return [performance.now(), performance.memory.usedJSHeapSize]; });
    for (let i = 0; i < 20; i++) {
      await preset(p, presets[i % 4]);
      const m = await measure(p, 30000, 1440, presets[i % 4], 'soak');
      assert.deepEqual(m.graph, [1, 1, 1, 1]);
      assert.equal(await active(p).evaluate(a => a.paused), false);
    }
    const after = await p.evaluate(() => { gc(); return [performance.now(), performance.memory.usedJSHeapSize]; });
    assert.ok(after[0] - before[0] >= 600000);
    console.log('SOAK ' + JSON.stringify({seconds: (after[0] - before[0]) / 1000, heapBefore: before[1], heapAfter: after[1]}));
  } finally { await ctx.close(); }
}
async function regress() {
  const [p, ctx] = await session(1440);
  const errors = [];
  p.on('pageerror', e => errors.push(e.message));
  try {
    await play(p, 1); await ready(p); await openSettings(p);
    await check('Off keeps native audio and no canvas/context', async () => {
      assert.equal(await scene(p).count(), 0);
      assert.deepEqual(await p.evaluate(() => [qa.contexts, qa.reads]), [0, 0]);
    });
    await check('Real FFT draws a nonblank moving frame', async () => {
      await preset(p, 'ambient'); await p.waitForFunction(() => qa.max > -45);
      const before = await scene(p).evaluate(c => c.toDataURL());
      await p.waitForTimeout(150);
      assert.ok(await scene(p).evaluate(c => c.getContext('2d').getImageData(0, 0, c.width, c.height).data.some((p, i) => i % 4 === 3 && p)));
      assert.ok(await scene(p).evaluate(c => c.toDataURL()) !== before);
    });
    await check('All presets reuse one audio graph', async () => {
      for (const name of ['liquid', 'spectrum', 'orb', 'ambient']) {
        await preset(p, name); await p.waitForTimeout(80);
        if (name === 'orb') assert.equal(await scene(p).isVisible(), false);
        else assert.equal(await scene(p).isVisible(), true);
      }
      assert.deepEqual(await p.evaluate(() => [qa.contexts, qa.analyzers, qa.inputs]), [1, 1, 1]);
    });
    await check('Auto reduces visual work before changing the FPS tier', async () => {
      await p.locator('#np-motion-quality').selectOption('auto');
      await p.evaluate(() => {
        const record = qa.record;
        qa.record = (...row) => {qa.level = row[3]; qa.step = row[4]; record(...row);};
        const read = AnalyserNode.prototype.getFloatFrequencyData;
        qa.restoreFFT = () => {AnalyserNode.prototype.getFloatFrequencyData = read;};
        AnalyserNode.prototype.getFloatFrequencyData = function (output) {
          read.call(this, output);
          const until = performance.now() + 14;
          while (performance.now() < until) {}
        };
      });
      try {
        await p.waitForFunction(() => qa.level > 0);
        const level = await p.evaluate(() => qa.level);
        await p.waitForFunction(() => qa.step >= 1);
        assert.equal(await p.evaluate(() => qa.level), level);
        assert.equal(await active(p).evaluate(a => a.paused), false);
      } finally { await p.evaluate(() => qa.restoreFFT()); }
    });
    await check('Manual tiers select their own FFT size, silence decays', async () => {
      for (const [level, fft] of [['high', 2048], ['balanced', 1024], ['battery', 512]]) {
        await p.locator('#np-motion-quality').selectOption(level);
        await p.waitForFunction(size => qa.fft === size, fft);
      }
      await p.evaluate(() => { qa.max = -Infinity; VibeboxPlayer.play({id: 3, src:'/public/uploads/songs/3.wav',title:'Silence'}); });
      await ready(p); await p.waitForTimeout(3700);
      const frame = await scene(p).evaluate(c => c.toDataURL());
      await p.waitForTimeout(280);
      assert.ok(await scene(p).evaluate(c => c.toDataURL()) === frame, 'stable silent frame');
      await p.evaluate(() => VibeboxPlayer.play({id: 1,src:'/public/uploads/songs/1.wav',title:'QA 1'})); await ready(p);
    });
    await check('Fullscreen retains controls; keyboard focus and EQ use same graph', async () => {
      await click(p, 'details:has(#np-eq) summary');
      await p.locator('#np-eq').check();
      await p.locator('#np-eq-preset').selectOption('Rock');
      await p.locator('#np-motion-fullscreen').press('Enter');
      await p.waitForFunction(() => document.fullscreenElement?.id === 'now-playing');
      assert.ok(await p.locator('#np-play').isVisible());
      await p.locator('#np-motion-fullscreen').click();
      await p.waitForFunction(() => !document.fullscreenElement);
      assert.equal(await p.evaluate(() => qa.contexts), 1);
    });
    await check('Pause, hidden tab and close stop and release as appropriate', async () => {
      await click(p, '#np-play'); const stop = await reads(p); await p.waitForTimeout(150);
      assert.equal(await reads(p), stop);
      await click(p, '#np-play'); await ready(p);
      await p.evaluate(() => { Object.defineProperty(document, 'hidden', {value:true,configurable:true}); document.dispatchEvent(new Event('visibilitychange')); });
      assert.equal(await scene(p).count(), 0);
      assert.equal(await p.evaluate(() => qa.inputs), 0);
      await p.evaluate(() => { delete document.hidden; document.dispatchEvent(new Event('visibilitychange')); });
      await scene(p).waitFor();
      await click(p, '#np-close'); assert.equal(await scene(p).count(), 0);
      await openSettings(p);
    });
    await check('Crossfade combines both sources, lyrics switch and Sleep stops audio', async () => {
      await p.locator('#np-crossfade').selectOption('5');
      await click(p, '#np-lyrics-btn');
      await active(p).evaluate(a => {a.currentTime = 30;});
      await p.waitForFunction(() => qa.inputs === 2);
      await p.waitForFunction(() => Number(VibeboxPlayer.getCurrentSong()?.id) === 2);
      await p.waitForFunction(() => qa.inputs === 1);
      await p.locator('#np-lyrics-content').getByText('Fixture 2').waitFor();
      await p.locator('#np-sleep').selectOption('5');
      await p.evaluate(() => {const t=Date.now();Date.now=()=>t+360000;document.dispatchEvent(new Event('visibilitychange'));});
      await p.waitForFunction(() => Array.from(document.querySelectorAll('audio')).every(a => a.paused));
    });
    await check('Soft navigation, reload and account preferences', async () => {
      await p.reload(); assert.equal(await active(p).evaluate(a => a.paused), true);
      await play(p, 1); await ready(p); await openSettings(p);
      assert.equal(await p.locator('#np-motion-preset').inputValue(), 'ambient');
      await click(p, '#np-close');
      await p.locator('a[href="/albums"]').click(); await p.waitForURL('**/albums');
      assert.equal(await active(p).evaluate(a => a.paused), false);
    });
    await check('Unsupported source still plays; logout detaches analyser', async () => {
      await p.evaluate(() => VibeboxPlayer.play({id:91, src:'/external/1.wav',title:'Fixture'})); await ready(p);
      await openSettings(p);
      await p.getByText('Visualizer unavailable for this audio source.').waitFor();
      const before = await reads(p); await p.waitForTimeout(180); assert.equal(await reads(p), before);
      await p.evaluate(() => VibeboxPlayer.play({id:1,src:'/public/uploads/songs/1.wav',title:'Fixture'})); await ready(p);
      await p.waitForFunction(() => qa.inputs === 1);
      await p.locator('form[action="/logout"]').evaluate(f => {f.addEventListener('submit', e => e.preventDefault(), {once:true});f.requestSubmit();});
      assert.deepEqual([await scene(p).count(), await p.evaluate(() => qa.inputs)], [0,0]);
    });
    assert.deepEqual(errors, []);
  } finally { await ctx.close(); }
  for (const width of [320, 390]) {
    const [m, c] = await session(width);
    try {
      await check('Mobile ' + width + 'px, light theme and backing cap', async () => {
        await play(m, 1); await ready(m); await openSettings(m); await preset(m, 'ambient');
        await m.evaluate(() => {document.documentElement.dataset.theme='light';});
        assert.ok(await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        await m.waitForFunction(() => qa.reads > 5);
        assert.ok(await scene(m).evaluate(canvas => canvas.width * canvas.height <= 1048576));
      });
      await check('Rotation resizes only on effective change', async () => {
        const size = await scene(m).evaluate(c => c.width + 'x' + c.height);
        await m.setViewportSize({width:840,height:width});
        await m.waitForFunction(s => {const c=document.querySelector('#np-motion-stage canvas');return c && c.width+'x'+c.height!==s;}, size);
        await m.setViewportSize({width,height:840});
        await m.waitForFunction(s => {const c=document.querySelector('#np-motion-stage canvas');return c && c.width+'x'+c.height===s;}, size);
      });
    } finally { await c.close(); }
  }
  const [m,c] = await session(390, 'reduce');
  try {
    await check('Reduced Motion uses a static scene without audio graph', async () => {
      await play(m,1);await ready(m);await openSettings(m);await preset(m,'ambient');
      await scene(m).waitFor();
      assert.deepEqual(await m.evaluate(()=>[qa.contexts,qa.reads]),[0,0]);
    });
  } finally { await c.close(); }
}
async function run() {
  if (qualityTest) qualityTest.prepare();
  await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
  origin = 'http://127.0.0.1:' + server.address().port;
  browser = await chromium.launch({executablePath: process.env.QA_CHROME || undefined, headless: true,
    args: ['--enable-precise-memory-info', '--js-flags=--expose-gc']});
  if (mode === 'bench') await bench();
  else if (mode === 'soak') await soak();
  else if (mode === 'experience') await require('./player-experience-browser.cjs')({session, play, ready, check, active, scene});
  else if (qualityTest) await qualityTest.run({session, play, ready, check});
  else await regress();
}
run().catch(e => {console.error(e.stack);process.exitCode=1;}).finally(async () => {
  if (browser) await browser.close();
  server.closeAllConnections();server.close();
  if (qualityTest) qualityTest.cleanup();
});
