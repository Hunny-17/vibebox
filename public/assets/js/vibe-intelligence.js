(function () {
  'use strict';
  var base = BASE_URL + '/recommendations/';
  var controller = null;
  var feedbackLabels = {more:'More like this',less:'Less like this',hide:'Hide from recommendations'};

  function el(tag, className, content) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (content) node.textContent = content;
    return node;
  }
  function button(label, action) {
    var node = el('button','',label);
    node.type='button';
    node.dataset.vibeAction=action;
    return node;
  }
  function card(song, feedback) {
    var node=el('article','home-song-card vibe-card');
    node.dataset.vibeTrack=song.id;
    var art=el('div','home-card-art');
    if (song.cover) {
      var img=el('img');
      img.src=song.cover; img.alt=''; img.loading='lazy';
      art.append(img);
    } else art.append(el('span','',song.title?.slice(0,1) || '?'));
    var play=button('','track');
    play.className='home-card-play';
    play.setAttribute('aria-label','Play '+song.title);
    play.innerHTML='<svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>';
    art.append(play);
    var copy=el('div','home-card-copy');
    copy.append(el('strong','',song.title),el('span','',song.artist),el('small','vibe-reason',song.why));
    node.append(art,copy);
    if (feedback) {
      var details=el('details','vibe-feedback');
      details.append(el('summary','','Feedback'));
      var actions=el('div','vibe-actions');
      Object.keys(feedbackLabels).forEach(function (key) { actions.append(button(feedbackLabels[key],key)); });
      details.append(actions); node.append(details);
    }
    return node;
  }
  async function send(action,id) {
    var res=await fetch(base+'feedback',{method:'POST',redirect:'error',cache:'no-store',signal:AbortSignal.timeout(8000),
      body:new URLSearchParams({_token:CSRF_TOKEN,action:action,song:String(id || '')})});
    var result=await res.json();
    if (!res.ok) throw new Error(result.error || 'Could not save.');
    return result;
  }
  function mixStatus(data, visibleKeys) {
    if (!data.enabled) return 'Personalization is off. Browse the catalog below.';
    if (!data.personal) return 'No personalized mixes yet. Browse the catalog below.';
    var missing = [];
    if (!visibleKeys.has('daily')) missing.push('Daily Mix');
    if (!visibleKeys.has('discovery')) missing.push('Discovery Mix');
    if (!missing.length) return '';
    return missing.join(' and ') + (missing.length === 1 ? ' is' : ' are') + ' not ready. There are not enough matching tracks yet.';
  }
  async function load(panel, preserveStatus) {
    if (controller) controller.abort();
    controller=new AbortController();
    var active=controller;
    var status=panel.querySelector('[data-vibe-status]'), target=panel.querySelector('[data-vibe-shelves]');
    try {
      var res=await fetch(base+'mixes',{cache:'no-store',redirect:'error',signal:AbortSignal.any([active.signal,AbortSignal.timeout(9000)])});
      if (!res.ok) throw new Error('Recommendations unavailable.');
      var data=await res.json();
      if (!panel.isConnected || active.signal.aborted) return;
      var fragment=document.createDocumentFragment(), visibleKeys=new Set();
      data.shelves.forEach(function (group) {
        if (!group.tracks.length || group.key==='catalog') return;
        visibleKeys.add(group.key);
        var shelf=el('section','vibe-shelf');
        shelf.dataset.vibeMix=group.key;
        shelf._vibeTracks=group.tracks;
        var heading=el('h3','signature-heading',group.title);
        var stamp=Array.from(panel.querySelectorAll('[data-signature-template]')).find(x=>x.dataset.signatureTemplate===group.key);
        if(stamp) heading.prepend(stamp.content.cloneNode(true));
        shelf.append(heading);
        var controls=el('div','vibe-actions');
        controls.append(button('Play','play'),button('Shuffle','shuffle'),button('Add to Queue','queue'));
        shelf.append(controls);
        var cards=el('div','home-shelf');
        group.tracks.forEach(function (song) { cards.append(card(song,data.feedback)); });
        shelf.append(cards);
        fragment.append(shelf);
      });
      var hadFeedbackFocus=target.contains(document.activeElement);
      target.replaceChildren(fragment);
      window.VibeboxSignature?.refresh();
      if (!preserveStatus) status.textContent=mixStatus(data,visibleKeys);
      if (hadFeedbackFocus) status.focus({preventScroll:true});
    } catch (error) {
      if (!active.signal.aborted && panel.isConnected) status.textContent='Recommendations unavailable. Catalog picks are listed below.';
    }
  }
  window.VibeboxRecommendations={feedback:send};
  function hydrate() {
    var panel=document.querySelector('[data-vibe-home]');
    if (panel && !panel.dataset.vibeReady) {
      panel.dataset.vibeReady='1';
      panel.querySelector('[data-vibe-status]').tabIndex=-1;
      load(panel);
    }
  }
  window.addEventListener('vibebox:dispose-page',function () { if (controller) controller.abort(); });
  window.addEventListener('vibebox:navigated',hydrate);
  hydrate();

  document.addEventListener('click',async function (event) {
    var homePlay=event.target.closest('[data-home-play]');
    if (homePlay && window.VibeboxPlayer) {
      var songs=Array.from(homePlay.closest('[data-home-shelf]').querySelectorAll('[data-home-play]'),function (item) {
        return {id:item.dataset.songId,title:item.dataset.title,artist:item.dataset.artist,src:item.dataset.src,cover:item.dataset.cover};
      });
      window.VibeboxPlayer.playSnapshot(songs,false,homePlay.dataset.songId);
      return;
    }
    var control=event.target.closest('[data-vibe-action]');
    if (!control) return;
    var page=control.closest('[data-vibe-home],[data-vibe-settings]');
    if (!page) return;
    var status=page.querySelector('[data-vibe-status]'), action=control.dataset.vibeAction;
    var shelf=control.closest('[data-vibe-mix]'), item=control.closest('[data-vibe-track]');
    var id=control.dataset.vibeId || (item && item.dataset.vibeTrack);
    if (shelf && ['play','shuffle','queue','track'].includes(action)) {
      var tracks=shelf._vibeTracks;
      if (action==='queue') status.textContent=(window.VibeboxPlayer?.appendSnapshot(tracks) || 0)+' tracks added to queue.';
      else window.VibeboxPlayer?.playSnapshot(tracks,action==='shuffle',id);
      return;
    }
    if (action==='reset' && !confirm('Reset all recommendation feedback?')) return;
    control.disabled=true;
    try {
      await send(action,id);
      if (!page.isConnected) return;
      status.textContent=action==='hide'?'Track hidden from recommendations.':'Recommendation preferences updated.';
      if (page.hasAttribute('data-vibe-home')) await load(page,true);
      else if (window.VibeboxNavigation) window.VibeboxNavigation.navigateTo(new URL(location.href),true);
      else location.reload();
    } catch (error) { if (page.isConnected) status.textContent=error.message; }
    finally { control.disabled=false; }
  });
})();
