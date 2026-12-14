const assert=require('node:assert/strict');
const fs=require('node:fs');
const {chromium}=require(process.env.QA_PLAYWRIGHT || 'playwright');
const origin=new URL(process.env.QA_URL);
if(origin.hostname!=='127.0.0.1'||!process.env.QA_PASSWORD) throw new Error('Disposable fixture required');
const url=p=>new URL(p,origin).href;
const ready=process.env.QA_VIBE_MIGRATED==='1';
const empty=process.env.QA_DISCOVERY_EMPTY==='1';

async function run(){
  const browser=await chromium.launch({headless:true,executablePath:process.env.QA_CHROME});
  const wav=fs.readFileSync(process.env.QA_WAV);
  const setup=async(options={})=>{
    const c=await browser.newContext({serviceWorkers:'block',...options});
    c.setDefaultTimeout(9000);
    await c.route('**/*',r=>new URL(r.request().url()).origin===origin.origin?r.continue():r.abort());
    await c.route('**/public/uploads/songs/*.wav*',r=>{
      const start=Number(r.request().headers().range?.match(/^bytes=(\d+)-/)?.[1] || 0);
      return r.fulfill({status:206,headers:{'content-type':'audio/wav','accept-ranges':'bytes',
        'content-range':`bytes ${start}-${wav.length-1}/${wav.length}`},body:wav.subarray(start)});
    });
    return [await c.newPage(),c];
  };
  const login=async(p,name)=>{
    await p.goto(url('/login'));
    await p.locator('[name=email]').fill(name+'@example.invalid');
    await p.locator('[name=password]').fill(process.env.QA_PASSWORD);
    await Promise.all([p.waitForURL('**/home'),p.locator('button[type=submit]').first().click()]);
  };
  const results=async (c,params)=>{
    const response=await c.request.get(url('/discover/results?'+(new URLSearchParams(params))));
    assert.equal(response.status(),200);
    assert.match(response.headers()['cache-control'],/no-store/);
    return response.json();
  };
  const ids=async(c,kind,opts={})=>(await results(c,{kind,...opts})).tracks.map(t=>t.id);
  const check=async(name,fn)=>{await fn();console.log('PASS '+name);};
  try {
    const [g,guest]=await setup();
    const hub=await g.goto(url('/discover'));
    if(empty){
      await check('Empty catalog omits sections and returns an empty snapshot',async()=>{
        assert.equal(await g.getByText('Nothing to explore in this view yet.').count(),1);
        assert.equal(await g.locator('.discover-band').count(),0);
        assert.deepEqual(await ids(guest,'new'),[]);
      });
      return;
    }
    await check('Guests can explore album details without private fields, audio URLs or queue',async()=>{
      console.log('DISCOVERY_BYTES guestHubHtml='+(await hub.body()).length);
      assert.equal(await g.locator('#player-audio').count(),0);
      assert.equal(await g.getByRole('heading',{name:'Explore by Genre'}).count(),1);
      await g.getByRole('link',{name:'Audit Album'}).click();
      await g.getByRole('heading',{name:'Audit Album'}).waitFor();
      assert.ok(await g.getByRole('link',{name:'Sign in to play'}).count()>0);
      const data=await results(guest,{kind:'similar',song:1});
      assert.equal(data.feedback,false);
      assert.ok(data.tracks.length>0 && data.tracks.every(t=>Object.keys(t).every(k=>['id','title','artist','why','created_at'].includes(k))));
      assert.deepEqual(await ids(guest,'beyond'),[]);
    });
    await check('Exact genre, missing metadata and catalog-added windows',async()=>{
      assert.deepEqual(await ids(guest,'popular',{genre:'jazz'}),[10]);
      assert.deepEqual(await ids(guest,'popular',{genre:'Jazz Fusion'}),[11]);
      assert.deepEqual(await ids(guest,'popular',{genre:'Jazz missing'}),[]);
      assert.deepEqual(await ids(guest,'new',{days:7}),[10,5]);
      const recent=await ids(guest,'new',{days:30});
      assert.ok(recent.includes(6) && recent.includes(11) && !recent.includes(9));
      await g.goto(url('/discover?view=genre&genre=Jazz'));
      await g.getByRole('link',{name:'Recently added'}).click();
      await g.locator('time[datetime]').first().waitFor();
      await g.getByRole('link',{name:'Artists',exact:true}).click();
      await g.getByRole('link',{name:'Aurora Ensemble',exact:true}).click();
      await g.getByRole('heading',{name:'Related Artists'}).waitFor();
      assert.equal(await g.getByRole('link',{name:'Aurora Ensemble',exact:true}).count(),0);
      assert.ok(await g.getByRole('link',{name:'Harbor Quartet',exact:true}).count());
    });
    await check('Similar ranking is deterministic, diverse and only uses actual metadata relationships',async()=>{
      const first=(await results(guest,{kind:'similar',song:1})).tracks;
      assert.deepEqual(first,(await results(guest,{kind:'similar',song:1})).tracks);
      assert.equal(first[0].id,2);
      assert.match(first[0].why,/Same artist/);
      const included=first.map(t=>t.id);
      assert.deepEqual(new Set(included),new Set([2,3,4,5,8]));
      assert.equal(included.length,new Set(included).size);
      assert.ok(new Set(first.slice(0,3).map(t=>t.artist)).size===3);
      for(const song of [7,9,12,9999]) assert.equal((await guest.request.get(url('/discover/results?kind=similar&song='+song))).status(),404);
    });
    const [p,c]=await setup();
    const errors=[];p.on('pageerror',e=>errors.push(e.message));
    await login(p,'qa_listener');
    const token=await p.evaluate(()=>CSRF_TOKEN);
    const post=(action,song='',csrf=token,ctx=c)=>ctx.request.post(url('/recommendations/feedback'),{form:{action,song,_token:csrf}});
    await check('Playback snapshot, context menu and Now Playing retain audio and explicit queue',async()=>{
      await p.locator('.sidebar a[href$="/discover"]').click();
      await p.getByRole('heading',{name:'Discover',exact:true}).waitFor();
      await p.goto(url('/songs'));
      await p.locator('.song-row[data-song-id="1"]').click({button:'right'});
      await p.locator('.ctx-menu').getByText('Similar Tracks',{exact:true}).click();
      await p.waitForURL('**/discover?view=similar&song=1');
      assert.equal(await p.locator('[data-discover-feedback]').count()>0,ready);
      await p.getByRole('button',{name:'Add to Queue',exact:true}).click();
      await p.waitForFunction(()=>VibeboxPlayer.getQueue().length>0);
      const queue=await p.evaluate(()=>VibeboxPlayer.getQueue().map(t=>t.queueId));
      await p.getByRole('button',{name:'Play',exact:true}).click();
      await p.waitForFunction(()=>!document.querySelector('#player-audio').paused);
      const id=await p.evaluate(()=>{window.fixtureAudio=document.querySelector('#player-audio');return VibeboxPlayer.getCurrentSong().id;});
      await p.locator('#player-info').click();
      await p.locator('#np-discover-similar').click();
      await p.waitForURL('**/discover?view=similar&song='+id);
      assert.ok(await p.evaluate(()=>fixtureAudio===document.querySelector('#player-audio') && !fixtureAudio.paused));
      assert.deepEqual(await p.evaluate(()=>VibeboxPlayer.getQueue().map(t=>t.queueId)),queue);
      await p.getByRole('button',{name:'Shuffle',exact:true}).click();
      await p.waitForFunction(previous=>Number(VibeboxPlayer.getCurrentSong().id)!==Number(previous),id);
      assert.deepEqual(await p.evaluate(()=>VibeboxPlayer.getQueue().map(t=>t.queueId)),queue);
    });
    await check('Feedback availability, CSRF, account isolation, privacy and history deletion',async()=>{
      assert.equal((await post('hide',2,'wrong')).status(),403);
      assert.equal((await post('hide','201x')).status(),422);
      assert.ok(!(await ids(c,'gems')).includes(5));
      assert.ok((await ids(c,'beyond')).length>0);
      if(ready){
        const p1=await post('more',3);
        assert.equal(p1.status(),200);
        const up=await ids(c,'similar',{song:1});
        assert.equal((await post('less',3)).status(),200);
        const down=await ids(c,'similar',{song:1});
        assert.ok(up.indexOf(3)<down.indexOf(3));
        assert.equal((await post('reset')).status(),200);
        await p.goto(url('/discover?view=similar&song=1'));
        const row=p.locator('[data-discover-id="2"]');
        await row.locator('summary').click();
        await row.getByRole('button',{name:'Hide',exact:true}).click();
        await row.waitFor({state:'detached'});
        assert.ok(!(await ids(c,'similar',{song:1})).includes(2));
        const [o,other]=await setup();
        await login(o,'qa_manager');
        assert.ok((await ids(other,'similar',{song:1})).includes(2));
        assert.equal((await post('undo',2,await o.evaluate(()=>CSRF_TOKEN),other)).status(),404);
        await other.close();
        await p.getByRole('link',{name:/Undo hide in Preferences/}).click();
        await p.getByRole('button',{name:'Undo hide'}).click();
        await p.getByRole('button',{name:'Undo hide'}).waitFor({state:'hidden'});
      }else assert.equal((await post('hide',2)).status(),409);
      assert.equal((await post('disable')).status(),200);
      assert.deepEqual(await ids(c,'beyond'),[]);
      assert.deepEqual(await ids(c,'gems'),await ids(guest,'gems'));
      assert.ok((await ids(c,'similar',{song:1})).includes(2));
      assert.equal((await post('enable')).status(),200);
      await c.request.post(url('/history/clear'),{form:{_token:token}});
      assert.ok((await ids(c,'gems')).includes(5));
      assert.deepEqual(errors,[]);
    });
    for(const width of [320,390,820]) await check('Responsive '+width+'px / dark, light and reduced motion',async()=>{
      const [m,mc]=await setup({viewport:{width,height:800},isMobile:width<700,hasTouch:width<700,reducedMotion:'reduce'});
      await login(m,'qa_listener');
      if(width===390){
        await m.goto(url('/discover?view=similar&song=1'));
        await m.getByRole('button',{name:'Play',exact:true}).click();
        await m.waitForFunction(()=>!document.querySelector('#player-audio').paused);
        await m.evaluate(()=>window.drawerFixtureAudio=document.querySelector('#player-audio'));
        await m.getByRole('button',{name:'Open navigation',exact:true}).click();
        await m.locator('[data-discover-drawer]').click();
        await m.waitForURL(url('/discover'));
        assert.ok(await m.evaluate(()=>window.drawerFixtureAudio===document.querySelector('#player-audio')
          && !window.drawerFixtureAudio.paused && !document.querySelector('.offcanvas-backdrop')));
      }
      await m.goto(url('/discover?view=similar&song=1'));
      for(const theme of ['dark','light']){
        await m.evaluate(t=>document.documentElement.dataset.theme=t,theme);
        assert.ok(await m.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1
          && document.querySelector('main').scrollWidth<=document.querySelector('main').clientWidth+1
          && matchMedia('(prefers-reduced-motion: reduce)').matches));
      }
      await mc.close();
    });
  } finally {await browser.close();}
}

run().catch(e=>{console.error(e.stack);process.exitCode=1;});
