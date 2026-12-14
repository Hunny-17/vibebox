// Run only with the disposable MariaDB/PHP fixture described by this suite.
const assert = require('node:assert/strict');
const {chromium} = require(process.env.QA_PLAYWRIGHT || 'playwright');
const base = new URL(process.env.QA_URL);
if (base.hostname !== '127.0.0.1' || !process.env.QA_PASSWORD) throw new Error('Isolated fixtures required');
const path = value => new URL(value, base).href;

async function run() {
  const browser = await chromium.launch({headless:true, executablePath:process.env.QA_CHROME});
  const check = async (name, fn) => { await fn(); console.log('PASS '+name); };
  async function setup(options = {}) {
    const context = await browser.newContext({timezoneId:'Asia/Bangkok', ...options});
    context.setDefaultTimeout(8000);
    await context.route('**/*',route => new URL(route.request().url()).origin === base.origin ? route.continue() : route.abort());
    return [await context.newPage(),context];
  }
  async function login(page,name) {
    await page.goto(path('/login'));
    await page.locator('[name=email]').fill(name+'@example.invalid');
    await page.locator('[name=password]').fill(process.env.QA_PASSWORD);
    await Promise.all([page.waitForURL('**/home'),page.locator('button[type=submit]').first().click()]);
  }
  async function counts(page, values) {
    for (const [key,value] of Object.entries(values)) assert.equal((await page.locator('[data-metric="'+key+'"]').textContent()).trim(),value);
  }
  try {
    const [page,ctx] = await setup();
    const pageErrors = [];
    page.on('pageerror',e=>pageErrors.push(e.name));
    await check('Guest cannot access history, insights or Wrapped',async()=>{
      for (const route of ['/history','/listening','/listening/wrapped']) {
        const response = await ctx.request.get(path(route),{maxRedirects:0});
        assert.equal(response.status(),302);
        assert.match(response.headers().location,/\/login$/);
      }
    });
    await login(page,'qa_listener');
    await check('All-time rollups, genre coverage and heatmap honor Bangkok boundaries',async()=>{
      const response = await page.goto(path('/listening?range=all&tz=Asia%2FBangkok'));
      assert.match(response.headers()['cache-control'],/private.*no-store/);
      await counts(page,{plays:'6',tracks:'3',artists:'2',albums:'1',time:'Not collected',discovered:'3 of 3 tracks'});
      assert.equal(await page.locator('[data-ranking=tracks] li strong').first().textContent(),'Audit Track 1');
      assert.equal(await page.locator('[data-ranking=tracks] li span').first().textContent(),'4');
      assert.equal(await page.locator('[data-heat="0-0"]').getAttribute('data-count'),'1');
      assert.match(await page.locator('.listen-dna').textContent(),/00:00/);
      assert.match(await page.locator('main').textContent(),/5 of 6 listens have genre metadata/);
    });
    await check('UTC and Bangkok January boundaries, ranking, month/year and no autoplay',async()=>{
      await page.goto(path('/listening/wrapped?month=2025-01&tz=Asia%2FBangkok'));
      assert.equal(await page.locator('[data-story-slide]:visible h2').textContent(),'3');
      await page.getByRole('button',{name:'Next slide'}).click();
      assert.equal(await page.locator('[data-story-slide]:visible h2').textContent(),'Top Tracks');
      await page.getByRole('button',{name:'Previous slide'}).click();
      assert.equal(await page.locator('[data-story-count]').textContent(),'1 / 4');
      assert.equal(await page.locator('audio').evaluate(a=>a.paused),true);
      await page.goto(path('/listening/wrapped?month=2025-01&tz=UTC'));
      assert.equal(await page.locator('[data-story-slide]:visible h2').textContent(),'3');
      await page.goto(path('/listening/wrapped?mode=year&year=2025&tz=Asia%2FBangkok'));
      assert.equal(await page.locator('[data-story-slide]:visible h2').textContent(),'5');
      await page.goto(path('/listening/wrapped?month=2023-02&tz=Asia%2FBangkok'));
      assert.equal(await page.locator('[data-story-slide]:visible h2').textContent(),'No listens yet');
    });
    await check('History filters by local day and literal search; play, queue and playlist',async()=>{
      await page.goto(path('/history?from=2025-01-01&to=2025-01-01&tz=Asia%2FBangkok'));
      assert.equal(await page.locator('[data-history-id]').count(),2);
      assert.equal(await page.locator('.history-date-label').textContent(),'01 Jan 2025');
      await page.locator('[name=q]').fill('%');
      await page.getByRole('button',{name:'Apply'}).click();
      await page.getByText('No matching listens').waitFor();
      await page.locator('[name=q]').fill('Audit Artist');
      await page.getByRole('button',{name:'Apply'}).click();
      await page.locator('[data-history-id]').first().waitFor();
      assert.equal(await page.locator('[data-history-id]').count(),2);
      const row = page.locator('[data-history-id]').first();
      await row.getByRole('button',{name:'Add to queue'}).click();
      assert.equal(await page.evaluate(()=>VibeboxPlayer.getQueue().length),1);
      await row.getByRole('button',{name:/^Play /}).click();
      await page.waitForFunction(()=>!document.querySelector('#player-audio').paused);
      await row.getByRole('button',{name:/More actions/}).click();
      await page.getByRole('button',{name:'Add to playlist'}).press('Enter');
      const playlist = page.getByRole('button',{name:'Audit Playlist'});
      await playlist.waitFor();
      await playlist.click();
      await page.locator('#toast-container .toast-msg').filter({hasText:/playlist/i}).last().waitFor();
    });
    await check('Pagination is capped and preserves filters; account and CSRF protect deletion',async()=>{
      const [other,otherCtx] = await setup();
      try {
        await login(other,'qa_member');
        await other.goto(path('/history?q=Audit&tz=UTC'));
        assert.equal(await other.locator('[data-history-id]').count(),20);
        const id = await other.locator('[data-history-id]').first().getAttribute('data-history-id');
        await other.getByRole('link',{name:'Next'}).click();
        await other.waitForURL('**/history?*page=2*');
        assert.match(other.url(),/q=Audit/);
        assert.equal(await other.locator('[data-history-id]').count(),5);
        await page.goto(path('/history'));
        const token = await page.locator('[name=_token]').first().inputValue();
        const owned = await page.locator('[data-history-id]').first().getAttribute('data-history-id');
        const rejected = await ctx.request.post(path('/history/remove'),{form:{history_id:owned},maxRedirects:0});
        assert.equal(rejected.status(),302);
        assert.match(rejected.headers().location,/\/songs$/);
        assert.equal((await ctx.request.post(path('/history/remove'),{form:{history_id:id,_token:token},maxRedirects:0})).status(),302);
        await other.goto(path('/listening?range=all&tz=UTC'));
        await counts(other,{plays:'25'});
        await page.goto(path('/listening?range=7&tz=UTC'));
        await counts(page,{plays:'0',time:'Not collected'});
        await page.goto(path('/history?tz=UTC'));
        assert.equal((await ctx.request.post(path('/history/remove'),{form:{history_id:owned,_token:token},maxRedirects:0})).status(),302);
        await page.goto(path('/listening?range=all&tz=UTC'));
        await counts(page,{plays:'5'});
      } finally {await otherCtx.close();}
    });
    await check('Same-account parallel threshold tickets count a repeat once in 60 seconds',async()=>{
      const tab = await ctx.newPage();
      await tab.goto(path('/history'));
      const token = await tab.locator('[name=_token]').first().inputValue();
      const form = {song_id:5,_token:token};
      const starts = await Promise.all([page,tab].map(p=>p.request.post(path('/history/start'),{form})));
      const tickets = await Promise.all(starts.map(res=>res.json()));
      assert.deepEqual(tickets.map(x=>x.threshold),[1,1]);
      await new Promise(r=>setTimeout(r,1150));
      const completions = await Promise.all(tickets.map(x=>ctx.request.post(path('/history/track'),{form:{...form,ticket:x.ticket}})));
      const rows = await Promise.all(completions.map(r=>r.json()));
      assert.deepEqual(rows.map(r=>r.counted).sort(),[false,true]);
      const again = await ctx.request.post(path('/history/track'),{form:{...form,ticket:tickets[0].ticket}});
      assert.equal(again.status(),422);
      await tab.close();
    });
    await check('Cascaded song deletion and history clear do not expose other accounts',async()=>{
      await page.goto(path('/history?tz=UTC'));
      assert.equal(await page.getByText('Deleted fixture track').count(),0);
      const token = await page.locator('[name=_token]').first().inputValue();
      await ctx.request.post(path('/history/clear'),{form:{_token:token}});
      await page.goto(path('/listening?range=all&tz=UTC'));
      await counts(page,{plays:'0',time:'Not collected'});
      assert.deepEqual(pageErrors,[]);
    });
    for (const width of [320,390]) {
      const [mobile,c] = await setup({viewport:{width,height:800},isMobile:true,hasTouch:true,reducedMotion:'reduce'});
      try {
        await check('Mobile '+width+'px dark/light and reduced-motion story',async()=>{
          await login(mobile,'qa_member');
          for (const [route,selector] of [['/history','.history-song-list'],['/listening?range=all','.listen-heatmap'],['/listening/wrapped?month=2025-02','.listen-slide']]) {
            await mobile.goto(path(route));
            await mobile.locator(selector).first().waitFor();
            for (const theme of ['dark','light']) {
              await mobile.evaluate(t=>{document.documentElement.dataset.theme=t;},theme);
              const layout = await mobile.evaluate(s=>{
                const r=document.querySelector(s).getBoundingClientRect();
                return [r.left,r.right,innerWidth,document.documentElement.scrollWidth];
              },selector);
              assert.ok(layout[0]>=-1 && layout[1]<=layout[2]+1 && layout[3]<=layout[2]+1,route+' '+theme+' '+layout);
            }
          }
          assert.ok(await mobile.evaluate(()=>matchMedia('(prefers-reduced-motion: reduce)').matches));
          await mobile.getByRole('button',{name:'Next slide'}).click();
          assert.equal(await mobile.locator('[data-story-count]').textContent(),'2 / 4');
        });
      } finally {await c.close();}
    }
  } finally {await browser.close();}
}
run().catch(error=>{console.error(error.stack);process.exitCode=1;});
