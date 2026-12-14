const assert=require('node:assert/strict');
const {chromium}=require(process.env.QA_PLAYWRIGHT || 'playwright');
const base=new URL(process.env.QA_URL);
if(base.hostname!=='127.0.0.1'||!process.env.QA_PASSWORD) throw new Error('Disposable fixture required');

(async()=>{
  const browser=await chromium.launch({headless:true,executablePath:process.env.QA_CHROME});
  try {
    const c=await browser.newContext({serviceWorkers:'block',reducedMotion:'reduce'});
    await c.route('**/*',r=>new URL(r.request().url()).origin===base.origin?r.continue():r.abort());
    const p=await c.newPage();p.setDefaultTimeout(9000);
    const go=path=>p.goto(new URL(path,base).href);
    async function login(email) {
      await c.clearCookies();await go('/login');
      await p.locator('[name=email]').fill(email);await p.locator('[name=password]').fill(process.env.QA_PASSWORD);
      await Promise.all([p.waitForURL('**/home'),p.locator('button[type=submit]').first().click()]);
    }
    const search=q=>go('/search?'+new URLSearchParams({q}));
    const labels=()=>p.locator('.is-results .song-title').allTextContents();
    await login('fixture@example.invalid');
    await search('Chúng ta của hiện tại');assert.equal((await labels())[0],'Chúng ta của hiện tại');
    await search('chung ta cua hien tai');assert.equal((await labels())[0],'Chúng ta của hiện tại');
    await search('chng ta cua hien tai');assert.equal((await labels())[0],'Chúng ta của hiện tại');
    await search('Private QA');assert.ok((await labels()).includes('Private QA One'));assert.ok(!(await labels()).includes('Private QA Two'));
    await search('123 BPM');assert.ok((await labels()).includes('Click Track 123'));assert.ok(!(await labels()).includes('Unanalyzed Track'));
    await search('123–124 BPM');assert.ok(!(await labels()).includes('Click Track 123'));
    await go('/search?q=Paged&category=tracks&page=1');const first=await labels();assert.equal(first.length,15);
    await go('/search?q=Paged&category=tracks&page=2');const second=await labels();assert.equal(second.length,15);
    assert.ok(second.every(x=>!first.includes(x)));await p.reload();assert.deepEqual(await labels(),second);
    await go('/search');const scope=await p.locator('[data-search-page]').getAttribute('data-scope');
    await p.evaluate(scope=>localStorage.setItem('vibebox-search-history:'+scope,JSON.stringify({items:[
      {q:'Expired fixture',at:Date.now()-31*86400000},{q:'Fresh fixture',at:Date.now()-5000}]})),scope);
    await p.reload();assert.ok(await p.getByRole('link',{name:'Fresh fixture'}).count());assert.equal(await p.getByText('Expired fixture').count(),0);
    await login('second@example.invalid');await go('/search');assert.equal(await p.getByText('Fresh fixture').count(),0);
    await search('Private QA');assert.ok((await labels()).includes('Private QA Two'));assert.ok(!(await labels()).includes('Private QA One'));
    await c.close();console.log('PASS Search matching, audio boundary, stable pagination, history expiration and account isolation');
  }finally{await browser.close();}
})().catch(e=>{console.error(e.stack);process.exitCode=1;});
