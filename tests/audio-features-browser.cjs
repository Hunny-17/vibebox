const assert=require('node:assert/strict');
const {chromium}=require(process.env.QA_PLAYWRIGHT || 'playwright');
const origin=new URL(process.env.QA_URL);
if(origin.hostname!=='127.0.0.1'||!process.env.QA_PASSWORD) throw new Error('Disposable fixture required');
const url=p=>new URL(p,origin).href;

async function run(){
  const browser=await chromium.launch({headless:true,executablePath:process.env.QA_CHROME});
  try {
    const guest=await browser.newContext({serviceWorkers:'block'});
    assert.equal((await guest.request.get(url('/songs/audio-quality?id=1'),{maxRedirects:0})).status(),302);
    const discover=await (await guest.request.get(url('/discover/results?kind=similar&song=1'))).json();
    assert.ok(discover.tracks.some(t=>t.why.includes('measured spectral balance')));
    assert.ok(discover.tracks.every(t=>!t.src && !t.contentHash && !t.audioEvidence && !t.features));
    await guest.close();
    console.log('PASS Guest manifest isolation and acoustic explanation');
    for(const width of [320,390,820,1440]) {
      const c=await browser.newContext({serviceWorkers:'block',viewport:{width,height:800},
        isMobile:width<600,hasTouch:width<600,reducedMotion:'reduce'});
      try {
        await c.route('**/*',r=>new URL(r.request().url()).origin===origin.origin?r.continue():r.abort());
        const p=await c.newPage();p.setDefaultTimeout(10000);
        const errors=[];p.on('pageerror',e=>errors.push(e.message));
        await p.goto(url('/login'));
        await p.locator('[name=email]').fill('qa_listener@example.invalid');
        await p.locator('[name=password]').fill(process.env.QA_PASSWORD);
        await Promise.all([p.waitForURL('**/home'),p.locator('button[type=submit]').first().click()]);
        const endpoint='/songs/audio-quality?id=';
        const response=await c.request.get(url(endpoint+1));
        const data=await response.json();
        assert.match(response.headers()['cache-control'],/no-store/);
        assert.equal(data.features.bpm,123);
        assert.ok(!JSON.stringify(data).includes('contentHash') && !JSON.stringify(data).includes('fingerprint'));
        assert.equal((await (await c.request.get(url(endpoint+4))).json()).features.status,'pending');
        if(width===1440){
          const token=await p.evaluate(()=>CSRF_TOKEN);
          const tracks=async (ctx)=>(await (await ctx.request.get(url('/discover/results?kind=similar&song=1'))).json()).tracks;
          assert.ok((await tracks(c)).some(t=>t.why.includes('measured spectral balance')));
          assert.equal((await c.request.post(url('/recommendations/feedback'),{form:{_token:token,action:'hide',song:2}})).status(),200);
          assert.ok(!(await tracks(c)).some(t=>t.id===2));
          const outsider=await browser.newContext();
          assert.ok((await tracks(outsider)).some(t=>t.id===2));
          await outsider.close();
          assert.equal((await c.request.post(url('/recommendations/feedback'),{form:{_token:token,action:'disable'}})).status(),200);
          assert.ok((await tracks(c)).every(t=>!t.why.includes('your')));
        }
        await p.goto(url('/discover?view=similar&song=1'));
        let qualityRequests=0;
        p.on('request',r=>{if(r.url().includes('/songs/audio-quality')) qualityRequests++;});
        await p.evaluate(()=>{
          VibeboxPlayer.appendSnapshot([{id:2,src:BASE_URL+'/public/uploads/songs/fixture2.wav',title:'Queue fixture'}]);
          VibeboxPlayer.playSnapshot([{id:1,src:BASE_URL+'/public/uploads/songs/fixture1.wav',title:'Signal fixture'}],false);
        });
        await p.waitForFunction(()=>!document.querySelector('#player-audio').paused);
        assert.equal(qualityRequests,0);
        await p.locator('#player-info').click();
        await p.locator('#np-settings-toggle').click();
        await p.locator('details:has(#np-normalization) summary').click();
        await p.locator('#np-quality-info').getByText('123 BPM').waitFor();
        assert.equal(qualityRequests,1);
        assert.ok(await p.locator('#np-quality-info').getByText('Loudness range',{exact:true}).isVisible());
        assert.equal(await p.evaluate(()=>VibeboxPlayer.getQueue().length),1);
        for(const theme of ['dark','light']) {
          await p.evaluate(t=>document.documentElement.dataset.theme=t,theme);
          assert.ok(await p.locator('#np-quality-info').evaluate(el=>el.scrollWidth<=el.clientWidth+1));
        }
        assert.deepEqual(errors,[]);
        console.log('PASS '+width+'px Dark/Light and Reduced Motion, measured audio metadata and no polling');
      } finally { await c.close(); }
    }
  } finally { await browser.close(); }
}

run().catch(e=>{console.error(e.stack);process.exitCode=1;});
