(function () {
  'use strict';
  var root = BASE_URL + '/discover';
  var latest = null;
  var playback = null;

  function sectionUrl(section) {
    var url=new URL(root+'/results',location.href);
    ['kind','genre','days','song','album'].forEach(function (key) {
      var value=section.dataset['discover'+key[0].toUpperCase()+key.slice(1)];
      if (value) url.searchParams.set(key,value);
    });
    return url;
  }
  async function load(url, signal) {
    var response=await fetch(url,{cache:'no-store',signal:signal || AbortSignal.timeout(10000)});
    if (!response.ok || response.redirected) throw new Error('Could not load Discovery results.');
    return response.json();
  }
  function create(tag, text) {
    var node=document.createElement(tag);
    if (text) node.textContent=text;
    return node;
  }
  function button(text, action) {
    var node=create('button',text);
    node.type='button'; node.dataset.discoverAction=action;
    return node;
  }
  async function beyond() {
    var target=document.querySelector('[data-discover-beyond]');
    if (!target || target.dataset.ready) return;
    target.dataset.ready='1';
    if (latest) latest.abort();
    latest=new AbortController();
    try {
      var data=await load(root+'/results?kind=beyond',AbortSignal.any([latest.signal,AbortSignal.timeout(10000)]));
      if (!target.isConnected || !data.tracks.length) return;
      var section=create('section'), controls=create('div'), list=create('ul');
      section.className='discover-band'; section.dataset.discoverSection=''; section.dataset.discoverKind='beyond';
      controls.className='discover-actions';
      controls.append(button('Play','play'),button('Shuffle','shuffle'),button('Add to Queue','queue'));
      list.className='discover-tracks';
      data.tracks.forEach(function (track) {
        var item=create('li'), copy=create('div');
        item.dataset.discoverId=track.id; copy.className='discover-track-copy';
        copy.append(create('strong',track.title),create('span',track.artist),create('small',track.why));
        var link=create('a','Similar tracks');
        link.href=root+'?view=similar&song='+encodeURIComponent(track.id);
        var play=button('Play','track');
        play.setAttribute('aria-label','Play '+track.title);
        item.append(copy,play,link);
        if (data.feedback) {
          var details=create('details'), actions=create('div');
          actions.className='discover-actions';
          [['more','More like this'],['less','Less like this'],['hide','Hide']].forEach(function (entry) {
            var control=create('button',entry[1]); control.type='button'; control.dataset.discoverFeedback=entry[0]; actions.append(control);
          });
          details.append(create('summary','Feedback'),actions); item.append(details);
        }
        list.append(item);
      });
      section.append(create('h2','Beyond Your Favorites'),controls,list); target.append(section);
    } catch (error) {}
  }
  window.addEventListener('vibebox:navigated',beyond);
  window.addEventListener('vibebox:dispose-page',function () {
    if (latest) latest.abort();
    if (playback) playback.abort();
  });
  beyond();

  document.addEventListener('click',async function (event) {
    var control=event.target.closest('[data-discover-action],[data-discover-feedback]');
    if (!control) return;
    var section=control.closest('[data-discover-section]'), page=control.closest('[data-discover-page]');
    if (!section || !page || page.dataset.discoverSigned!=='1' || control.disabled) return;
    var status=page.querySelector('[data-discover-status]');
    var action=control.dataset.discoverAction;
    var row=control.closest('[data-discover-id]');
    control.disabled=true;
    status.textContent='';
    try {
      if (control.dataset.discoverFeedback) {
        if (!row) return;
        await window.VibeboxRecommendations.feedback(control.dataset.discoverFeedback,row.dataset.discoverId);
        if (!page.isConnected) return;
        if (control.dataset.discoverFeedback==='hide') {
          row.remove();
          status.textContent='Track hidden from recommendations.';
          var anchor=create('a',' Undo hide in Preferences');
          anchor.href=BASE_URL+'/recommendations/settings';
          status.append(anchor); status.focus({preventScroll:true});
        } else status.textContent='Feedback saved.';
        return;
      }
      if (!window.VibeboxPlayer) return;
      var selection=null;
      if (action!=='queue') {
        if (playback) playback.abort();
        selection=playback=new AbortController();
      }
      if (action==='radio') { window.VibeboxPlayer.radioFrom('song',Number(section.dataset.discoverSong)); return; }
      var url=sectionUrl(section);
      if (action==='track' && section.dataset.discoverKind!=='similar' && section.dataset.discoverKind!=='beyond') {
        url.searchParams.set('page',new URL(location.href).searchParams.get('page') || '1');
        url.searchParams.set('window','1');
      }
      var data=await load(url,selection?AbortSignal.any([selection.signal,AbortSignal.timeout(10000)]):undefined);
      if (!page.isConnected || selection?.signal.aborted) return;
      if (!data.tracks.length) { status.textContent='No playable tracks found.'; return; }
      if (action==='track' && !data.tracks.some(function (track) { return String(track.id)===row.dataset.discoverId; })) {
        status.textContent='This track is no longer available.'; return;
      }
      if (action==='queue') status.textContent=window.VibeboxPlayer.appendSnapshot(data.tracks)+' tracks added to queue.';
      else window.VibeboxPlayer.playSnapshot(data.tracks,action==='shuffle',action==='track'?row.dataset.discoverId:undefined);
    } catch (error) { if (page.isConnected && error.name!=='AbortError') status.textContent=error.message; }
    finally { control.disabled=false; }
  });
})();
