(function () {
  'use strict';
  if(window.VibeboxIntelligentSearch) return;
  window.VibeboxIntelligentSearch=true;
  var mounted=new WeakSet();
  function mount() {
    var page=document.querySelector('[data-search-page]');
    if (!page || mounted.has(page)) return;
    mounted.add(page);
    var form=page.querySelector('[data-search-form]'), input=form.elements.q, options=page.querySelector('#is-options');
    var status=page.querySelector('[data-suggest-status]'), dialog=form.querySelector('dialog');
    var key='vibebox-search-history:'+page.dataset.scope;
    var timer,request,revision=0,items=[],current=-1;
    function read() {
      var data;
      try { data=JSON.parse(localStorage.getItem(key)); } catch (_) {}
      var cutoff=Date.now()-30*86400000;
      return {enabled:data?.enabled!==false,items:(Array.isArray(data?.items)?data.items:[]).filter(function (v) {
        return typeof v?.q==='string' && v.q.length<=120 && Number.isFinite(v.at) && v.at>=cutoff && v.at<=Date.now();
      }).slice(0,12)};
    }
    function write(data){try {localStorage.setItem(key,JSON.stringify(data));} catch (_) {}}
    function record(q) {
      q=q.trim();var data=read();if(!data.enabled || !q) return;
      data.items=[{q:q,at:Date.now()}].concat(data.items.filter(v=>v.q!==q)).slice(0,12);write(data);
    }
    function renderRecent() {
      var list=page.querySelector('[data-recent-list]');if(!list) return;
      var data=read();write(data);
      page.querySelector('[data-search-history]').checked=data.enabled;
      list.replaceChildren();
      data.items.forEach(function (v) {
        var li=document.createElement('li'),a=document.createElement('a'),del=document.createElement('button');
        a.href=BASE_URL+'/search?q='+encodeURIComponent(v.q);a.textContent=v.q;
        del.type='button';del.textContent='×';del.setAttribute('aria-label','Xóa '+v.q);
        del.addEventListener('click',function () {var d=read();d.items=d.items.filter(x=>x.q!==v.q);write(d);renderRecent();page.querySelector('[data-clear-search]').focus();});
        li.append(a,del);list.append(li);
      });
      if (!list.childElementCount) {var li=document.createElement('li');li.textContent='Chưa có tìm kiếm gần đây.';list.append(li);}
    }
    renderRecent();
    page.querySelector('[data-clear-search]')?.addEventListener('click',function(){var d=read();d.items=[];write(d);renderRecent();});
    page.querySelector('[data-search-history]')?.addEventListener('change',function(e){var d=read();d.enabled=e.target.checked;if(!d.enabled)d.items=[];write(d);renderRecent();});
    function draw(index) {
      current=index;
      Array.from(options.children).forEach((el,i)=>el.setAttribute('aria-selected',String(i===index)));
      if(index<0) input.removeAttribute('aria-activedescendant');
      else {input.setAttribute('aria-activedescendant','is-option-'+index);options.children[index].scrollIntoView({block:'nearest'});}
    }
    function close() {
      revision++;clearTimeout(timer);request?.abort();items=[];options.replaceChildren();options.hidden=true;
      input.setAttribute('aria-expanded','false');status.textContent='';draw(-1);
    }
    function navigate(url) {if(window.VibeboxNavigation) VibeboxNavigation.navigateTo(new URL(url,location.href),false);else location.href=url;}
    function choose(index) {var selected=items[index];if(!selected)return;record(input.value);close();navigate(selected.href);}
    input.addEventListener('input',function () {
      close();var q=input.value.trim();if(q.length<2)return;
      var ticket=revision;
      timer=setTimeout(async function () {
        request=new AbortController();var signal=request.signal;status.textContent='Đang tải gợi ý';
        try {
          var result=await fetch(BASE_URL+'/search/suggest?q='+encodeURIComponent(q),{signal:AbortSignal.any([signal,AbortSignal.timeout(7000)]),cache:'no-store'});
          if(!result.ok || result.redirected)throw new Error();
          var payload=await result.json();if(ticket!==revision || !page.isConnected)return;
          items=payload.items.filter(x=>new URL(x.href,location.href).origin===location.origin);
          items.forEach(function(item,index){var li=document.createElement('li');li.id='is-option-'+index;li.setAttribute('role','option');li.setAttribute('aria-selected','false');
            if(item.cover){var img=document.createElement('img');img.src=item.cover;img.alt='';img.width=32;img.height=32;li.append(img);}
            var name=document.createElement('span'),kind=document.createElement('small');name.textContent=item.label;kind.textContent=item.category;li.append(name,kind);
            li.addEventListener('mousedown',e=>e.preventDefault());li.addEventListener('click',()=>choose(index));options.append(li);});
          options.hidden=!items.length;input.setAttribute('aria-expanded',String(!!items.length));status.textContent=items.length?items.length+' gợi ý':'';
        } catch (_) {if(ticket===revision && !signal.aborted)status.textContent='Không tải được gợi ý.';}
      },250);
    });
    input.addEventListener('keydown',function(e){
      if(e.key==='Escape' && !options.hidden){e.preventDefault();e.stopPropagation();close();}
      if(!items.length)return;
      if(e.key==='ArrowDown' || e.key==='ArrowUp'){e.preventDefault();e.stopPropagation();draw(current<0?(e.key==='ArrowDown'?0:items.length-1):(current+(e.key==='ArrowDown'?1:-1)+items.length)%items.length);}
      if(e.key==='Enter' && current>=0){e.preventDefault();choose(current);}
    });
    page.addEventListener('focusout',function(e){if(e.target===input && !options.contains(e.relatedTarget))close();});
    var open=page.querySelector('[data-open-filters]');
    open.addEventListener('click',function(){close();dialog.showModal();});
    page.querySelector('[data-close-filters]').addEventListener('click',()=>dialog.close());
    dialog.addEventListener('close',()=>open.focus());
    page.querySelector('[data-reset-filters]').addEventListener('click',()=>dialog.querySelectorAll('input,select').forEach(e=>{e.value='';}));
    form.addEventListener('submit',function(e){
      e.preventDefault();close();if(dialog.open)dialog.close();record(input.value);
      var target=new URL(form.action);new FormData(form).forEach((v,k)=>{if(String(v).trim())target.searchParams.set(k,v);});navigate(target);
    });
    page.addEventListener('click',function(e){
      var quick=e.target.closest('[data-save-query]');if(quick)record(quick.dataset.saveQuery);
      var btn=e.target.closest('[data-search-snapshot],[data-search-play]');
      if(!btn || !window.VibeboxPlayer)return;
      e.stopPropagation();
      var rows=Array.from(btn.closest('[data-search-results]').querySelectorAll('[data-search-play]'));
      var snapshot=rows.map(function(b){var row=b.closest('[data-song-id]');return {id:row.dataset.songId,src:b.dataset.src,cover:b.dataset.cover,title:row.querySelector('.song-title').textContent,artist:row.querySelector('.song-artist').textContent};});
      if(btn.dataset.searchSnapshot==='queue')page.querySelector('[data-search-status]').textContent='Đã thêm '+VibeboxPlayer.appendSnapshot(snapshot)+' bài.';
      else VibeboxPlayer.playSnapshot(snapshot,btn.dataset.searchSnapshot==='shuffle',btn.closest('[data-song-id]')?.dataset.songId);
    });
    window.addEventListener('vibebox:dispose-page',close,{once:true});
  }
  mount();window.addEventListener('vibebox:navigated',mount);
})();
