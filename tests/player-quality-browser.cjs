const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const {spawnSync} = require('node:child_process');
const tracks = {};
let fixture, manifest;
const php = process.env.QA_PHP || 'php';

function wave(amplitude, impulse = false) {
  const rate = 48000, frames = rate * 36, b = Buffer.alloc(44 + 4 * frames);
  b.write('RIFF'); b.writeUInt32LE(b.length - 8, 4); b.write('WAVEfmt ', 8);
  b.writeUInt32LE(16, 16); b.writeUInt16LE(1, 20); b.writeUInt16LE(2, 22);
  b.writeUInt32LE(rate, 24); b.writeUInt32LE(rate * 4, 28); b.writeUInt16LE(4, 32);
  b.writeUInt16LE(16, 34); b.write('data', 36); b.writeUInt32LE(frames * 4, 40);
  for (let i = 0; i < frames; i++) {
    const a = Math.round(32767 * (impulse && i % rate === 0 ? .99 : amplitude * Math.sin(2 * Math.PI * 1000 * i / rate)));
    b.writeInt16LE(a, 44 + 4 * i); b.writeInt16LE(a, 46 + 4 * i);
  }
  return b;
}

function cli(args, code = 0) {
  const run = spawnSync(php, args, {encoding:'utf8'});
  assert.equal(run.status, code, run.stderr || run.error?.message);
  return run.stdout;
}

function metadata(id) {
  if (id === '7') return {status:'analyzed', source:'7.wav', integrated:'-30', truePeak:null};
  return {...JSON.parse(cli(['-r', 'require "core/AudioQuality.php"; echo json_encode(AudioQuality::lookup($argv[1],$argv[2],$argv[3]));',
    '--', id + '.wav', fixture, manifest])), source:id + '.wav'};
}

function prepare() {
  fixture = fs.mkdtempSync(path.join(os.tmpdir(),'vibebox-audio23-'));
  manifest = path.join(fixture, 'fixture.json');
  tracks[1] = wave(.55); tracks[2] = wave(.12); tracks[3] = wave(.02,true); tracks[4] = wave(0);
  tracks[5] = tracks[1]; tracks[6] = tracks[2]; tracks[7] = tracks[2];
  for (const id of [1,2,3,4,5]) fs.writeFileSync(path.join(fixture, id + '.wav'),tracks[id]);
  fs.writeFileSync(path.join(fixture,'broken.mp3'),'invalid audio');
  const args = ['app/tools/analyze_audio.php','--dir='+fixture,'--manifest='+manifest];
  assert.deepEqual(JSON.parse(cli([...args,'--limit=10'],1)), {analyzed:5,failed:1,unsupported:0,unchanged:0});
  assert.deepEqual(JSON.parse(cli([...args,'--limit=10'])), {analyzed:0,failed:0,unsupported:0,unchanged:6});
  const tagged = path.join(fixture,'tagged.mp3');
  const mux = spawnSync('ffmpeg',['-hide_banner','-loglevel','error','-i',path.join(fixture,'2.wav'),'-t','1',
    '-metadata','REPLAYGAIN_TRACK_GAIN=+2.50 dB','-metadata','REPLAYGAIN_TRACK_PEAK=0.42',
    '-metadata','REPLAYGAIN_REFERENCE_LOUDNESS=-18 LUFS',tagged]);
  assert.equal(mux.status,0);
  assert.deepEqual(JSON.parse(cli([...args,'--track=tagged.mp3'])), {analyzed:1,failed:0,unsupported:0,unchanged:0});
  const entries = JSON.parse(fs.readFileSync(manifest,'utf8')).tracks;
  assert.deepEqual(entries['tagged.mp3'].replayGain,{gain:2.5,samplePeak:.42,reference:-18});
  assert.equal(entries['broken.mp3'].status,'failed');
  assert.equal(entries['4.wav'].integrated,undefined);
  assert.equal(entries['4.wav'].truePeak,undefined);
  assert.ok(entries['1.wav'].integrated - entries['2.wav'].integrated > 12);
  assert.ok(entries['3.wav'].truePeak > -2);
  assert.equal(entries['1.wav'].duration,36);
  assert.equal(entries['1.wav'].bitrate,1536000);
  assert.equal(entries['1.wav'].sampleRate,48000);
  assert.equal(entries['1.wav'].channels,2);
  fs.writeFileSync(path.join(fixture,'5.wav'), Buffer.concat([tracks[5],Buffer.alloc(1)]));
  assert.equal(metadata('5').status,'stale');
  assert.equal(metadata('6').status,'pending');
  assert.ok(fs.readFileSync(path.join(fixture,'1.wav')).equals(tracks[1]));
  console.log('PASS FFmpeg/FFprobe PCM measurement, ReplayGain tags, silence, corrupt input, skip and stale detection');
}

function installMeter() {
  const connect = AudioNode.prototype.connect;
  const meters = new WeakMap();
  window.outputSamples = [];
  AudioNode.prototype.connect = function (destination, ...rest) {
    const result = connect.call(this,destination,...rest);
    if (!(destination instanceof AudioDestinationNode) || this instanceof ScriptProcessorNode) return result;
    let meter = meters.get(destination);
    if (!meter) {
      meter = this.context.createScriptProcessor(1024,2,2);
      meters.set(destination,meter);
      connect.call(meter,destination);
      meter.onaudioprocess = (e) => {
        const channel = e.inputBuffer.getChannelData(0);
        let squares = 0, peak = 0;
        for (const value of channel) { squares += value * value; peak = Math.max(peak,Math.abs(value)); }
        outputSamples.push([Math.sqrt(squares/channel.length),peak]);
        if (outputSamples.length > 400) outputSamples.shift();
      };
    }
    connect.call(this,meter,...rest);
    return result;
  };
}

async function run({session, play, ready, check}) {
  const [p, ctx] = await session(1440, 'no-preference', installMeter);
  const errors = [];
  p.on('pageerror', e => errors.push(e.message));
  const track = id => ({id,src:'/public/uploads/songs/'+id+'.wav',title:'QA '+id,artist:'Fixture'});
  const choose = id => p.evaluate(track => VibeboxPlayer.play(track),track(id));
  const normalization = p.locator('#np-normalization');
  const status = text => p.locator('#np-normalization-status').getByText(text);
  async function measure() {
    await p.evaluate(() => {outputSamples.length = 0;});
    await p.waitForFunction(() => outputSamples.length >= 12);
    return p.evaluate(() => {
      const rms = outputSamples.slice(-10).map(row => row[0]).sort((a,b)=>a-b)[5];
      return {db:20*Math.log10(rms),peak:Math.max(...outputSamples.slice(-10).map(row=>row[1]))};
    });
  }
  try {
    await play(p,1); await ready(p);
    await p.locator('#player-info').press('Enter');
    await p.locator('#np-settings-toggle').click();
    await p.locator('details:has(#np-normalization) summary').click();
    await p.waitForFunction(() => document.querySelector('#np-quality-info').textContent.includes('LUFS'));
    await check('Measured master PCM equalizes loud and quiet tracks with one AudioContext',async()=>{
      assert.equal(await normalization.inputValue(),'off');
      await normalization.selectOption('normal');
      await status(/Track gain:/).waitFor();
      await p.waitForTimeout(350);
      const loud = await measure();
      await choose(2); await ready(p);
      await status(/Track gain: \+/).waitFor();
      await p.waitForTimeout(350);
      const quiet = await measure();
      assert.ok(Math.abs(loud.db - quiet.db) < .4, JSON.stringify({loud,quiet}));
      assert.equal(await p.evaluate(()=>qa.contexts),1);
      await normalization.selectOption('off');
      await p.waitForTimeout(330);
      const raw = await measure();
      const expected = -14 - metadata('2').integrated;
      assert.ok(Math.abs(quiet.db - raw.db - expected) < .35, JSON.stringify({quiet,raw,expected}));
      await normalization.selectOption('normal');
      await p.waitForTimeout(330);
      assert.ok(Math.abs((await measure()).db - quiet.db) < .3);
      await normalization.selectOption('quiet'); await p.waitForTimeout(330);
      assert.ok(Math.abs((await measure()).db - quiet.db + 4) < .3);
      await normalization.selectOption('loud'); await p.waitForTimeout(330);
      assert.ok(Math.abs((await measure()).db - quiet.db - 3) < .3);
      await normalization.selectOption('normal');
      console.log('PCM_PROFILE '+JSON.stringify({loud,quiet,raw}));
    });
    await check('High true peak is capped; silence, stale, invalid and missing measurements bypass',async()=>{
      await choose(3); await ready(p);
      await status(/Track gain: -/).waitFor();
      await p.waitForTimeout(330);
      await p.evaluate(()=>{outputSamples.length=0;});
      await p.waitForFunction(()=>outputSamples.length > 60);
      const peak = await p.evaluate(()=> Math.max(...outputSamples.map(s=>s[1])));
      assert.ok(peak > .55 && peak < .83, String(peak));
      await choose(4); await ready(p);
      await status(/no usable/).waitFor();
      // ScriptProcessor callbacks can arrive late from the prior track. Wait for
      // media playback to move past its buffered callback window, not a loose peak tolerance.
      await p.waitForFunction(() => document.querySelector('#player-audio').currentTime >= .5);
      assert.equal((await measure()).peak,0);
      await choose(5); await ready(p);
      await status(/outdated/).waitFor();
      await choose(6); await ready(p);
      await status(/not analyzed/).waitFor();
      await choose(7); await ready(p);
      await status(/no usable/).waitFor();
      console.log('TRUE_PEAK_PROFILE '+JSON.stringify({peak,db:20*Math.log10(peak)}));
    });
    await check('Gapless handoff preserves staged track gain',async()=>{
      await choose(1); await ready(p);
      await p.locator('#np-gapless').check();
      await p.evaluate(s=>VibeboxPlayer.addToQueue(s,true),track(2));
      await p.locator('#player-audio').evaluate(a=>{a.currentTime=34;});
      await p.waitForFunction(()=>Array.from(document.querySelectorAll('audio')).some(a=>!a.id && a.readyState>=2 && a.src.endsWith('/2.wav')));
      const incoming = await p.locator('audio:not([id])').elementHandle();
      await p.waitForFunction(()=>VibeboxPlayer.getCurrentSong()?.id===2);
      assert.equal(await incoming.evaluate(a=>a.id),'player-audio');
      assert.ok(Math.abs((await measure()).db + 17) < .4);
      await p.locator('#np-gapless').uncheck();
    });
    await check('Two-deck crossfade with EQ stays below full scale; mute stays at zero',async()=>{
      await choose(1); await ready(p);
      await status(/Track gain/).waitFor();
      await p.locator('#np-eq').check();
      await p.locator('#np-eq-preset').selectOption('Rock');
      await p.locator('#np-crossfade').selectOption('4');
      await p.evaluate(s=>VibeboxPlayer.addToQueue(s,true),track(2));
      await p.locator('#player-audio').evaluate(a=>{a.currentTime=31;});
      await p.waitForFunction(()=>Array.from(document.querySelectorAll('audio')).filter(a=>!a.paused).length===2);
      await p.evaluate(()=>{outputSamples.length=0;});
      await p.waitForFunction(()=>VibeboxPlayer.getCurrentSong()?.id===2);
      const peak = await p.evaluate(()=>Math.max(...outputSamples.map(s=>s[1])));
      assert.ok(peak > 0.02 && peak <= 0.80, String(peak));
      await p.locator('#np-settings-toggle').click();
      await p.locator('#np-volume-slider').press('Home');
      await p.waitForTimeout(160);
      assert.ok((await measure()).peak < 1e-8, 'below -160 dBFS after EQ tail decays');
      console.log('FADE_PROFILE '+JSON.stringify({peak,muted:0}));
    });
    assert.deepEqual(errors,[]);
  } finally {await ctx.close();}
  const [native, nativeContext] = await session(1440, 'no-preference', () => {
    // Simulate a browser where graph creation fails without changing the fixture audio.
    window.AudioContext = new Proxy(window.AudioContext, {construct() { throw new Error('Web Audio disabled'); }});
  });
  try {
    await check('Web Audio failure leaves native audio running without reload',async()=>{
      await play(native,1); await ready(native);
      await native.locator('#player-info').press('Enter');
      await native.locator('#np-settings-toggle').click();
      await native.locator('details:has(#np-normalization) summary').click();
      await native.locator('#np-normalization').selectOption('loud');
      await native.locator('#np-normalization-status').getByText(/Web Audio unavailable/).waitFor();
      const time = await native.locator('#player-audio').evaluate(a=>a.currentTime);
      await native.waitForFunction(t=>document.querySelector('#player-audio').currentTime > t + .2,time);
      assert.equal(await native.evaluate(()=>document.querySelectorAll('audio').length),1);
    });
  } finally {await nativeContext.close();}
}

function cleanup() {
  if (fixture && path.dirname(fixture) === os.tmpdir() && path.basename(fixture).startsWith('vibebox-audio23-')) {
    fs.rmSync(fixture,{recursive:true,force:true});
  }
}

module.exports = {prepare,cleanup,metadata,tracks,run};
