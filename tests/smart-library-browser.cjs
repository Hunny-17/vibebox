const assert = require('node:assert/strict');
const {chromium} = require(process.env.QA_PLAYWRIGHT || 'playwright');
const base = new URL(process.env.QA_URL);
if (base.hostname !== '127.0.0.1' || !process.env.QA_PASSWORD) throw new Error('Disposable fixture required');
const path = x => new URL(x,base).href;
const rule = (field,op,value) => ({field,op,value});
const definition = (match,rules, sort='title', limit=200) => ({version:1,match,rules,sort,limit});
async function run() {
  const b = await chromium.launch({headless:true,executablePath:process.env.QA_CHROME});
  async function setup(options={}) {
    const c=await b.newContext({serviceWorkers:'block',...options});
    c.setDefaultTimeout(8000);
    await c.route('**/*',r=>new URL(r.request().url()).origin===base.origin?r.continue():r.abort());
    return [await c.newPage(),c];
  }
  async function login(p,user) {
    await p.goto(path('/login'));
    await p.locator('[name=email]').fill(user+'@example.invalid');
    await p.locator('[name=password]').fill(process.env.QA_PASSWORD);
    await Promise.all([p.waitForURL('**/home'),p.locator('button[type=submit]').first().click()]);
  }
  try {
    const [p,c]=await setup();
    assert.equal((await c.request.get(path('/library/results'),{maxRedirects:0})).status(),302);
    await login(p,'qa_listener');
    const token=await p.evaluate(()=>CSRF_TOKEN);
    const results=(params={})=>params.rules
      ? c.request.post(path('/library/results'),{form:{...params,_token:token}})
      : c.request.get(path('/library/results?'+new URLSearchParams(params)));
    const ids=async params=>(await (await results(params)).json()).rows.map(s=>s.id);
    for (const [collection, expected] of Object.entries({repeat:[1],top:[1,2],rediscover:[2],recent:[3],
        'favorite-artists':[1,2,3],unplayed:[3,4],deep:[4,3]})) {
      assert.deepEqual(await ids({collection}),expected,collection);
    }
    const resume = await (await results({collection:'resume'})).json();
    assert.deepEqual(resume,process.env.QA_SMART_FOUNDATION==='1'?{...resume,more:false,unavailable:false}:{rows:[],more:false,unavailable:true});
    if (process.env.QA_SMART_FOUNDATION==='1') assert.deepEqual(resume.rows.map(s=>s.id),[3]);
    console.log('PASS Smart collections return exact account-scoped fixture IDs');
    const and=definition('all',[rule('artist','is','Audit Artist'),rule('genre','unknown')]);
    const or=definition('any',[rule('favorite','is',true),rule('genre','is','Jazz')]);
    assert.deepEqual(await ids({rules:JSON.stringify(and)}),[3]);
    assert.deepEqual(await ids({rules:JSON.stringify(or)}),[1,4]);
    assert.deepEqual(await ids({rules:JSON.stringify(definition('all',[rule('last','unknown',null)]))}),[3,4]);
    assert.deepEqual(await ids({rules:JSON.stringify(definition('all',[rule('title','contains',"' OR 1=1 -- %")]))}),[]);
    assert.deepEqual(await ids({q:'%'}),[]);
    for (const invalid of [definition('all',[rule('title; DROP TABLE songs','is','x')]),
      definition('all',[rule('added','since','2025-02-30')]),definition('all',[rule('favorite','is','1')]),
      definition('all',[rule('title','contains','Audit')],'id DESC',201)]) {
      assert.equal((await results({rules:JSON.stringify(invalid)})).status(),422);
    }
    const measured=(op,value)=>JSON.stringify(definition('all',[rule('duration',op,value)]));
    if (process.env.QA_SMART_FOUNDATION==='1') {
      assert.deepEqual(await ids({rules:measured('atLeast',1)}),[1]);
      assert.deepEqual(await ids({rules:measured('unknown',null)}),[2,3,4]);
    } else assert.equal((await results({rules:measured('atLeast',1)})).status(),422);
    console.log('PASS Rule AND/OR, Unknown, date/type/size validation and SQL text remains literal');
    const post=(route,form)=>c.request.post(path(route),{form});
    assert.equal((await post('/library/bulk',{action:'playlist',playlist:1})).status(),403);
    const bulk=(playlist,track)=>post('/library/bulk',{_token:token,action:'playlist',playlist,'track[]':track});
    assert.equal((await bulk(2,4)).status(),404);
    assert.equal((await (await bulk(1,4)).json()).updated,1);
    assert.equal((await (await bulk(1,4)).json()).updated,0);
    console.log('PASS Bulk playlist checks CSRF and ownership and does not duplicate membership');
    await p.goto(path('/library/smart'));
    await p.getByLabel('Value',{exact:true}).fill('Audit');
    await p.getByRole('button',{name:'Preview'}).click();
    await p.locator('[data-preview-id]').first().waitFor();
    assert.equal(await p.locator('[data-preview-id]').count(),4);
    const save=(action,id=0)=>post('/library/smart',{_token:token,action,id,name:'Fixture rule',rules:JSON.stringify(or)});
    if (process.env.QA_SMART_SAVED==='1') {
      await p.getByLabel('Name',{exact:true}).fill('Browser rule');
      await p.getByRole('button',{name:'Save playlist'}).click();
      await p.waitForURL('**/library/smart?id=*');
      const stored=await (await save('save')).json();
      assert.deepEqual(await ids({id:stored.id}),[1,4]);
      const edit=await post('/library/smart',{_token:token,action:'save',id:stored.id,name:'Edited fixture rule',rules:JSON.stringify(and)});
      assert.equal(edit.status(),200);
      assert.deepEqual(await ids({id:stored.id}),[3]);
      const duplicate=await (await save('duplicate',stored.id)).json();
      assert.deepEqual(await ids({id:duplicate.id}),[3]);
      const [other,oc]=await setup();
      await login(other,'qa_manager');
      const otherToken=await other.evaluate(()=>CSRF_TOKEN);
      assert.equal((await oc.request.get(path('/library/results?id='+stored.id))).status(),404);
      for (const action of ['save','duplicate','delete']) assert.equal((await oc.request.post(path('/library/smart'),
        {form:{_token:otherToken,id:stored.id,action,name:'No',rules:JSON.stringify(or)}})).status(),404);
      await oc.close();
      await save('delete',stored.id);
      assert.equal((await results({id:stored.id})).status(),404);
    } else {
      assert.equal(await p.getByRole('button',{name:'Save playlist'}).count(),0);
      assert.equal((await save('save')).status(),409);
    }
    console.log('PASS Preview with or without migration; saved rule duplication/deletion and ownership when available');
    await p.goto(path('/library'));
    await p.getByRole('button',{name:'Add to Queue',exact:true}).click();
    await p.waitForFunction(()=>VibeboxPlayer.getQueue().length===4);
    await p.getByRole('button',{name:'Add to Queue',exact:true}).click();
    await p.waitForFunction(()=>VibeboxPlayer.getQueue().length===8);
    const queueBefore=await p.evaluate(()=>VibeboxPlayer.getQueue().map(s=>s.queueId));
    assert.equal(new Set(queueBefore).size,8);
    await p.getByRole('button',{name:'Shuffle',exact:true}).click();
    await p.waitForFunction(()=>Boolean(VibeboxPlayer.getCurrentSong()));
    await p.waitForFunction(()=>!document.querySelector('#player-audio').paused);
    assert.deepEqual(await p.evaluate(()=>VibeboxPlayer.getQueue().map(s=>s.queueId)),queueBefore);
    await post('/history/clear',{_token:token});
    assert.deepEqual(await ids({collection:'top'}),[]);
    assert.deepEqual(await ids({collection:'unplayed'}),[1,2,3,4]);
    const removed=await post('/library/bulk',{_token:token,action:'unfavorite','track[]':1});
    assert.equal((await removed.json()).updated,1);
    assert.deepEqual(await ids({collection:'favorite-artists'}),[]);
    assert.deepEqual(await p.evaluate(()=>VibeboxPlayer.getQueue().map(s=>s.queueId)),queueBefore);
    console.log('PASS Duplicate queue IDs, stable shuffled snapshot, and live results after History/Favorites deletion');
    for(const width of [320,390]) {
      const [m,mc]=await setup({viewport:{width,height:820},isMobile:true,hasTouch:true,reducedMotion:'reduce'});
      try {
        await login(m,'qa_member');
        for(const route of ['/library?view=grid','/library/smart','/library?q=nothing-matches']) {
          await m.goto(path(route));
          for(const theme of ['dark','light']) {
            await m.evaluate(t=>{document.documentElement.dataset.theme=t;},theme);
            assert.ok(await m.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),route+' '+theme);
          }
        }
        assert.equal(await m.getByText('No tracks match this view.',{exact:false}).count(),1);
      } finally {await mc.close();}
      console.log('PASS Mobile '+width+'px grid, builder, empty view, light/dark and reduced motion');
    }
  } finally {await b.close();}
}
run().catch(error=>{console.error(error.stack);process.exitCode=1;});
