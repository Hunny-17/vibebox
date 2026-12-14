// Run only against a disposable fixture server on loopback.
const { chromium } = require(process.env.QA_PLAYWRIGHT || 'playwright');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const base = new URL(process.env.QA_URL);
if (base.hostname !== '127.0.0.1' || !process.env.QA_PASSWORD) throw new Error('Isolated fixtures required');
const url = base.origin;
const pause = ms => new Promise(resolve => setTimeout(resolve, ms));
const results = {};
const print = (id, status, detail) => { results[id] = [status, detail]; };
async function check(id, fn) {
  try { await fn(); print(id, 'PASS', 'Isolated Chromium/HTTP assertion passed'); }
  catch (e) { print(id, e.name === 'AssertionError' ? 'FAIL' : 'BLOCKED', e.name); }
}
async function view(page, path) {
  const response = await page.goto(url + path);
  assert.equal(response.status(), 200);
  assert.equal(new URL(page.url()).pathname, path.split('?')[0]);
  assert.ok(await page.locator('main').count());
}
async function login(page, name, remember = false) {
  await page.goto(url + '/login');
  await page.locator('[name=email]').fill(name+'@example.invalid');
  await page.locator('[name=password]').fill(process.env.QA_PASSWORD);
  if (remember) await page.locator('[name=remember]').check();
  await Promise.all([page.waitForURL('**/home'), page.locator('button[type=submit]').first().click()]);
}
async function post(ctx,page,path,data) {
  const csrf = await page.locator('input[name=_token]').first().getAttribute('value');
  return ctx.request.post(url+path,{form:{...data,_token:csrf}});
}
async function track(page,id) {
  await page.locator('.song-row[data-song-id="'+id+'"] .play-btn').click();
  await page.waitForFunction(id => Number(VibeboxPlayer.getCurrentSong()?.id) === id, id);
}
async function id(page) { return page.evaluate(() => Number(VibeboxPlayer.getCurrentSong()?.id)); }
(async()=>{
  const browser = await chromium.launch({ executablePath:process.env.QA_CHROME, headless:true });
  async function context(options={}) {
    const ctx=await browser.newContext(options);
    ctx.setDefaultTimeout(5000);
    await ctx.route('**/*', r=>new URL(r.request().url()).origin===url?r.continue():r.abort());
    return ctx;
  }
  try {
    const desktop=await context({viewport:{width:1440,height:900}}), mobile=await context({viewport:{width:390,height:844},isMobile:true,hasTouch:true});
    const admin=await context(), secondary=await context();
    const d=await desktop.newPage(), m=await mobile.newPage(), a=await admin.newPage(), s=await secondary.newPage();
    const pageErrors=new Set(), httpErrors=new Set();
    for (const p of [d,m,a,s]) {
      p.on('pageerror',e=>pageErrors.add(e.name));
      p.on('response',r=>{const u=new URL(r.url());if(u.origin===url && r.status()>=400)httpErrors.add(r.status()+' '+u.pathname);});
    }
    await check('E2E-PUBLIC',async()=>{await view(d,'/');await d.goto(url+'/admin'); assert.ok(d.url().endsWith('/login'));});
    await login(d,'qa_listener'); await login(m,'qa_listener'); await login(a,'qa_manager'); await login(s,'qa_second',true);
    print('E2E-LOGIN','PASS','Four isolated browser contexts');
    await check('E2E-ROLE',async()=>{await d.goto(url+'/admin');assert.ok(d.url().endsWith('/songs'));});
    for(const p of ['/home','/songs','/albums?id=1','/artists','/artists/view?name=Audit%20Artist','/charts','/favorites','/history','/playlists?id=1','/profile']) {
      await check('E2E-VIEW '+p.split('?')[0],()=>view(d,p));
    }
    for(const p of ['/admin','/admin/songs','/admin/users','/admin/albums','/admin/uploads','/admin/health','/songs/upload']) {
      await check('E2E-ADMIN '+p,()=>view(a,p));
    }
    await check('ART-UNICODE',async()=>{
      await view(d,'/artists'); await d.getByRole('link',{name:/Nghệ Sĩ O'Neil/}).click();
      assert.equal(await d.locator('h1').textContent(),"Nghệ Sĩ O'Neil & Friends");
      assert.ok(await d.getByText('1:00:05 total duration').isVisible());
      await d.goto(url+'/artists/view?name=Missing');
      assert.ok(d.url().endsWith('/artists'));
      for(const path of ['/songs','/albums?id=1','/charts']){
        await view(d,path);
        assert.ok(await d.locator('main a[href*="/artists/view?name="]').count());
      }
    });
    await check('E2E-SEARCH',async()=>{
      const r=await desktop.request.get(url+'/songs/search-json?q=Audit'); assert.equal((await r.json()).results.length,4);
    });
    await check('E2E-RANGE',async()=>{
      const r=await desktop.request.get(url+'/songs/download?id=1',{headers:{Range:'bytes=0-99'}});
      assert.equal(r.status(),206); assert.equal((await r.body()).length,100);
    });
    await check('E2E-RANGE-CLAMP',async()=>{
      const r=await desktop.request.get(url+'/songs/download?id=1',{headers:{Range:'bytes=0-999999'}});
      assert.equal(r.status(),206); assert.equal((await r.body()).length,960044);
      const suffix=await desktop.request.get(url+'/songs/download?id=1',{headers:{Range:'bytes=-90'}});
      assert.equal(suffix.status(),206);assert.equal((await suffix.body()).length,90);
    });
    await check('E2E-API-GUEST',async()=>{const r=await desktop.request.get(url+'/api/v1/me');assert.equal(r.status(),401);assert.equal((await r.json()).error.code,'missing_token');});
    await check('E2E-PLAYER-END',async()=>{
      await view(d,'/playlists?id=1');await track(d,3);
      await d.waitForFunction(()=>!document.querySelector('#player-audio').paused);
      await d.locator('#btn-next').click();
      assert.equal(await id(d),3); assert.ok(await d.locator('#pause-icon').isVisible());
    });
    await check('E2E-VOLUME',async()=>{
      await d.evaluate(()=>localStorage.setItem('vibebox-volume','0'));await d.reload();
      assert.equal(await d.locator('#player-audio').evaluate(a=>a.volume),0);
    });
    await check('E2E-QUEUE-REMOVE',async()=>{
      await view(d,'/playlists?id=1'); await track(d,1);
      await d.evaluate(()=>VibeboxPlayer.clearQueue());
      for(const i of [2,3]) await d.locator('.song-row[data-song-id="'+i+'"] [data-queue-add]').evaluate(el=>el.click());
      assert.equal(await d.evaluate(()=>VibeboxPlayer.getQueue().length),2);
      await d.locator('.queue-item-remove path').first().evaluate(el=>el.dispatchEvent(new MouseEvent('click',{bubbles:true})));
      assert.equal(await id(d),1); assert.equal(await d.evaluate(()=>VibeboxPlayer.getQueue().length),1);
    });
    await check('PLAYLIST-JSON',async()=>{
      await view(d,'/playlists?id=1');
      const csrf=await d.locator('input[name=_token]').first().getAttribute('value');
      const add=song_id=>desktop.request.post(url+'/playlists/add-song',{
        form:{_token:csrf,playlist_id:1,song_id},headers:{Accept:'application/json'}
      });
      const added=await add(4); assert.equal(added.status(),200); assert.equal((await added.json()).ok,true);
      const duplicate=await add(4); assert.equal(duplicate.status(),409); assert.ok((await duplicate.json()).error);
      await post(desktop,d,'/playlists/remove-song',{playlist_id:1,song_id:4});
    });
    await check('E2E-SHUFFLE',async()=>{
      await view(d,'/playlists?id=1');
      await d.evaluate(()=>{VibeboxPlayer.clearQueue();localStorage.setItem('vibebox-shuffle','true');});
      await d.reload();await track(d,1);
      const ids=[1];
      for(let i=0;i<3;i++){await d.locator('#btn-next').click();ids.push(await id(d));}
      assert.equal(new Set(ids.slice(0,3)).size,3); assert.equal(ids[2],ids[3]);
    });
    await check('E2E-QUEUE-CONTEXT',async()=>{
      await d.evaluate(()=>localStorage.setItem('vibebox-shuffle','false'));
      await d.reload();await track(d,1);
      await d.evaluate(()=>{VibeboxPlayer.clearQueue();VibeboxPlayer.addToQueue({id:4,src:BASE_URL+'/public/uploads/songs/qa-c.wav',title:'Fixture'});});
      await d.locator('#btn-next').click();assert.equal(await id(d),4);
      await d.locator('#btn-next').click();assert.equal(await id(d),2);
    });
    await check('E2E-LYRICS-RACE',async()=>{
      await view(d,'/playlists?id=1');await track(d,1);
      await d.locator('#player-info').click();
      await d.route('**/songs/lyrics?id=1',async r=>{await pause(350);await r.continue().catch(()=>{});});
      const started=d.waitForRequest('**/songs/lyrics?id=1');
      await d.locator('#np-lyrics-btn').click();await started;
      await d.locator('#np-next').click();assert.equal(await id(d),2);
      await d.waitForFunction(()=>document.querySelector('#np-lyrics-content').textContent==='Audit lyrics B');
      await pause(400);assert.equal(await d.locator('#np-lyrics-content').textContent(),'Audit lyrics B');
      assert.ok(await d.locator('#np-lyrics-content').isVisible());
    });
    await check('RADIO-RACE',async()=>{
      await view(d,'/playlists?id=1');await track(d,3);
      await d.route('**/songs/random?*',async r=>{await pause(350);await r.continue().catch(()=>{});});
      await d.locator('#btn-radio').click();
      const started=d.waitForRequest('**/songs/random?*');
      await d.locator('#btn-next').click();await started;await track(d,2);
      await pause(400);assert.equal(await id(d),2);
      await d.locator('#btn-radio').click();
    });
    await check('PLAYER-KEYBOARD',async()=>{
      await d.locator('#player-info').focus(); await d.keyboard.press('Enter');
      assert.equal(await d.evaluate(()=>document.activeElement.id),'np-close');
      await d.locator('#np-volume-slider').focus();await d.keyboard.press('Home');
      assert.equal(await d.locator('#player-audio').evaluate(a=>a.volume),0);
      await d.keyboard.press('Escape');assert.equal(await d.evaluate(()=>document.activeElement.id),'player-info');
    });
    for(const [p,label] of [[m,'MOBILE'],[d,'DESKTOP']]) await check('E2E-'+label,async()=>{
      await view(p,'/songs');assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth===document.documentElement.clientWidth));
    });
    await check('E2E-HISTORY-NAV',async()=>{
      await view(d,'/songs');await d.locator('.sidebar a[href$="/albums"]').first().click();
      await d.waitForURL('**/albums'); await d.goBack();await d.locator('#song-listing').waitFor();
      assert.ok(d.url().endsWith('/songs')); await d.goForward();await d.waitForURL('**/albums');
    });
    await check('E2E-FAVORITE',async()=>{
      await view(d,'/songs');const fav=d.locator('.song-row[data-song-id="1"] .fav-btn');
      await fav.click();await d.waitForSelector('.song-row[data-song-id="1"] .fav-btn.active');
      await fav.click();await d.waitForSelector('.song-row[data-song-id="1"] .fav-btn:not(.active)');
    });
    await check('E2E-MOBILE-DRAWER',async()=>{
      await m.getByRole('button',{name:'Open navigation'}).click();await m.locator('#offcanvasNav.show').waitFor();
      await m.getByRole('button',{name:'Close navigation'}).click();await m.locator('#offcanvasNav.show').waitFor({state:'hidden'});
    });
    await check('E2E-THEME',async()=>{await view(d,'/songs');await d.locator('#theme-toggle').click();await d.reload();assert.equal(await d.locator('html').getAttribute('data-theme'),'light');});
    await check('E2E-SW',async()=>d.waitForFunction(()=>!!navigator.serviceWorker.controller));
    await check('E2E-OFFLINE-RELOAD',async()=>{
      await desktop.setOffline(true);
      try { await d.reload();assert.equal(await d.locator('h1').textContent(),'You are offline'); }
      finally {await desktop.setOffline(false);await d.goto(url+'/songs');}
    });
    await check('E2E-UPLOAD',async()=>{
      await view(a,'/songs/upload');await a.getByRole('tab',{name:'Single song'}).click();
      await a.locator('#title').fill('Audit Upload');await a.locator('#artist').fill('Audit Artist');
      await a.locator('#song_file').setInputFiles(process.env.QA_WAV);
      await a.locator('#single-upload-btn').click();await a.locator('#single-result').waitFor({state:'visible'});
    });
    await check('SEC-DEMOTE',async()=>{
      await view(a,'/admin/users'); await post(admin,a,'/admin/users/toggle-role',{id:3});
      await s.goto(url+'/admin'); assert.equal(new URL(s.url()).pathname,'/login');
    });
    await check('SEC-LAST-ADMIN',async()=>{
      await view(a,'/profile');const r=await post(admin,a,'/profile/delete',{password:process.env.QA_PASSWORD});
      assert.ok((await r.text()).includes('The last active administrator cannot be deleted.'));
      await view(a,'/admin/users/edit?id=2');
      const emailChange=await post(admin,a,'/admin/users/edit',{id:2,email:'qa_admin_new@example.invalid'});
      assert.ok((await emailChange.text()).includes('Verify another administrator before changing this email.'));
      await view(a,'/admin');
    });
    await check('SEC-REMEMBER',async()=>{
      const member=await context(), p=await member.newPage();await login(p,'qa_member',true);
      await view(a,'/admin/users/edit?id=4');
      await post(admin,a,'/admin/users/edit',{id:4,password:process.env.QA_PASSWORD+'a'});
      await member.clearCookies({name:'PHPSESSID'});
      await p.goto(url+'/songs');assert.equal(new URL(p.url()).pathname,'/login');
      await member.close();
    });
    await check('PLAYER-SCOPED-STORE',async()=>{
      const shared=await context(), p=await shared.newPage();
      try {
        await login(p,'qa_listener'); await view(p,'/songs'); await track(p,1);
        await p.locator('.song-row[data-song-id="2"] [data-queue-add]').evaluate(el=>el.click());
        assert.equal(await p.evaluate(()=>VibeboxPlayer.getQueue().length),1);
        await p.reload(); assert.equal(await p.evaluate(()=>VibeboxPlayer.getQueue().length),1);
        await post(shared,p,'/logout',{}); await login(p,'qa_manager'); await view(p,'/songs');
        assert.equal(await p.evaluate(()=>VibeboxPlayer.getCurrentSong()),null);
        assert.equal(await p.evaluate(()=>VibeboxPlayer.getQueue().length),0);
      } finally { await shared.close(); }
    });
    for(const [label,p] of [['desktop',d],['mobile',m],['admin',a]]) await check('E2E-INLINE-'+label,async()=>{
      const blocks=await p.locator('script:not([src])').allTextContents();
      for(const block of blocks.filter(Boolean))new vm.Script(block);
    });
    await check('BROWSER-PAGEERROR',async()=>assert.deepEqual([...pageErrors],[]));
    console.log('SANITIZED HTTP',JSON.stringify([...httpErrors].sort()));
  } finally { await browser.close(); }
})().catch(e=>{console.log('BROWSER SETUP',e.name);process.exitCode=1;})
  .finally(()=>console.log('QA_RESULTS '+JSON.stringify(results)));
