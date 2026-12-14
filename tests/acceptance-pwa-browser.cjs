const assert=require('node:assert/strict');
const {chromium}=require(process.env.QA_PLAYWRIGHT || 'playwright');
const base=new URL(process.env.QA_URL);
if(base.hostname!=='127.0.0.1'||!process.env.QA_PASSWORD) throw new Error('Disposable fixture required');
const url=p=>new URL(base.pathname.replace(/\/$/,'')+p,base.origin).href;

(async()=>{
 const b=await chromium.launch({headless:true,executablePath:process.env.QA_CHROME});
 try {
  const c=await b.newContext();c.setDefaultTimeout(10000);
  const p=await c.newPage();
  async function login(email){
   await p.goto(url('/login'));await p.locator('[name=email]').fill(email);await p.locator('[name=password]').fill(process.env.QA_PASSWORD);
   await Promise.all([p.waitForURL(url('/home')),p.locator('button[type=submit]').first().click()]);
  }
  await p.goto(url('/login'));
  const manifest=await c.request.get(url('/public/manifest.json'));
  assert.equal(manifest.status(),200);const app=await manifest.json();
  assert.equal(new URL(app.start_url,manifest.url()).href,url('/songs'));
  assert.equal(new URL(app.scope,manifest.url()).href,url('/'));
  for(const icon of app.icons) assert.equal((await c.request.get(new URL(icon.src,manifest.url()).href)).status(),200);
  await p.waitForFunction(()=>navigator.serviceWorker.controller!==null);
  assert.equal(await p.evaluate(async()=> (await navigator.serviceWorker.ready).scope),url('/'));
  await login('fixture@example.invalid');await p.goto(url('/search?q=Click'));
  const assetPath=url('/public/assets/css/bright-signature.css');
  assert.equal((await c.request.get(assetPath)).status(),200);
  const coverPath=url('/public/uploads/covers/pwa-fixture.png');
  await p.evaluate(src=>new Promise((resolve,reject)=>{const image=new Image();image.onload=resolve;image.onerror=reject;image.src=src;document.body.append(image);}),coverPath);
  await p.waitForFunction(path=>caches.match(path).then(Boolean),coverPath);
  const audioPath=url('/public/uploads/songs/click123.wav');
  const audio=await p.evaluate(async src=>{await VibeboxOffline.save({src});return VibeboxOffline.playbackUrl(src);},audioPath);
  assert.match(audio,/vb-offline=1$/);
  await p.evaluate(()=>caches.open('vibebox-acceptance-old-fixture'));
  assert.ok((await p.evaluate(()=>caches.keys())).includes('vibebox-acceptance-old-fixture'));
  const oldCss=await p.evaluate(async href=>(await (await fetch(href)).text()).includes('pwa-fixture-updated'),assetPath);
  assert.equal(oldCss,false);
  if(process.env.QA_PWA_UPDATE==='1') {
   process.stdout.write('PWA_UPDATE_READY\n');
   await new Promise(resolve=>process.stdin.once('data',resolve));
   await p.evaluate(async()=>{
    const registration=await navigator.serviceWorker.ready;
    const changed=new Promise(resolve=>navigator.serviceWorker.addEventListener('controllerchange',resolve,{once:true}));
    await registration.update();await changed;
   });
   await p.waitForFunction(async()=>!(await caches.keys()).includes('vibebox-acceptance-old-fixture'));
   const pwa=await p.evaluate(async href=>({keys:await caches.keys(),css:(await (await fetch(href+'?qa=update')).text()).includes('pwa-fixture-updated')}),assetPath);
   assert.ok(pwa.keys.includes('vibebox-offline-audio-v2'));assert.equal(pwa.css,true);
  }
  const cacheKeys=await p.evaluate(async()=>{
   const keys=[];for(const name of await caches.keys())for(const request of await (await caches.open(name)).keys())keys.push(new URL(request.url).pathname);
   return keys;
  });
  assert.ok(cacheKeys.length>=2 && cacheKeys.every(path=>path.includes('/uploads/')));
  await c.setOffline(true);
  const range=await p.evaluate(async src=>{const r=await fetch(src,{headers:{Range:'bytes=0-63'}});return [r.status,(await r.arrayBuffer()).byteLength];},audio);
  assert.deepEqual(range,[206,64]);
  await p.goto(url('/profile/appearance'));await p.getByRole('heading',{name:'You are offline'}).waitFor();
  assert.equal(await p.locator('#player-audio').count(),0);
  await c.setOffline(false);await p.reload();await p.locator('[data-signature-studio]').waitFor();
  const logout=await c.request.post(url('/logout'),{maxRedirects:0,form:{_token:await p.evaluate(()=>CSRF_TOKEN)}});
  assert.equal(logout.status(),302);
  assert.equal((await c.request.get(url('/search/suggest?q=Click'),{maxRedirects:0})).status(),302);
  await login('second@example.invalid');
  assert.equal(await p.evaluate(src=>VibeboxOffline.isSaved(src),audioPath),false);
  await c.setOffline(true);await p.goto(url('/search?q=Click'));await p.getByRole('heading',{name:'You are offline'}).waitFor();
  assert.equal(await p.locator('[data-search-page]').count(),0);
  await c.close();console.log('PASS PWA registration, manifest, cache policy, offline audio range, reconnect and account isolation '+base.pathname);
 }finally{await b.close();}
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
