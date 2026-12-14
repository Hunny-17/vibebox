const assert=require('node:assert/strict');
const fs=require('node:fs');
const {chromium}=require(process.env.QA_PLAYWRIGHT || 'playwright');
const origin=new URL(process.env.QA_URL);
if(origin.hostname!=='127.0.0.1'||!process.env.QA_PASSWORD) throw new Error('Disposable fixture required');
const url=p=>new URL(p,origin).href;
const migrated=process.env.QA_VIBE_MIGRATED==='1';
async function run(){
  const browser=await chromium.launch({headless:true,executablePath:process.env.QA_CHROME});
  const wav=fs.readFileSync(process.env.QA_WAV);
  async function setup(extra={}){
    const c=await browser.newContext({serviceWorkers:'block',...extra});
    c.setDefaultTimeout(8000);
    await c.route('**/*',r=>new URL(r.request().url()).origin===origin.origin?r.continue():r.abort());
    await c.route('**/public/uploads/songs/*.wav*',r=>{
      const start=Number(r.request().headers().range?.match(/^bytes=(\d+)-/)?.[1] || 0);
      return r.fulfill({status:206,headers:{'content-type':'audio/wav','accept-ranges':'bytes',
        'content-range':`bytes ${start}-${wav.length-1}/${wav.length}`},body:wav.subarray(start)});
    });
    return [await c.newPage(),c];
  }
  async function login(p,name){
    await p.goto(url('/login')); await p.locator('[name=email]').fill(name+'@example.invalid');
    await p.locator('[name=password]').fill(process.env.QA_PASSWORD);
    await Promise.all([p.waitForURL('**/home'),p.locator('button[type=submit]').first().click()]);
  }
  const check=async(name,fn)=>{await fn();console.log('PASS '+name);};
  try{
    const [p,c]=await setup();
    const errors=[]; p.on('pageerror',e=>errors.push(e.message));
    const mixes=async ctx=>(await (await ctx.request.get(url('/recommendations/mixes'))).json());
    const radio=async (ctx,mode='song')=>(await (await ctx.request.get(url('/recommendations/radio?mode='+mode+'&song=1'))).json()).tracks;
    await check('Guest isolation, cold start and legacy capabilities',async()=>{
      assert.equal((await c.request.get(url('/recommendations/mixes'),{maxRedirects:0})).status(),302);
      const [n,nc]=await setup();
      await login(n,'qa_member');
      assert.equal((await mixes(nc)).personal,false);
      assert.equal(await n.locator('[data-vibe-mix]').count(),0);
      await nc.close();
      await login(p,'qa_listener');
      const a=await mixes(c), b=await mixes(c);
      assert.deepEqual(a,b); assert.equal(a.feedback,migrated);
      assert.ok(a.personal);
      assert.ok(a.shelves.flatMap(s=>s.tracks).every(t=>t.id!==7&&t.id!==9));
      assert.deepEqual((await radio(c,'artist')).map(x=>x.id),[2]);
    });
    const token=await p.evaluate(()=>CSRF_TOKEN);
    const post=(action,song='',csrf=token,ctx=c)=>ctx.request.post(url('/recommendations/feedback'),{form:{action,song,_token:csrf}});
    await check('Feedback permissions, validation, opt-out and no stale results',async()=>{
      assert.equal((await post('hide',2,'wrong')).status(),403);
      assert.equal((await post('hide','2 OR 1=1')).status(),422);
      if (migrated){
        assert.equal((await post('more',2)).status(),200);
        assert.equal((await post('less',2)).status(),200);
        assert.equal((await post('hide',2)).status(),200);
        assert.equal((await radio(c)).some(x=>x.id===2),false);
        const [other,oc]=await setup(); await login(other,'qa_manager');
        assert.equal((await post('undo',2,await other.evaluate(()=>CSRF_TOKEN),oc)).status(),404);
        assert.equal((await radio(c)).some(x=>x.id===2),false);
        assert.ok((await radio(oc)).some(x=>x.id===2)); await oc.close();
        await p.goto(url('/recommendations/settings'));
        await p.getByRole('button',{name:'Undo hide'}).click();
        await p.getByRole('button',{name:'Undo hide'}).waitFor({state:'hidden'});
        assert.ok((await radio(c)).some(x=>x.id===2));
        assert.equal((await post('reset')).status(),200);
      } else assert.equal((await post('hide',2)).status(),409);
      assert.equal((await post('disable')).status(),200);
      const disabled=await mixes(c);
      assert.equal(disabled.personal,false);
      assert.ok(disabled.shelves.flatMap(s=>s.tracks).every(t=>!t.why.includes('your')));
      await post('enable');
    });
    await check('Mix snapshot preserves queue entries and audio across Home soft navigation',async()=>{
      await p.goto(url('/home'));
      const shelf=p.locator('[data-vibe-mix]').first();
      await shelf.waitFor();
      await shelf.getByRole('button',{name:'Add to Queue',exact:true}).click();
      const before=await p.evaluate(()=>VibeboxPlayer.getQueue().map(s=>s.queueId));
      assert.ok(before.length>0);
      await shelf.getByRole('button',{name:'Shuffle',exact:true}).click();
      await p.waitForFunction(()=>!document.querySelector('#player-audio').paused);
      const id=await p.evaluate(()=>VibeboxPlayer.getCurrentSong().id);
      await p.getByRole('link',{name:'Preferences',exact:true}).click();
      await p.getByRole('heading',{name:'Recommendation preferences'}).waitFor();
      await p.getByRole('link',{name:'Back to Home'}).click();
      await p.getByRole('heading',{name:'Recommendations'}).waitFor();
      assert.equal(await p.evaluate(()=>VibeboxPlayer.getCurrentSong().id),id);
      assert.equal(await p.locator('#player-audio').evaluate(a=>a.paused),false);
      assert.deepEqual(await p.evaluate(()=>VibeboxPlayer.getQueue().map(s=>s.queueId)),before);
    });
    await check('Autoplay default off; End-of-track Sleep and queue clear cancel pending recommendation',async()=>{
      await p.goto(url('/songs'));
      await p.evaluate(()=>{VibeboxPlayer.clearQueue();VibeboxPlayer.playSnapshot([{id:1,src:BASE_URL+'/public/uploads/songs/fixture1.wav',title:'Fixture'}],false);});
      const audio=p.locator('#player-audio');
      await p.waitForFunction(()=>!document.querySelector('#player-audio').paused);
      assert.equal(await p.locator('#np-autoplay').isChecked(),false);
      let calls=0;
      await p.route('**/recommendations/radio?*',async r=>{calls++; await new Promise(done=>setTimeout(done,650)); await r.continue().catch(()=>{});});
      await audio.evaluate(a=>{a.currentTime=a.duration-.15;});
      await p.waitForFunction(()=>document.querySelector('#player-audio').ended);
      assert.equal(calls,0);
      await p.locator('#np-autoplay').evaluate(a=>{a.checked=true;a.dispatchEvent(new Event('change'));});
      await p.evaluate(()=>VibeboxPlayer.playSnapshot([{id:1,src:BASE_URL+'/public/uploads/songs/fixture1.wav',title:'Fixture'}],false));
      await p.waitForFunction(()=>!document.querySelector('#player-audio').paused && document.querySelector('#player-audio').readyState>=3);
      await p.locator('#np-sleep').evaluate(a=>{a.value='track';a.dispatchEvent(new Event('change'));});
      await audio.evaluate(a=>{a.currentTime=a.duration-.15;});
      await p.waitForFunction(()=>document.querySelector('#player-audio').ended || document.querySelector('#player-audio').paused);
      assert.equal(calls,0);
      await p.locator('#np-sleep').evaluate(a=>{a.value='off';a.dispatchEvent(new Event('change'));});
      await p.evaluate(()=>VibeboxPlayer.playSnapshot([{id:1,src:BASE_URL+'/public/uploads/songs/fixture1.wav',title:'Fixture'}],false));
      await p.waitForFunction(()=>!document.querySelector('#player-audio').paused && document.querySelector('#player-audio').readyState>=3);
      const started=p.waitForRequest('**/recommendations/radio?*');
      await audio.evaluate(a=>{a.currentTime=a.duration-.15;}); await started;
      await p.evaluate(()=>VibeboxPlayer.clearQueue());
      await p.waitForTimeout(750);
      assert.equal(Number(await p.evaluate(()=>VibeboxPlayer.getCurrentSong().id)),1);
      assert.equal(calls,1);
      await p.evaluate(()=>VibeboxPlayer.radioFrom('artist',1));
      await p.waitForFunction(()=>Number(VibeboxPlayer.getCurrentSong()?.id)===2);
      await p.unroute('**/recommendations/radio?*');
      await p.evaluate(()=>VibeboxPlayer.playSnapshot([{id:1,src:BASE_URL+'/public/uploads/songs/fixture1.wav',title:'Fixture'}],false));
      await p.waitForFunction(()=>!document.querySelector('#player-audio').paused && document.querySelector('#player-audio').readyState>=3);
      const accepted=p.waitForResponse(r=>r.url().includes('/recommendations/radio?') && r.ok());
      await audio.evaluate(a=>{a.currentTime=a.duration-.15;});
      const next=(await (await accepted).json()).tracks[0];
      assert.ok(next && ![1,2].includes(next.id));
      await p.waitForFunction(id=>Number(VibeboxPlayer.getCurrentSong()?.id)===id,next.id);
    });
    await check('Cleared history is not reused; no fabricated Resume without Foundation',async()=>{
      await c.request.post(url('/history/clear'),{form:{_token:token}});
      const data=await mixes(c);
      assert.ok(data.shelves.length);
      await p.goto(url('/home')); assert.equal(await p.locator('[data-resume-play]').count(),0);
      assert.deepEqual(errors,[]);
    });
    for(const width of [320,390]){
      await check('Home '+width+'px dark/light and reduced motion',async()=>{
        const [m,mc]=await setup({viewport:{width,height:820},isMobile:true,hasTouch:true,reducedMotion:'reduce'});
        try{
          await login(m,'qa_listener');
          await m.locator('[data-vibe-mix]').first().waitFor();
          for(const theme of ['dark','light']){
            await m.evaluate(t=>{document.documentElement.dataset.theme=t;},theme);
            assert.ok(await m.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
          }
        }finally{await mc.close();}
      });
    }
  }finally{await browser.close();}
}
run().catch(e=>{console.error(e.stack);process.exitCode=1;});
