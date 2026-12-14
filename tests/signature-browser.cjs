const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {chromium}=require(process.env.QA_PLAYWRIGHT || 'playwright');
const base=new URL(process.env.QA_URL);
if(base.hostname!=='127.0.0.1'||!process.env.QA_PASSWORD) throw new Error('Disposable fixture required');
const href=p=>new URL(p,base).href;
const colors=['#FFC63D','#24DDB5','#AA83FF','#A052F5','#F54BA3','#FF914D','#529DFF','#ED66BC','#C065F4','#E565E5','#29C9F0','#8983FF'];
(async()=>{
 const b=await chromium.launch({headless:true,executablePath:process.env.QA_CHROME});
 try {
  for(const width of [320,390,820,1440,1920]) {
   const c=await b.newContext({viewport:{width,height:960},serviceWorkers:'block',reducedMotion:'reduce'});
   await c.route('**/*',r=>new URL(r.request().url()).origin===base.origin?r.continue():r.abort());
   if(process.env.QA_AUDIO) await c.route('**/public/uploads/songs/*.wav*',r=>{
    const bytes=fs.readFileSync(path.join(process.env.QA_AUDIO,new URL(r.request().url()).pathname.split('/').pop()));
    const start=Number(r.request().headers().range?.match(/^bytes=(\d+)-/)?.[1]||0);
    return r.fulfill({status:206,headers:{'content-type':'audio/wav','accept-ranges':'bytes','content-range':`bytes ${start}-${bytes.length-1}/${bytes.length}`},body:bytes.subarray(start)});
   });
   const p=await c.newPage();p.setDefaultTimeout(9000);
   const errors=[];p.on('pageerror',e=>errors.push(e.message));
   const output=process.env.QA_OUTPUT;
   const shot=async(name,locator)=>{if(output) await (locator || p).screenshot({path:path.join(output,name+'.png'),animations:'disabled'});};
   async function login(email){await c.clearCookies();await p.goto(href('/login'));await p.locator('[name=email]').fill(email);await p.locator('[name=password]').fill(process.env.QA_PASSWORD);await Promise.all([p.waitForURL('**/home'),p.locator('button[type=submit]').first().click()]);}
   await login('fixture@example.invalid');await p.goto(href('/profile/appearance'));
   const studio=p.locator('[data-signature-studio]'),tile=studio.locator('[data-icon-animate]'),rect=tile.locator('svg>rect.outline');
   const fill=()=>rect.evaluateAll(rows=>rows.map(x=>x.getAttribute('fill')));
   assert.equal(await tile.count(),12);assert.deepEqual(await fill(),colors);
   assert.ok(await rect.evaluateAll(rs=>rs.every(r=>r.getAttribute('stroke-width')==='2'&&r.getAttribute('rx')==='21')));
   assert.equal(await tile.first().locator('.signature-caption').evaluate(e=>getComputedStyle(e).fontWeight),'500');
   for(const theme of ['dark','light']){
    await p.evaluate(t=>document.documentElement.dataset.theme=t,theme);
    await studio.locator('[name=previewTheme]').selectOption(theme);
    assert.ok(await studio.evaluate(e=>e.scrollWidth<=e.clientWidth+2));
    await shot(width+'-'+theme+'-studio');
    if(width===1440)await shot('approved-svg-'+theme,studio.locator('[data-icon-preview]'));
   }
   await tile.first().click();assert.equal(await tile.first().locator('svg>g').evaluate(e=>e.getAnimations().length),0);
   if(width===1440){
    await p.emulateMedia({reducedMotion:'no-preference'});
    for(let i=0;i<12;i++){await tile.nth(i).click();assert.equal(await tile.nth(i).locator('svg>g').evaluate(e=>e.getAnimations().some(a=>a.playState==='running')),true);}
    await p.waitForFunction(()=>Array.from(document.querySelectorAll('[data-icon-animate] svg>g')).every(el=>el.getAnimations().length===0));
    await studio.locator('[name=motion]').selectOption('off');await tile.first().click();assert.equal(await tile.first().locator('svg>g').evaluate(e=>e.getAnimations().length),0);
    await studio.locator('[name=palette]').selectOption('ocean');await studio.locator('[name=outline]').selectOption('3');await studio.locator('[name=caption]').selectOption('600');
    assert.notDeepEqual(await fill(),colors);await studio.getByRole('button',{name:'Cancel'}).click();assert.deepEqual(await fill(),colors);
    await studio.locator('[name=palette]').selectOption('jewel');await studio.getByRole('button',{name:'Apply',exact:true}).click();await p.reload();assert.notDeepEqual(await fill(),colors);
    await login('second@example.invalid');await p.goto(href('/profile/appearance'));assert.deepEqual(await fill(),colors);
    await login('fixture@example.invalid');await p.goto(href('/profile/appearance'));assert.notDeepEqual(await fill(),colors);
    await studio.getByRole('button',{name:'Restore Defaults'}).click();await studio.getByRole('button',{name:'Apply',exact:true}).click();await p.reload();assert.deepEqual(await fill(),colors);
    await p.goto(href('/home'));
    await p.evaluate(()=>{const song={id:1,src:BASE_URL+'/public/uploads/songs/click123.wav',title:'Click Track 123'};VibeboxPlayer.playSnapshot([song],false);VibeboxPlayer.appendSnapshot([song]);window.fixtureAudio=document.querySelector('#player-audio');});
    await p.waitForFunction(()=>!document.querySelector('#player-audio').paused);
    await p.evaluate(()=>VibeboxNavigation.navigateTo(new URL(BASE_URL+'/profile/appearance'),false));
    await studio.waitFor();await studio.getByRole('button',{name:'Apply',exact:true}).click();
    assert.ok(await p.evaluate(()=>fixtureAudio===document.querySelector('#player-audio')&&!fixtureAudio.paused&&VibeboxPlayer.getQueue().length===1));
   }
   if(width===390 || width===1440)for(const theme of ['dark','light']){
    await p.evaluate(t=>localStorage.setItem('vibebox-theme',t),theme);
    for(const route of ['home','search','discover','library','listening']){await p.goto(href('/'+route));await shot(width+'-'+theme+'-'+route);}
    await p.evaluate(()=>VibeboxPlayer.playSnapshot([{id:1,src:BASE_URL+'/public/uploads/songs/click123.wav',title:'Click Track 123'}],false));
    await p.locator('#player-info').click();await shot(width+'-'+theme+'-now-playing');
    await p.locator('#np-settings-toggle').click();await p.locator('details:has(#np-normalization) summary').click();
    await p.locator('#np-quality-info').getByText('123 BPM',{exact:true}).waitFor();await p.locator('#np-quality-info').getByText('123 BPM',{exact:true}).scrollIntoViewIfNeeded();await shot(width+'-'+theme+'-audio');
    if(width===390){await p.locator('#np-close').click();await p.getByRole('button',{name:'Open navigation'}).click();await p.locator('#offcanvasNav.show').waitFor();await shot(width+'-'+theme+'-navigation');}
   }
   assert.deepEqual(errors,[]);await c.close();console.log('PASS Signature',width);
  }
 }finally{await b.close();}
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
