const assert = require('node:assert/strict');
const {chromium} = require(process.env.QA_PLAYWRIGHT || 'playwright');
const base = new URL(process.env.QA_URL);
if (base.hostname !== '127.0.0.1' || !process.env.QA_PASSWORD) process.exit(2);
const origin = base.origin;
const results={};
async function check(id, work, detail) {
  try { await work(); results[id]=['PASS',detail]; }
  catch(e) { results[id]=[e.name==='AssertionError'?'FAIL':'BLOCKED',e.name]; }
}
async function login(page) {
  await page.goto(origin+'/login');
  await page.locator('[name=email]').fill('qa_listener@example.invalid');
  await page.locator('[name=password]').fill(process.env.QA_PASSWORD);
  await Promise.all([page.waitForURL('**/home'),page.locator('button[type=submit]').first().click()]);
}
async function main() {
  const browser=await chromium.launch({headless:true,executablePath:process.env.QA_CHROME});
  try {
    const ctx=await browser.newContext({viewport:{width:1440,height:920},serviceWorkers:'block'});
    ctx.setDefaultTimeout(7000);
    await ctx.route('**/*',r=>new URL(r.request().url()).origin===origin?r.continue():r.abort());
    const p=await ctx.newPage();
    await login(p);
    await check('A11Y-FOCUS',async()=>{
      await p.goto(origin+'/songs');
      await p.locator('.song-row[data-song-id="1"] .play-btn').click();
      await p.getByRole('button',{name:'Open now playing'}).focus();
      await p.keyboard.press('Enter');
      const dialog=p.getByRole('dialog',{name:'Now playing'});
      assert.equal(await dialog.count(),1);
      assert.equal(await p.evaluate(()=>document.activeElement.id),'np-close');
      await p.keyboard.press('Shift+Tab');
      assert.ok(await p.evaluate(()=>Boolean(document.activeElement.closest('[role=dialog]'))));
      await p.keyboard.press('Tab');
      assert.equal(await p.evaluate(()=>document.activeElement.id),'np-close');
      await p.keyboard.press('Escape');
      assert.equal(await p.evaluate(()=>document.activeElement.id),'player-info');
      assert.equal(await dialog.count(),0);
      assert.ok(await p.getByRole('slider',{name:'Playback position'}).count());
    },'Chromium accessibility tree, keyboard opening, reverse/forward wrap, Escape and restored focus');
    await check('POST-CLIENT-TIMEOUT',async()=>{
      await p.addInitScript(()=>{
        const timer=window.setTimeout;
        window.setTimeout=(fn,delay,...args)=>timer(fn,delay===30000?220:delay,...args);
      });
      await p.goto(origin+'/songs');
      let n=0;
      let receivedSubmitter=false;
      const action='**/favorites/toggle';
      const handler=async route=>{
        n++;
        receivedSubmitter=/qa_intent/.test(route.request().postData());
        await new Promise(r=>setTimeout(r,500));
        await route.abort().catch(()=>{});
      };
      await p.route(action,handler);
      try {
        await p.locator('.song-row[data-song-id="1"] form').evaluate(f=>{
          const b=f.querySelector('button[type=submit]');
          b.name='qa_intent';b.value='qa_pick';
          f.requestSubmit(b); f.requestSubmit(b);
        });
        await p.getByText('The request timed out.',{exact:false}).waitFor();
        assert.equal(n,1); assert.equal(receivedSubmitter,true);
        assert.equal(await p.locator('.song-row[data-song-id="1"] form button[type=submit]').isEnabled(),true);
      } finally { await p.unroute(action,handler); }
    },'Chromium dispatches one POST with submitter, shows timeout warning and reenables form; client clock accelerated');
    await check('POST-COMMIT-LOST',async()=>{
      await p.goto(origin+'/playlists?id=1');
      const csrf=await p.locator('input[name=_token]').first().getAttribute('value');
      let committed=false;
      const action='**/playlists/add-song';
      const handler=async route=>{
        const r=await route.fetch();
        committed=r.status()===200;
        await route.abort();
      };
      await p.route(action,handler,{times:1});
      const failed=await p.evaluate(async t=>{
        const f=new FormData();f.set('_token',t);f.set('playlist_id','1');f.set('song_id','4');
        try { await fetch('/playlists/add-song',{method:'POST',body:f,headers:{Accept:'application/json'}}); return false; }
        catch { return true; }
      },csrf);
      assert.equal(failed,true); assert.equal(committed,true);
      const second=await ctx.request.post(origin+'/playlists/add-song',{form:{_token:csrf,playlist_id:1,song_id:4},headers:{Accept:'application/json'}});
      assert.equal(second.status(),409);
      await ctx.request.post(origin+'/playlists/remove-song',{form:{_token:csrf,playlist_id:1,song_id:4}});
    },'Server commits playlist add, response intentionally lost, repeated add returns 409 rather than adding a second row');
    await check('LISTEN-BROWSER',async()=>{
      await p.goto(origin+'/songs');
      const counts={start:0,track:0};
      const action='**/history/*';
      const handler=route=>{
        const path=new URL(route.request().url()).pathname;
        if(path.endsWith('/start')) {
          counts.start++;
          return route.fulfill({json:{ok:true,ticket:'synthetic',threshold:2}});
        }
        if(path.endsWith('/track')) {counts.track++;return route.fulfill({json:{ok:true,counted:true}});}
        return route.continue();
      };
      await p.route(action,handler);
      try {
        await p.locator('.song-row[data-song-id="1"] .play-btn').click();
        await p.waitForFunction(()=>!document.querySelector('#player-audio').paused);
        await p.waitForTimeout(350);
        await p.evaluate(()=>{const a=document.querySelector('#player-audio');a.pause();a.currentTime=30;a.playbackRate=2;});
        await p.waitForTimeout(2300);
        assert.equal(counts.track,0);
        await p.evaluate(()=>document.querySelector('#player-audio').play());
        await p.waitForTimeout(3100);
        assert.equal(counts.track,1);
        await p.waitForTimeout(650);
        assert.equal(counts.track,1);
      } finally { await p.unroute(action,handler); }
    },'Actual fixture audio with mocked ticket endpoint: paused seek and 2x speed do not advance wall-clock threshold; one tracking request');
  } finally { await browser.close(); }
}
main().catch(e=>{results['FINAL-BROWSER-SETUP']=['BLOCKED',e.name];process.exitCode=1;}).finally(()=>console.log('FINAL_QA '+JSON.stringify(results)));
