(function () {
  'use strict';
  var rootPath = new URL(BASE_URL + '/library', location.href).href;

  async function request(url, options) {
    var res = await fetch(url, Object.assign({ cache: 'no-store', redirect:'error', signal:AbortSignal.timeout(12000) }, options));
    var data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Request failed.');
    return data;
  }
  function options(select, values, chosen) {
    select.replaceChildren();
    values.forEach(function (value) {
      var option = new Option(value.label, value.key);
      option.disabled = value.enabled === false;
      select.add(option);
    });
    if (chosen !== undefined) select.value = chosen;
  }
  function label(text, control) {
    var node = document.createElement('label');
    node.append(text,control);
    return node;
  }
  function hydrate() {
    var page = document.querySelector('[data-library]');
    if (!page || page.dataset.ready) return;
    page.dataset.ready = '1';
    var status = page.querySelector('[data-library-status]');
    var builder = page.querySelector('[data-builder-form]');
    var filter = page.querySelector('[data-library-filter]');
    var bulk = page.querySelector('[data-library-bulk]');
    var busy = false, previewPage = 1, previewRevision = 0;
    function report(message) { if (page.isConnected) status.textContent = message; }
    function launch(url, replace) {
      if (window.VibeboxNavigation) window.VibeboxNavigation.navigateTo(url,replace);
      else location.href = url.href;
    }
    async function transact(button, work) {
      if (busy) return;
      busy = true;
      if (button) button.disabled = true;
      report('');
      try { await work(); } catch (error) { report(error.message || 'Request failed.'); }
      finally { busy = false; if (button) button.disabled = false; }
    }
    if (filter) filter.addEventListener('submit', function (event) {
      event.preventDefault();
      var next = new URL(filter.action);
      next.search = new URLSearchParams(new FormData(filter));
      launch(next,false);
    });
    function rowSong(row) {
      return {id:Number(row.dataset.id), title:row.dataset.title, artist:row.dataset.artist, src:row.dataset.src, cover:row.dataset.cover};
    }
    function selected() {
      return Array.from(bulk.querySelectorAll('input[name="track[]"]:checked'),function (input) { return rowSong(input.closest('[data-library-track]')); });
    }
    if (bulk) {
      var all = bulk.querySelector('[data-select-page]');
      var tracks = Array.from(bulk.querySelectorAll('input[name="track[]"]'));
      all.addEventListener('change',function () { tracks.forEach(function (input) { input.checked=all.checked; }); });
      bulk.addEventListener('change',function (event) {
        if (!event.target.matches('input[name="track[]"]')) return;
        var count=tracks.filter(function (input) { return input.checked; }).length;
        all.checked=count===tracks.length; all.indeterminate=count>0 && count<tracks.length;
      });
      bulk.addEventListener('submit',function (event) {
        event.preventDefault();
        var button=event.submitter;
        if (!button || !selected().length) { report('Select tracks first.'); return; }
        if (button.value==='unfavorite' && !confirm('Remove selected tracks from your favorites?')) return;
        var body=new FormData(bulk);
        body.set('action',button.value);
        transact(button,async function () {
          var data=await request(bulk.action,{method:'POST',body:body});
          if (!page.isConnected) return;
          if (button.value==='unfavorite' && (new URL(location.href).searchParams.get('favorites')==='1' ||
              new URL(location.href).searchParams.get('collection')==='favorite-artists')) {
            launch(new URL(location.href),true);
          } else report(data.updated+' tracks updated.');
        });
      });
    }
    var fields, list, add, preview, navigation;
    var operatorLabels = {contains:'Contains',is:'Is',unknown:'Unknown',before:'Before',since:'On or after',atLeast:'At least',atMost:'At most'};
    if (builder) {
      fields=JSON.parse(page.dataset.fields);
      list=builder.querySelector('[data-rule-list]');
      add=builder.querySelector('[data-rule-add]');
      preview=page.querySelector('[data-preview-rows]');
      navigation=page.querySelector('.smart-pagination');
      var saved=page.dataset.definition ? JSON.parse(page.dataset.definition) : null;
      if (saved) {
        ['match','sort','limit'].forEach(function (key) { builder.elements[key].value=saved[key]; });
        saved.rules.forEach(addRule);
      } else addRule({field:'title',op:'contains',value:''});
      add.addEventListener('click',function () {
        addRule({field:'title',op:'contains',value:''}); list.lastChild.querySelector('select').focus();
        builder.dispatchEvent(new Event('input'));
      });
      builder.addEventListener('submit',function (event) { event.preventDefault(); previewAt(1); });
      builder.addEventListener('input',function () {
        previewRevision++;
        page.querySelector('[data-library-play]').hidden=true;
        navigation.hidden=true;
        preview.replaceChildren();
      });
    }
    function addRule(rule) {
      if (list.children.length>=8) return;
      var row=document.createElement('div'), field=document.createElement('select'), op=document.createElement('select');
      var box=document.createElement('div'), remove=document.createElement('button');
      row.className='smart-rule';
      options(field,Object.keys(fields).map(function (key) {
        return {key:key,label:fields[key].label+(fields[key].enabled?'':' (unavailable)'),enabled:fields[key].enabled};
      }),rule.field);
      function operator(chosen) {
        options(op,fields[field.value].ops.map(function (key) { return {key:key,label:operatorLabels[key]}; }),chosen);
      }
      function value(start) {
        box.replaceChildren();
        if (op.value==='unknown') return;
        var type=fields[field.value].type;
        var control=document.createElement(type==='boolean'?'select':'input');
        if (type==='boolean') options(control,[{key:'true',label:'Favorite'},{key:'false',label:'Not a favorite'}],String(start ?? true));
        else {
          control.type=type==='date'?'date':type==='text'?'text':'number';
          if (control.type==='number') { control.min=0; control.max=type==='ratio'?100:10000000; }
          control.maxLength=100; control.required=true; control.value=start ?? '';
        }
        box.append(label('Value',control));
      }
      operator(rule.op); value(rule.value);
      field.addEventListener('change',function () { operator(); value(); });
      op.addEventListener('change',function () { value(); });
      remove.type='button'; remove.textContent='Remove'; remove.setAttribute('aria-label','Remove rule');
      remove.addEventListener('click',function () {
        if (list.children.length===1) return;
        row.remove(); add.disabled=false; add.focus();
        builder.dispatchEvent(new Event('input'));
      });
      row.append(label('Field',field),label('Operator',op),box,remove); list.append(row);
      add.disabled=list.children.length>=8;
    }
    function ruleSet() {
      return {version:1, match:builder.elements.match.value, sort:builder.elements.sort.value, limit:Number(builder.elements.limit.value),
        rules:Array.from(list.children,function (row) {
          var field=row.querySelector('select').value, op=row.children[1].querySelector('select').value;
          var input=row.children[2].querySelector('input,select');
          var type=fields[field].type;
          if (!fields[field].enabled) throw new Error('This rule requires opted-in playback data.');
          return {field:field,op:op,value:!input?null:type==='boolean'?input.value==='true':
            ['number','ratio'].includes(type)?Number(input.value):input.value};
        })};
    }
    function results(snapshot, pageNo) {
      var url=new URL(rootPath+'/results');
      if (builder) {
        if (!builder.reportValidity()) throw new Error('Complete the rules first.');
        var data=new URLSearchParams({rules:JSON.stringify(ruleSet()),page:String(pageNo || 1),
          snapshot:snapshot?'1':'0',_token:CSRF_TOKEN});
        return request(url,{method:'POST',body:data});
      }
      new URL(location.href).searchParams.forEach(function (value,key) { url.searchParams.set(key,value); });
      url.searchParams.set('page',String(pageNo || 1));
      if (snapshot) url.searchParams.set('snapshot','1');
      return request(url);
    }
    async function previewAt(number) {
      var revision=++previewRevision;
      try {
        var data=await results(false,number);
        if (!page.isConnected || revision!==previewRevision) return;
        preview.replaceChildren();
        data.rows.forEach(function (song) {
          var item=document.createElement('li');
          item.textContent=song.title+' · '+song.artist; item.dataset.previewId=song.id;
          preview.append(item);
        });
        previewPage=number;
        navigation.hidden=number===1 && !data.more;
        navigation.querySelector('[data-preview-step="-1"]').disabled=number===1;
        navigation.querySelector('[data-preview-step="1"]').disabled=!data.more;
        navigation.querySelector('[data-preview-page]').textContent='Page '+number;
        page.querySelector('[data-library-play]').hidden=!data.rows.length;
        report(data.rows.length?'':'No tracks match these rules.');
      } catch (error) { if (revision===previewRevision) report(error.message); }
    }
    page.addEventListener('click',function (event) {
      var button=event.target.closest('button');
      if (!button) return;
      if (button.hasAttribute('data-library-track-play')) {
        var song=rowSong(button.closest('[data-library-track]'));
        var visible=Array.from(page.querySelectorAll('[data-library-track]'),rowSong);
        window.VibeboxPlayer?.playSnapshot(visible,false,song.id);
      } else if (button.hasAttribute('data-queue-selected')) {
        var songs=selected();
        var count=window.VibeboxPlayer?.appendSnapshot(songs) || 0;
        report(count ? count+' tracks added to queue.' : 'Select tracks first.');
      } else if (button.dataset.snapshot) {
        transact(button,async function () {
          var data=await results(true);
          if (!page.isConnected) return;
          if (!data.rows.length) { report('No tracks match.'); return; }
          if (button.dataset.snapshot==='queue') report((window.VibeboxPlayer?.appendSnapshot(data.rows) || 0)+' tracks added to queue.');
          else window.VibeboxPlayer?.playSnapshot(data.rows,button.dataset.snapshot==='shuffle');
        });
      } else if (button.dataset.previewStep) previewAt(Math.max(1,previewPage+Number(button.dataset.previewStep)));
      else if (button.dataset.builderSave) {
        var action=button.dataset.builderSave;
        if (action==='delete' && !confirm('Delete this smart playlist?')) return;
        transact(button,async function () {
          if (action==='save' && !builder.reportValidity()) return;
          var body=new FormData();
          body.set('_token',CSRF_TOKEN); body.set('action',action);
          body.set('id',builder.elements.id.value);
          if (action==='save') { body.set('name',builder.elements.name.value); body.set('rules',JSON.stringify(ruleSet())); }
          var data=await request(rootPath+'/smart',{method:'POST',body:body});
          if (!page.isConnected) return;
          var target=new URL(rootPath+'/smart');
          if (data.id) target.searchParams.set('id',data.id);
          launch(target,false);
        });
      }
    });
  }
  window.addEventListener('vibebox:navigated',hydrate);
  hydrate();
})();
