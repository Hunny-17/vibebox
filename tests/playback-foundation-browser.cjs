const assert = require('node:assert/strict');
const fs = require('node:fs');
const {chromium} = require(process.env.QA_PLAYWRIGHT || 'playwright');
const base = new URL(process.env.QA_URL);
if (base.hostname !== '127.0.0.1' || !process.env.QA_PASSWORD) throw new Error('Disposable fixture required');
const url = p => new URL(p,base).href;

async function main() {
  const b = await chromium.launch({headless:true,executablePath:process.env.QA_CHROME});
  const c = await b.newContext({timezoneId:'UTC', serviceWorkers:'block'});
  c.setDefaultTimeout(10000);
  await c.route('**/*',r=> new URL(r.request().url()).origin === base.origin ? r.continue() : r.abort());
  const wave = fs.readFileSync(process.env.QA_WAV);
  await c.route('**/public/uploads/songs/*.wav*', route => {
    const start = Number(route.request().headers().range?.match(/^bytes=(\d+)-/)?.[1] || 0);
    return route.fulfill({status:206, headers:{'content-type':'audio/wav','accept-ranges':'bytes',
      'content-range':'bytes '+start+'-'+(wave.length-1)+'/'+wave.length}, body:wave.subarray(start)});
  });
  const p = await c.newPage(), errors = [], events = [];
  p.on('pageerror',e=>errors.push({name:e.name,message:e.message,frame:e.stack?.split('\n')[1]?.trim()}));
  async function login(user) {
    await p.goto(url('/login')); await p.locator('[name=email]').fill(user+'@example.invalid');
    await p.locator('[name=password]').fill(process.env.QA_PASSWORD);
    await Promise.all([p.waitForURL('**/home'), p.locator('button[type=submit]').first().click()]);
  }
  const endpoint = '**/listening/batch';
  const audio = p.locator('#player-audio');
  async function progress(wait) {
    const mark = await audio.evaluate(a=>a.currentTime);
    await p.waitForFunction(({mark,wait})=>document.querySelector('#player-audio').currentTime > mark + wait,{mark,wait});
  }
  async function waitBatch() {
    const res = await p.waitForResponse(r=>r.url()===url('/listening/batch'));
    assert.equal(res.status(),200);
    assert.ok((await res.json()).results.every(x=>x==='ok'||x==='duplicate'));
  }
  async function transport(action) {
    await Promise.all([waitBatch(), action()]);
  }
  try {
    assert.equal((await c.request.get(url('/listening/consent'),{maxRedirects:0})).status(),302);
    await login('qa_listener');
    assert.deepEqual(await (await c.request.get(url('/listening/consent'))).json(),{enabled:false});
    await p.goto(url('/listening/privacy'));
    await p.getByRole('checkbox',{name:'Save playback sessions'}).check();
    await p.getByRole('checkbox',{name:'Save resume positions'}).check();
    await p.getByRole('button',{name:'Save preferences'}).click();
    await p.getByRole('status').getByText('Listening privacy updated.').waitFor();
    await c.route(endpoint,route=> {
      const payload = route.request().postDataJSON();
      events.push(...payload.events);
      return route.fallback();
    });
    await p.goto(url('/songs'));
    await p.locator('.song-row[data-song-id="1"] .play-btn').click();
    await progress(2);
    await audio.evaluate(a=>{a.currentTime=12;});
    await p.waitForFunction(()=>document.querySelector('#player-audio').currentTime>=12);
    await progress(1.5);
    await transport(()=>p.evaluate(()=>VibeboxPlayer.toggle()));
    await p.waitForTimeout(750);
    await p.evaluate(()=>VibeboxPlayer.toggle());
    await progress(1.5);
    await audio.evaluate(a=>{a.currentTime=8;});
    await p.waitForFunction(()=>document.querySelector('#player-audio').currentTime>=8);
    await progress(1.5);
    await transport(()=>p.evaluate(()=>VibeboxPlayer.toggle()));
    assert.equal(new Set(events.map(e=>e.id)).size,1);
    const total = events.reduce((sum,e)=>sum+e.end-e.start,0);
    assert.ok(total>=2800 && total<8500, String(total));
    assert.ok(events.every(e=>e.content <= (e.end-e.start) * 1.3 +150));
    console.log('PASS Playback progress excludes pause and seek forward/backward; batched wall time is bounded');
    const insights = await p.goto(url('/listening?range=all&tz=UTC'));
    assert.equal(insights.status(),200);
    const resume = p.locator('[data-resume-play]');
    await resume.waitFor();
    assert.equal(await audio.evaluate(a=>a.paused),true);
    const before = await p.evaluate(()=>VibeboxPlayer.getQueue().length);
    await resume.click();
    await p.waitForFunction(()=>document.querySelector('#player-audio').currentTime>=9);
    assert.equal(await p.evaluate(()=>VibeboxPlayer.getQueue().length),before);
    console.log('PASS Continue Listening requires a click and leaves queue intact');
    // Lose a request while its sequence is pending, then resume and retry.
    await progress(1);
    let blocked = false;
    const failOnce = route => {
      if (!blocked) { blocked = true; return route.abort('failed'); }
      return route.fallback();
    };
    await p.route(endpoint,failOnce);
    const failed = p.waitForEvent('requestfailed', {predicate:r=>r.url()===url('/listening/batch')});
    await p.evaluate(()=>VibeboxPlayer.toggle());
    await failed;
    await p.unroute(endpoint,failOnce);
    await p.evaluate(()=>VibeboxPlayer.toggle());
    await progress(1);
    await transport(()=>p.evaluate(()=>VibeboxPlayer.toggle()));
    assert.equal(blocked,true);
    console.log('PASS Interrupted batch retries without stopping audio or losing sequence');
    await p.evaluate(() => { VibeboxPlayer.clearQueue(); });
    await p.locator('#player-info').press('Enter');
    await p.locator('#np-settings-toggle').click();
    await p.locator('details:has(#np-crossfade) summary').click();
    await p.locator('#np-crossfade').selectOption('4');
    await p.locator('#np-close').click();
    await p.evaluate(() => {
      VibeboxPlayer.addToQueue({id:2,src:BASE_URL+'/public/uploads/songs/fixture2.wav',title:'Audit Track 2'},true);
      VibeboxPlayer.toggle();
    });
    await audio.evaluate(a=>{a.currentTime=54;});
    await p.waitForFunction(()=>Array.from(document.querySelectorAll('audio')).filter(a=>!a.paused).length===2);
    await p.waitForFunction(()=>Number(VibeboxPlayer.getCurrentSong()?.id)===2);
    await progress(.8);
    await transport(()=>p.evaluate(()=>VibeboxPlayer.toggle()));
    const overlap = events.some(a=>a.song===1 && events.some(b=>b.song===2 && a.start < b.end && b.start < a.end));
    assert.equal(overlap,true);
    assert.ok(events.some(e=>e.song===2 && e.source===1));
    console.log('PASS Crossfade emits distinct overlapping deck IDs and keeps queue source');
    const token = await p.evaluate(()=>CSRF_TOKEN);
    const grant = await (await c.request.get(url('/listening/consent'))).json();
    let r = await c.request.post(url('/listening/batch'),{data:{grant:grant.token,events:[events[0]]}});
    assert.equal(r.status(),403);
    r = await c.request.post(url('/listening/batch'),{headers:{'X-CSRF-Token':token},data:{grant:'invalid',events:[events[0]]}});
    assert.equal(r.status(),409);
    r = await c.request.post(url('/listening/batch'),{headers:{'X-CSRF-Token':token},data:{grant:grant.token,events:[{...events[0],content:999999}]}});
    assert.equal(r.status(),422);
    console.log('PASS Batch CSRF, invalid grant and forged duration');
    await c.request.post(url('/history/clear'),{form:{_token:token}});
    await p.goto(url('/listening?range=all&tz=UTC'));
    assert.equal(await p.locator('[data-resume-play]').count(),0);
    assert.equal(await p.locator('[data-playback-summary]').count(),0);
    r = await c.request.post(url('/listening/batch'),{headers:{'X-CSRF-Token':token},data:{grant:grant.token,events:[events[0]]}});
    assert.equal(r.status(),409);
    await c.request.post(url('/logout'),{form:{_token:token}});
    await login('qa_member');
    const memberToken = await p.evaluate(()=>CSRF_TOKEN);
    r = await c.request.post(url('/listening/batch'),{headers:{'X-CSRF-Token':memberToken},data:{grant:grant.token,events:[events[0]]}});
    assert.equal(r.status(),409);
    await p.goto(url('/listening?range=all&tz=UTC'));
    assert.equal(await p.locator('[data-resume-play]').count(),0);
    assert.deepEqual(errors,[]);
    console.log('PASS History clear revokes pending grants and logout/account switch cannot reuse records');
  } finally {await b.close();}
}
main().catch(error=>{console.error(error.stack);process.exitCode=1;});
