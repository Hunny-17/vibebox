(()=>{
'use strict';
const icons = {
  brand:'<path d="M3 10v4m4-8v12m5-15v18m5-15v12m4-8v4"/>',
  search:'<circle cx="10.7" cy="10.7" r="6.7"/><path d="m16 16 4 4"/>',
  music:'<path d="M9 18V5l11-2v13M9 9l11-2"/><ellipse cx="6" cy="18" rx="3" ry="2"/><ellipse cx="17" cy="16" rx="3" ry="2"/>',
  artist:'<circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2"/>',
  album:'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/><path d="M7 12a5 5 0 0 1 5-5"/>',
  sliders:'<path d="M4 7h5m4 0h7M4 17h9m4 0h3"/><circle cx="11" cy="7" r="2"/><circle cx="15" cy="17" r="2"/>',
  clock:'<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
  x:'<path d="m6 6 12 12M18 6 6 18"/>',
  sun:'<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>',
  moon:'<path d="M20.7 15.4A8.4 8.4 0 0 1 8.6 3.3 9 9 0 1 0 20.7 15.4Z"/>',
  sparkles:'<path d="M11 2.5 13 8l5.5 2-5.5 2-2 5.5L9 12l-5.5-2L9 8l2-5.5ZM19 14v6m-3-3h6M5 3v4M3 5h4"/>',
  chevron:'<path d="m9 6 6 6-6 6"/>',
  open:'<path d="M7 17 17 7M7 7h10v10"/>',
  pulse:'<path d="M3 12h4l2.5-6 4.5 12 2.5-6H21"/>',
  key:'<path d="M3 13h18v6H3zM7 13V7h3v6m4 0V7h3v6"/>'
};

const esc=s=>String(s??"").replace(/[&<>"']/g,m=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[m]));
const moreIcons={
  home:'<path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/>',
  users:'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 4a4 4 0 0 1 0 8m6 9v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/>',
  compass:'<circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/>',
  heart:'<path d="M20.8 8.6c0 4-8.8 10-8.8 10S3.2 12.6 3.2 8.6a4.6 4.6 0 0 1 8.8-2 4.6 4.6 0 0 1 8.8 2z"/>',
  bookmark:'<path d="M6 4h12v16l-6-4-6 4z"/>',
  bell:'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/>',
  shield:'<path d="m12 3 8 4v5c0 5-8 9-8 9s-8-4-8-9V7z"/><path d="m9 12 2 2 4-4"/>',
  plus:'<path d="M12 5v14M5 12h14"/>',
  play:'<path d="m9 5 12 7-12 7z" fill="currentColor" stroke="none"/>',
  pause:'<path d="M9 5v14m6-14v14" stroke-width="3.4"/>',
  prev:'<path d="M6 5v14m13-14-10 7 10 7z" fill="currentColor"/>',
  next:'<path d="M18 5v14M5 5l10 7-10 7z" fill="currentColor"/>',
  queue:'<path d="M4 5h16M4 10h16M4 15h10M4 20h10m5-5v6m-3-3h6"/>',
  comment:'<path d="M20 11.5a8 8 0 0 1-8 8 8.5 8.5 0 0 1-3.8-.9L4 20l1.4-4.2A8 8 0 1 1 20 11.5Z"/>',
  share:'<path d="M12 16V3m-5 5 5-5 5 5M5 12v8h14v-8"/>',
  check:'<path d="m5 12 4 4L19 6"/>',
  more:'<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
  globe:'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c4 4 4 14 0 18-4-4-4-14 0-18"/>',
  lock:'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
  volume:'<path d="M3 9h4l5-5v16l-5-5H3zM16 8a6 6 0 0 1 0 8m3-11a10 10 0 0 1 0 14"/>',
  mute:'<path d="M3 9h4l5-5v16l-5-5H3zM16 9l5 6m0-6-5 6"/>',
  left:'<path d="m14 6-6 6 6 6"/>',
  flag:'<path d="M5 21V3c5-4 9 4 14 0v12c-5 4-9-4-14 0"/>',
  eyeoff:'<path d="m3 3 18 18M10 10a3 3 0 0 0 4 4M6 6c-3 2-4 6-4 6s4 7 10 7c2 0 4-.6 5-1.5M10 5h2c6 0 10 7 10 7s-1 3-4 5"/>',
  edit:'<path d="m14 5 5 5M4 20l5-1L21 7l-5-5L4 14z"/>',
  reset:'<path d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5"/>',
  info:'<circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10v.2"/>',
  link:'<path d="m10 13 4-4M8 16l-2 2a4 4 0 0 1-6-6l4-4a4 4 0 0 1 6 0m4 0 2-2a4 4 0 0 1 6 6l-4 4a4 4 0 0 1-6 0" transform="translate(1 0) scale(.91)"/>'
};
Object.assign(icons,moreIcons);
const ico=(name)=>'<svg class="ico" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">'+(icons[name]||icons.music)+'</svg>';

const format=s=>Math.floor(s/60)+':'+String(Math.floor(s%60)).padStart(2,'0');
function heading(title,sub,action=''){return '<div class="page-heading between"><div class="min0"><h1>'+title+'</h1>'+(sub?'<p>'+sub+'</p>':'')+'</div>'+action+'</div>'}
const empty=(title,body,btn='')=>'<div class="panel empty">'+sig('discovery',true)+'<h3>'+title+'</h3><p>'+body+'</p>'+btn+'</div>';
function sig(name){return document.querySelector('.vb-social template')?.content.querySelector('[data-signature="'+name+'"]')?.outerHTML||''}
const unique=a=>[...new Set(a.filter(Boolean))];
const fold=s=>s.toLowerCase().normalize('NFD').replace(/\p{M}/gu,'').replaceAll('đ','d');
function score(a,b){
 const stats=['genre','artists','tracks'].map(k=>{
   const common=a[k].filter(x=>b[k].includes(x)), count=new Set([...a[k],...b[k]]).size;
   return {common,value:count?Math.round(100*common.length/count):null}
 });
 const parts=stats.map(x=>x.value);
 return {g:stats[0].common,a:stats[1].common,t:stats[2].common,parts,total:parts.includes(null)?null:Math.round(parts.reduce((x,y)=>x+y)/3)}
}
if(typeof module==='object'){module.exports={score,fold};return}
let dispose=()=>{};
window.addEventListener('vibebox:dispose-page',()=>dispose());
window.addEventListener('vibebox:navigated',mount);
mount();
function mount(){
 dispose();
 const root=document.querySelector('.vb-social');
 if(!root)return;
 const $=s=>root.querySelector(s),content=$('[data-content]'),modal=$('dialog');
 const controller=new AbortController(), {signal}=controller;
 const me=Number(root.dataset.account),player=window.VibeboxPlayer,media=player.media;
 const params=new URLSearchParams(location.search),page=params.get('view')||'feed',target=Number(params.get('id'));
 const url=(view,id='',filter='')=>BASE_URL+'/community?'+new URLSearchParams({view,id,filter});
 const go=(view,id,filter)=>{modal.close();window.VibeboxNavigation.navigateTo(new URL(url(view,id,filter),location.href),false)};
 const state={page,filter:params.get('filter')||'all',dnaMode:'wave',dnaGenre:'All',limit:10,selected:{},moments:{},drafts:{},commentsOpen:new Set(),compare:'both',matchPerson:String(target),search:'',genre:'All'};
 const waves=new Map(),visible=new Set();
 let data,people,artists,frame,drag,busy=false,revision=0;
 const listeners=()=>Object.keys(people).filter(k=>k!=='me');
 const person=id=>people[id],track=id=>data.songs[id],itemTracks=p=>data.items[p.item].ids;
 const artistName=id=>id,artOf=t=>t.cover,duration=t=>t.duration;
 const picture=src=>src?' style="--picture:url(&quot;'+esc(src)+'&quot;)"':'';
 const cover=(src,size='')=>'<span aria-hidden="true" class="cover '+size+'"'+picture(src)+'></span>';
 const avatar=(id,size='')=>{
   const u=person(id);
   return '<span class="avatar '+size+'"'+(u.avatar?' style="background-image:url(&quot;'+esc(u.avatar)+'&quot;)"':'')+'>'+(!u.avatar?esc([...u.name][0]?.toUpperCase()):'')+'</span>'
 };
 const key=id=>Number(id)===me?'me':String(id);
 const current=()=>Number(player.getCurrentSong()?.id);
 const seconds=id=>current()===+id?media.currentTime||0:0;
 const local=p=>itemTracks(p).includes(state.selected[p.id])?state.selected[p.id]:p.clip||itemTracks(p)[0];
 const matchStats=id=>score(people.me,people[id]);
 const post=id=>state.posts.find(p=>p.id===Number(id));
 function profileLink(id){return '<button class="author-name" data-profile="'+id+'">'+esc(people[id].name)+'</button>'}
 const followBtn=(id,full=false)=>'<button class="btn '+(state.following.has(id)?'outline':'soft')+'" data-follow="'+id+'" aria-pressed="'+state.following.has(id)+'">'+(full?ico(state.following.has(id)?'check':'plus'):'')+(state.following.has(id)?'Following':'Follow')+'</button>';
 function trackRow(t){return '<div class="track-row">'+cover(artOf(t),'small')+'<div class="grow min0"><div class="track-name truncate">'+esc(t.title)+'</div><div class="track-artist truncate">'+esc(artistName(t.artist))+'</div></div><span class="small muted">'+format(t.duration)+'</span><button class="iconbtn" data-add-track="'+t.id+'" aria-label="Queue '+esc(t.title)+'">'+ico('queue')+'</button><button class="iconbtn selected" data-play-track="'+t.id+'" aria-label="Play '+esc(t.title)+'">'+ico('play')+'</button></div>'}
 function personRow(id){let u=person(id);return '<div class="person-row"><button data-profile="'+id+'" aria-label="View '+esc(u.name)+'" style="padding:0">'+avatar(id)+'</button><div class="grow"><button class="author-name truncate" style="display:block;max-width:100%" data-profile="'+id+'">'+esc(u.name)+'</button><small class="truncate">'+esc(u.genre.slice(0,2).join(' · ')||u.handle)+'</small></div>'+(id==='me'?'':followBtn(id))+'</div>'}
 function prepare(result){
   data=result;
   people=data.people;
   people.me=people[me];delete people[me];
   state.prefs=data.prefs;
   state.following=new Set(data.edges.filter(([id])=>id===me).map(([,id])=>key(id)));
   state.posts=data.posts;
   for(const p of state.posts){
     p.liked=!!p.liked;p.saved=!!p.saved;
     p.user=key(p.uid);p.kind=p.original?'repost':p.item.split(':')[0];p.time=p.created;p.text=p.caption;
     for(const c of p.comments)Object.assign(c,{u:key(c.uid),text:c.body,at:c.offset_ms===null?null:c.offset_ms/1000})
   }
   for(const [id,u] of Object.entries(people)){
     const n=id==='me'?me:+id;
     u.handle='@'+u.name;u.first=u.name.split(' ')[0];u.bio=u.bio||'';
     u.genre=unique(u.tracks.map(i=>track(i).genre));
     u.artists=unique(u.tracks.map(i=>track(i).artist));
     u.art=track(u.tracks[0]||(n===target||id==='me'?data.items[data.pins[0]]?.ids[0]:0))?.cover||'';
     u.followers=data.edges.filter(([,v])=>v===n).length;
     u.following=data.edges.filter(([v])=>v===n).length;
     if(id!=='me')u.match=!!(people.me.match&&u.match)
   }
   artists=unique(Object.values(data.songs).map(t=>t.artist));
 }
 function musicCard(p){
   const x=data.items[p.item],t=track(local(p)),name=x.name,art=t.cover,subtitle=t.artist+' · '+format(t.duration);
 return '<div class="music-card"><button class="cover-button" data-play-item="'+p.id+'" aria-label="Play '+esc(name)+'">'+cover(art,p.song?'':'large')+'<span class="play-overlay">'+ico('play')+'</span></button><div class="grow"><div class="eyebrow">'+p.kind+'</div><h3>'+esc(name)+'</h3><p>'+esc(subtitle)+'</p><div class="flex wrap"><button class="btn primary" data-play-item="'+p.id+'">'+ico('play')+'Play</button><button class="btn outline" data-queue-item="'+p.id+'">'+ico('queue')+'Queue</button></div></div></div>'}

 function repostNote(p){
   if(!p.original)return '';
   return '<div class="re-note">'+ico('repost')+profileLink(key(p.author))+' <button class="link" data-detail="'+p.original+'">Original share</button><p>'+esc(p.source)+'</p>'+
     (p.clip?'<button class="stamp" data-clip="'+p.id+'">'+ico('play')+esc(track(p.clip).title)+' · '+format(p.offset_ms/1000)+'–'+format(Math.min(track(p.clip).duration,p.offset_ms/1000+15))+'</button>':'')+'</div>'
 }
 function repostControl(p){
 if(p.original||p.user==='me'||p.audience!=='public')return ''
 let on=!!p.repost,label=on?'Reposted':'Repost'
 return `<button class="post-action ${on?'reposted':''}" data-repost="${p.id}" aria-pressed="${on}" aria-label="${label}" title="${label}">${ico('repost')}<span>${label}</span></button>`
}

 function postHtml(p){let u=people[p.user],open=state.commentsOpen.has(p.id);return '<article class="panel post" data-post="'+p.id+'">'+repostNote(p)+'<div class="between"><div class="post-author"><button data-profile="'+p.user+'" aria-label="View '+esc(u.name)+'" style="padding:0">'+avatar(p.user)+'</button><div class="min0">'+profileLink(p.user)+' <span class="muted small">shared a '+p.kind+'</span><div class="post-meta">'+esc(u.handle)+' · '+esc(p.time)+' · '+ico(p.audience==='public'?'globe':p.audience==='followers'?'users':'lock')+' '+(p.audience==='public'?'Public':p.audience==='followers'?'Followers':'Only me')+'</div></div></div><button class="iconbtn" data-post-menu="'+p.id+'" aria-label="Post options">'+ico('more')+'</button></div><p class="post-caption">'+esc(p.text)+'</p>'+'<div class="audio-wrap">'+musicCard(p)+sound(p)+'</div><div class="post-actions"><button class="post-action '+(p.liked?'liked':'')+'" data-like="'+p.id+'" aria-label="Like post" aria-pressed="'+p.liked+'">'+ico('heart')+'<span>'+p.likes+'</span></button><button class="post-action" data-comments="'+p.id+'" aria-expanded="'+open+'" aria-label="Comments">'+ico('comment')+'<span>'+p.comments.length+'</span></button>'+repostControl(p)+'<button class="post-action" data-share="'+p.id+'">'+ico('share')+'<span>Share</span></button><button class="post-action '+(p.saved?'saved':'')+'" style="margin-left:auto" data-save="'+p.id+'" aria-label="Save share" aria-pressed="'+p.saved+'">'+ico('bookmark')+'<span>'+(p.saved?'Saved':'Save')+'</span></button></div>'+(open?comments(p):'')+'</article>'}
 function feedPage(){let posts=state.posts;return heading('Community','Discover music through the people you connect with.','<button class="btn primary" data-compose>'+ico('plus')+'Share music</button>')+'<div class="page-grid"><div class="feed-column"><section class="landing-feature"><div class="hero-art"></div><div class="hero-content"><div class="hero-label flex">'+ico('sparkles')+' MUSIC DISCOVERY</div><h2>Find listeners with<br>your music taste.</h2><button class="btn primary" data-nav="discover">Find people '+ico('chevron')+'</button></div></section><div class="panel composer">'+avatar('me')+'<button class="composer-input" data-compose>Share something you love listening to…</button><button class="iconbtn selected" data-compose aria-label="Share a song">'+ico('music')+'</button></div><div class="tabs" role="tablist" aria-label="Feed filter">'+[['all','For you'],['following','Following'],['mine','My activity']].map(([k,v])=>'<button class="tab" role="tab" aria-selected="'+(state.filter===k)+'" data-feed-filter="'+k+'">'+v+'</button>').join('')+'</div>'+(posts.length?posts.map(postHtml).join(''):empty('No shares yet','Music posts will appear here when you share or follow people.','<button class="btn primary" data-compose>Share music</button>'))+'</div>'+rightRail()+'</div>'}
 function rightRail(){let id=listeners().find(i=>people[i].match&&matchStats(i).total!=null),score=id?matchStats(id).total:0;let matchContent=id?'<div class="match-preview"><div class="between"><div class="avatar-pair">'+avatar('me')+avatar(id)+'</div><div class="match-score">'+score+'%</div></div><div><b>You & '+esc(people[id].first)+'</b><div class="small muted">Music compatibility</div></div><div class="line-progress"><i style="width:'+score+'%"></i></div><button class="btn outline" data-match="'+id+'">Explore match '+ico('chevron')+'</button></div>':'<p class="muted small">No available matches.</p>';return '<aside class="right-column"><section class="panel right-panel"><div class="between"><div class="flex">'+sig('made-for-you')+'<h2 class="section-title">Taste Match</h2></div><button class="iconbtn" data-nav="match" aria-label="Taste Match details">'+ico('open')+'</button></div>'+matchContent+'</section><section class="panel right-panel"><div class="between"><h2 class="section-title">Suggested people</h2><button class="link" data-nav="discover">See all</button></div>'+(listeners().filter(id=>!state.following.has(id)).slice(0,4).map(personRow).join('')||'<p class="muted small">No additional suggestions.</p>')+'</section><section class="panel right-panel"><div class="between"><h2 class="section-title">Your space</h2></div><button class="flex" data-nav="mine" style="padding:0;text-align:left;width:100%">'+sig('listening-insights')+'<span class="grow"><b class="small">Music profile</b><small style="display:block">Your favorites & taste</small></span>'+ico('chevron')+'</button><div class="divider"></div><button class="flex" data-nav="privacy" style="padding:0;text-align:left;width:100%">'+ico('shield')+'<span class="grow"><b class="small">Privacy center</b><small style="display:block">'+(state.prefs.public?'Public profile':'Private by default')+'</small></span>'+ico('chevron')+'</button></section></aside>'}

function profilePage(id){let u=person(id),mine=id==='me';let posts=state.posts,count=u.followers;return (mine?'':'<button class="link flex"  style="margin-bottom:14px" data-nav="discover">'+ico('left')+'Discover people</button>')+'<div class="page-grid"><div class="feed-column"><section class="panel"><div class="profile-banner "'+picture(u.art)+'></div><div class="profile-body" '+(mine?'id="owner-header" data-layout="cover"':'')+'><div class="profile-top">'+avatar(id,'lg')+'<div class="flex wrap owner-actions">'+(mine?'<button class="btn outline" data-edit-profile>'+ico('edit')+'Edit profile</button><button class="iconbtn" data-nav="privacy" aria-label="Privacy settings">'+ico('shield')+'</button>':followBtn(id,true)+'<button class="iconbtn" data-person-menu="'+id+'" aria-label="Profile options">'+ico('more')+'</button>')+'</div></div><div class="profile-info"><div class="flex wrap"><h1>'+esc(u.name)+'</h1>'+(mine?'<span class="pill">'+ico(state.prefs.public?'globe':'lock')+(state.prefs.public?'Public':'Private')+'</span>':'')+'</div><p class="muted small" style="margin:6px 0 11px">'+esc(u.handle)+' · Music lover</p><p>'+esc(u.bio)+'</p><div class="profile-stats"><button data-social-list="'+id+':followers"><b>'+count+'</b><small>Followers</small></button><button data-social-list="'+id+':following"><b>'+(u.following)+'</b><small>Following</small></button><div><b>'+u.tracks.length+'</b><small>Favorites</small></div></div></div></div></section>'+(u.recent?'<section class="panel profile-section"><h2 class="section-title">Recently played</h2>'+trackRow(track(u.recent))+'</section>':'')+spotlight(id)+(mine?'<div class="notice">'+ico('shield')+'<span>This is your owner view. Listening history and music taste stay private unless you allow sharing.</span></div>':'')+(mine?dnaList():'<section class="panel profile-section"><h2 class="section-title flex">'+sig('listening-insights')+'Music DNA</h2><div class="shared-tags">'+u.genre.map(g=>'<span class="pill">'+esc(g)+'</span>').join('')+'</div><h2 class="section-title section-head" style="margin-top:24px">Favorite tracks</h2>'+u.tracks.slice(0,4).map(t=>trackRow(track(t))).join('')+'</section>')+(!mine&&u.match?'<button class="btn primary" data-match="'+id+'">'+ico('sparkles')+'Compare music taste</button>':'')+'<h2 class="section-title">Shared music</h2>'+(posts.length?posts.map(postHtml).join(''):empty('No posts yet','Shared songs and playlists will appear here.',mine?'<button class="btn primary" data-compose>Share music</button>':''))+'</div>'+rightRail()+'</div>'}
function spotlight(id){
 let own=id==='me',pins=data.pins
 return `<section class="panel profile-section"><div class="between pins-head"><h2 class="section-title flex">${sig('hidden-gems')}Spotlight</h2>${own?'<button class="link" data-pin-edit>Manage · '+pins.length+'/3</button>':''}</div><div class="pins">${pins.map(key=>{let x=data.items[key],t=track(x.ids[0]);return `<button class="pin-tile" data-pin-play="${key}"><span class="cover"${picture(t.cover)}><i>${ico('play')}</i></span><b class="truncate">${esc(x.name)}</b><small class="truncate">${esc(t.artist)}</small></button>`}).join('')}</div>${pins.length||!own?'':'<button class="btn soft" data-pin-edit>Pin music</button>'}</section>`
}

function dnaList(){
 const all=people.me.tracks.map(track)
 const genre=t=>t.genre||''
 const list=all.filter(t=>state.dnaGenre==='All'||genre(t)===state.dnaGenre)
 return `<section class="panel profile-section dna-fav" id="dna-favorites">
 <div class="between wrap"><h2 class="section-title flex">${sig('listening-insights')}Music DNA</h2><div class="dna-choice" role="group" aria-label="Favorite tracks view">${[['wave','Waveform'],['compact','Compact']].map(([key,v])=>`<button data-dmode="${key}" aria-pressed="${state.dnaMode===key}">${v}</button>`).join('')}</div></div>
 <div class="shared-tags">${['All',...people.me.genre].map(g=>`<button class="pill" data-dgenre="${esc(g)}" aria-pressed="${state.dnaGenre===g}">${esc(g)}</button>`).join('')}</div>
 <div class="between wrap fav-title"><h2 class="section-title">Favorite tracks <small>${list.length}</small></h2>${list.length?`<button class="link flex" data-dqueue="${list.map(t=>t.id).join(',')}">${ico('queue')}Queue all</button>`:''}</div>
 ${list.length?list.slice(0,state.limit).map(t=>state.dnaMode==='wave'?favWave(t,genre(t)):trackRow(t)).join(''):'<p class="muted">No favorite tracks in this genre yet.</p><button class="link" data-dgenre="All">Show all favorites</button>'}
 ${list.length>state.limit?'<button class="link" data-more-dna>More favorites</button>':''} </section>`
}
function favWave(t,g){
 const bars='',len=duration(t),pos=seconds(t.id)
 const friends=[...state.following].filter(k=>people[k].tracks.includes(t.id))
 return `<article class="sound fav-wave" data-sound="${t.id}" style="--pct:${100*pos/(len||1)}%">
 <div class="fav-head">${cover(artOf(t))}<div class="flex min0"><button class="player-play" data-dna-play="${t.id}" aria-label="Play ${esc(t.title)}">${ico('play')}</button>
 <div class="grow"><small class="truncate">${esc(t.artist)}</small><h3 class="truncate">${esc(t.title)}</h3></div><span class="fav-genre">${esc(g)}</span></div></div>
 <div class="wave">${bars}<div class="hover-ink">${bars}</div><div class="ink">${bars}</div><i class="needle"></i><span class="readout"></span><input type="range" step="0.01" min="0" max="${len}" value="${pos}" aria-label="Seek ${esc(t.title)}" data-wave="${t.id}"></div>
 <div class="fav-foot"><span><strong>${format(pos)}</strong> / ${format(len)}</span>
 ${friends.length?`<button class="fav-friends" aria-label="Also liked by ${friends.map(k=>esc(people[k].name)).join(', ')}" data-friends="${t.id}">${friends.map(k=>avatar(k,'xs')).join('')}<span>Also liked by ${friends.map(k=>esc(people[k].first)).join(' & ')}</span></button>`:''}
 <button class="iconbtn" data-add-track="${t.id}" title="Add to Queue" aria-label="Queue ${esc(t.title)}">${ico('queue')}</button></div></article>`
}

function sound(p){
 const ids=itemTracks(p),id=local(p),t=track(id),pos=seconds(id),len=duration(t),bars=''
 if(!len)return '<div class="sound">Duration unavailable</div>';const marks=p.comments.filter(c=>c.song===id&&Number.isFinite(c.at))
 const slots=[]
 const dots=marks.map(c=>{let pct=100*c.at/len,level=slots.findIndex(row=>row.every(n=>Math.abs(pct-n)>14))
 if(level<0){level=slots.length;slots.push([])}slots[level].push(pct)
 return `<button class="marker" style="--at:${pct}%;margin-top:${level*30}px" data-jump="${id}" data-at="${c.at}" data-thread="${p.id}" title="${esc(people[c.u].name+' · '+format(c.at)+' — '+c.text)}" aria-label="Jump to ${format(c.at)}, ${esc(c.text)}">${avatar(c.u,'xs')}</button>`}).join('')
 return `<section class="sound" data-sound="${id}" style="--pct:${100*pos/(len||1)}%"><div class="sound-top">${ids.length>1?`<select aria-label="Track for waveform" data-wave-select="${p.id}">${ids.map((k,i)=>`<option value="${k}" ${k===id?'selected':''}>${i+1}. ${esc(track(k).title)}</option>`).join('')}</select>`:'<b>Track preview</b>'}<span><strong>${format(pos)}</strong> / ${format(len)}</span></div>
 <div class="wave">${bars}<div class="hover-ink">${bars}</div><div class="ink">${bars}</div><i class="needle"></i><span class="readout"></span><input type="range" step="0.01" min="0" max="${len}" value="${pos}" aria-label="Seek ${esc(t.title)}" data-wave="${id}"></div>
 ${dots?'<div class="markers" style="height:'+slots.length*30+'px">'+dots+'</div>':''}
 <div class="sound-bottom"><button data-moment="${p.id}">${ico('comment')}Comment at ${format(pos)}</button></div></section>`
}
function comments(p){
 let mark=state.moments[p.id],draft=state.drafts[p.id]||''
 return `<div class="comment-box">${p.comments.map(c=>`<div class="comment">${avatar(c.u,'xs')}<div class="grow"><b class="small">${esc(people[c.u].name)}</b>${c.song?`<button class="stamp" data-jump="${c.song}" data-at="${c.at}" data-thread="${p.id}">${esc(track(c.song).title)} · ${format(c.at)}</button>`:''}<p>${esc(c.text)}</p></div></div>`).join('')}
 <form class="stack" data-comment-form="${p.id}">${mark?`<label class="stamp-line"><input name="timed" type="checkbox" checked>Attach ${esc(track(mark.song).title)} · ${format(mark.at)}</label>`:''}<div class="comment-form"><input class="field" name="comment" aria-label="Write a comment" placeholder="Write a comment…" maxlength="240" value="${esc(draft)}" required><button class="btn primary" type="submit">Send</button></div></form></div>`
}

function discoverPage(){
const q=fold(state.search.trim()),genre=state.genre
const ids=listeners().filter(i=>{const u=people[i];return (genre==='All'||u.genre.includes(genre))&&fold([u.handle,...u.genre,...u.artists,...u.tracks.map(t=>track(t).title)].join(' ')).includes(q)})
const acts=artists.filter(a=>fold(a).includes(q)).map(id=>Object.values(data.songs).find(t=>t.artist===id&&(genre==='All'||t.genre===genre))).filter(Boolean)
const reasons={},favPick={}
for(const id of ids){
 const u=people[id],both=u.match?matchStats(id).t:[]
 favPick[id]=both[0]||u.tracks[0]
 reasons[id]=both.length?'You share '+both.length+' favorite tracks.':u.tracks.length?'From their shared favorites.':'Public music profile.'
}
let featured=ids.find(k=>people[k].match&&matchStats(k).total!==null&&favPick[k]),rest=ids.filter(k=>k!==featured),spot=''
if(featured){
let u=people[featured],s=matchStats(featured),t=track(favPick[featured])
spot=`<section class="spot "${picture(u.art)}><div><div class="eyebrow flex">${sig('made-for-you')} ${s.total}% TASTE MATCH</div><h2>${profileLink(featured)}</h2><p>${reasons[featured]}<br>Try <b>${esc(t.title)}</b> by ${esc(t.artist)}.</p><div class="flex wrap actions"><button class="btn" data-match="${featured}">${ico('sparkles')}Compare taste</button>${followBtn(featured,true)}</div></div><button class="sleeve" data-play-track="${t.id}" aria-label="Preview ${esc(t.title)}">${cover(artOf(t))}<span class="play-overlay">${ico('play')}</span></button></section>`
}
return `<div class="vhead"><h1>Discover people</h1><div class="searchfield">${ico('search')}<input id="peopleSearch" aria-label="Search listeners, artists or tracks" placeholder="Listener, artist or track…" value="${esc(state.search)}"><button class="iconbtn" data-clear-search aria-label="Clear search">${ico('x')}</button></div></div><div class="filters" aria-label="Filter by genre">${['All',...unique(Object.values(data.songs).map(t=>t.genre))].map(g=>`<button class="btn outline" data-genre="${esc(g)}" aria-pressed="${genre===g}">${g==='All'?'All genres':esc(g)}</button>`).join('')}</div><div id="discoverResults">${spot}
${rest.length?`<h2 class="subhead">${sig('discovery')}Listener picks</h2><div class="vgrid">${rest.map((k,i)=>{let u=people[k],t=track(favPick[k]);return `<article class="panel listener" style="--lag:${i*55}ms"><button class="backdrop "${picture(u.art)} ${u.match?'data-match':'data-profile'}="${k}"><span class="badge">${u.match&&matchStats(k).total!==null?ico('sparkles')+matchStats(k).total+'% match':ico('artist')+'View profile'}</span></button><div class="body"><div class="person-row"><button data-profile="${k}" style="padding:0" aria-label="View ${esc(u.name)}">${avatar(k,'sm')}</button><div class="grow">${profileLink(k)}<small>${esc(u.handle)}</small></div>${followBtn(k)}</div><p class="reason">${reasons[k]}</p>${t?trackRow(t):''}</div></article>`}).join('')}</div>`:''}
${!ids.length?empty('No matching listeners','Try another name, artist or genre.','<button class="btn soft" data-all-listeners>Clear filters</button>'):''}
${acts.length?`<h2 class="subhead">${sig('top-tracks')}Artists to follow</h2><div class="panel artistgrid">${acts.map(a=>{let on=data.artists.includes(a.artist);return `<div class="track-row">${cover(a.cover,'small')}<div class="grow"><b>${esc(a.artist)}</b><div class="small muted">${esc(a.genre)}</div></div><button class="btn ${on?'outline':'soft'}" data-artist-follow="${esc(a.artist)}" aria-pressed="${on}">${on?'Following':'Follow'}</button></div>`}).join('')}</div>`:''}</div>`
}

function matchPage(){
let ids=listeners().filter(k=>people[k].match)
if(!ids.length)return heading('Taste Match','')+empty('No matches available','Both listeners must share favorites and enable Taste Match and recommendations.')
if(target&&!ids.includes(state.matchPerson))return empty("Unavailable","Check sharing settings.");if(!ids.includes(state.matchPerson))state.matchPerson=ids[0]
let k=state.matchPerson,u=people[k],me=people.me,s=matchStats(k),colors=['#A052F5','#F54BA3','#24BBA3'],mode=state.compare||'both'
let part=key=>mode==='both'?me[key].filter(t=>u[key].includes(t)):mode==='them'?u[key].filter(t=>!me[key].includes(t)):me[key].filter(t=>!u[key].includes(t))
let gs=part('genre'),as=part('artists'),ts=part('tracks')
let tags=items=>items.length?'<div class="shared-tags">'+items.map(a=>'<span class="pill">'+esc(a)+'</span>').join('')+'</div>':'<p class="small muted" style="margin:6px 0 16px">None in this selection.</p>'
return `<div class="vhead"><h1>Taste Match</h1><select class="field" id="matchSelect" aria-label="Compare with">${ids.map(id=>`<option value="${id}" ${k===id?'selected':''}>${esc(people[id].name)}</option>`).join('')}</select></div>
<div class="dna-layout"><div class="stack"><section class="panel"><h2 class="subhead">${sig('listening-insights')}Music DNA</h2><div class="dna-top"><button class="match-person" data-profile="me">${avatar('me','lg')}<b>You</b></button>
<div class="ringbox"><svg class="rings" viewBox="0 0 210 210" aria-hidden="true">${s.parts.map((n,i)=>[0,1].map(active=>`<circle cx="105" cy="105" r="${98-i*14}" stroke-width="10" fill="none" pathLength="100" stroke="${active?colors[i]:'var(--surface)'}" ${active&&n!==null?'class="arc" stroke-linecap="round" stroke-dasharray="'+n+' 100"':''}/>`).join('')).join('')}</svg><div><strong>${s.total===null?"—":s.total+"%"}</strong><small>${s.total===null?"Not enough data":"match"}</small></div></div>
<button class="match-person" data-profile="${k}">${avatar(k,'lg')}<b>${esc(u.first)}</b></button></div>
${['Genres','Artists','Tracks'].map((name,i)=>{let key=['genre','artists','tracks'][i];return `<div class="legend"><i style="background:${colors[i]}"></i><div class="grow"><b>${name}</b><div class="small muted">${[s.g,s.a,s.t][i].length} of ${new Set([...me[key],...u[key]]).size} in common</div></div><strong>${s.parts[i]===null?"—":s.parts[i]+"%"}</strong></div>`}).join('')}
<details><summary>How is this calculated?</summary>For each ring, we divide shared items by all distinct items from both profiles. The match score averages the three rounded percentages.</details></section>
<div class="notice">${ico('shield')}<span>${'Both profiles allow comparison.'} <button class="link" data-nav="privacy">Privacy settings</button></span></div></div>
<section class="panel"><h2 class="subhead">${sig('favorites')}Music picks</h2><div class="tabs">${[['both','In common'],['them',esc(u.first)+' only'],['me','You only']].map(([key,v])=>`<button class="tab" data-compare="${key}" aria-selected="${mode===key}">${v}</button>`).join('')}</div>
<h3>Genres</h3>${tags(gs)}<h3>Artists</h3>${tags(as.map(artistName))}<h3>Tracks</h3>${ts.length?ts.map(t=>trackRow(track(t))).join('')+`<button class="btn primary" data-add-set="${ts.join(',')}">${ico('queue')}Add ${ts.length} ${ts.length===1?'track':'tracks'} to Queue</button>`:'<p class="muted small">No tracks in this selection.</p>'}</section></div>`
}

function privacy(){
 return heading('Privacy center','Making your profile private removes followers and Spotlight, and resets shares to Only me.')+
 '<form data-op="privacy" class="panel profile-section stack">'+
 [['public','Public music profile'],['activity','Show your last played track publicly'],['taste','Show favorites and music taste publicly'],['compare_ok','Allow Taste Match with other participants (requires shared favorites)'],['alerts','Receive notifications']].map(([k,v])=>'<label><input type="checkbox" name="'+k+'" '+(state.prefs[k]?'checked':'')+'> '+v+'</label>').join('')+
 '<p>Follow, like and comment activity is visible to eligible listeners on public profiles.</p><button class="btn primary">Save privacy</button></form>'+
 data.blocked.map(id=>'<button class="btn outline" data-unblock="'+id+'">Unblock listener #'+id+'</button>').join('')
}
function notifications(){
 return heading('Notifications','', '<button class="link" data-all-read>Mark all read</button>')+
 (data.notices.map(n=>'<div class="panel profile-section between">'+profileLink(key(n.target))+
 '<button class="link" '+(n.post?'data-detail="'+n.post+'"':'data-profile="'+n.target+'"')+'>'+n.kind+'</button>'+
 (n.seen?'Read':'<button class="btn soft" data-read="'+n.id+'">Unread · Mark read</button>')+'</div>').join('')||empty('No notifications','Manage alerts in Privacy center.'))
}
function render(){
 const unavailable=()=>empty('Unavailable','This content is private or no longer available.');
 const views=new Map([['privacy',privacy],['notifications',notifications],['mine',()=>profilePage('me')],
 ['profile',()=>people[key(target)]?profilePage(key(target)):unavailable()],['discover',discoverPage],['match',matchPage],
 ['feed',feedPage],['saved',()=>heading('Saved shares','')+(state.posts.map(postHtml).join('')||empty('No saved shares','Save a post from Community.'))],
 ['reports',()=>heading('Community reports','Reported posts visible to you.')+state.posts.map(postHtml).join('')],
 ['detail',()=>state.posts.map(postHtml).join('')||unavailable()]]);
 content.innerHTML=(views.get(page)||unavailable)()+(data.more?'<button class="btn outline" data-more>Load more</button>':'');
 for(const a of root.querySelectorAll('nav a'))if(new URL(a.href).searchParams.get('view')===page){
   a.setAttribute('aria-current','page');
   const center=()=>{a.parentElement.scrollLeft=a.offsetLeft-a.parentElement.offsetLeft-12};
   center()
 }
 window.VibeboxSignature?.refresh();
 observer.disconnect();visible.clear();
 for(const el of root.querySelectorAll('[data-sound]'))observer.observe(el);
 sync()
}
function dialog(title,html){
 modal.innerHTML='<div class="between"><h2 class="section-title" id="social-title">'+title+'</h2><button data-close aria-label="Close" class="iconbtn">'+ico('x')+'</button></div><div class="stack">'+html+'</div>';
 modal.showModal()
}
function edit(op,title,fields,id=0){
 dialog(title,'<form class="stack" data-op="'+op+'" data-id="'+id+'">'+fields+'<button class="btn primary">Save</button></form>')
}
const audience=()=>'<select class="field" name="audience" aria-label="Audience"><option value="private">Only me</option>'+(state.prefs.public?'<option value="followers">Followers</option><option value="public">Public</option>':'')+'</select>';
const pick=(selected='',index=0)=>'<select class="field" name="item" aria-label="Music '+(index+1)+'"><option value="">Select music</option>'+Object.entries(data.items).filter(([,v])=>!v.owner||v.owner===me).map(([k,v])=>'<option value="'+k+'" '+(selected===k?'selected':'')+'>'+k.split(':')[0]+' · '+esc(v.name)+'</option>').join('')+'</select>';
const toast=msg=>{const host=modal.open?modal:root;host.querySelector('[role=alert]')?.remove();const alert=document.createElement('p');alert.role='alert';alert.addEventListener('animationend',()=>alert.remove(),{once:true});alert.textContent=msg;host.prepend(alert)};
async function request(fields,before){
 const query=new URLSearchParams({view:page,id:target,account:me,filter:state.filter,before:before||0});
 const response=await fetch(BASE_URL+'/community/data?'+query,{signal:AbortSignal.any([signal,AbortSignal.timeout(15000)]),cache:'no-store',
 ...(fields?{method:'POST',body:new URLSearchParams({...fields,_token:CSRF_TOKEN})}:{})});
 if(response.redirected||response.status===401){location.reload();throw Error('Session changed')}
 const result=await response.json();
 if(!response.ok)throw Error(result.error||'Request failed.');
 return result
}
async function load(more=false){
 const rev=++revision;
 try{
   const result=await request(null,more?data.next:0);
   if(signal.aborted||rev!==revision)return;
   if(more){
     const seen=new Set(data.posts.map(p=>p.id));
     result.posts=[...data.posts.filter(p=>result.people[p.uid]&&result.people[p.author]&&result.items[p.item]&&p.comments.every(c=>result.people[c.uid])),...result.posts.filter(p=>!seen.has(p.id))]
   }
   prepare(result);
   for(const [id,mark] of Object.entries(state.moments)){
     if(!post(id)||!itemTracks(post(id)).includes(mark.song))delete state.moments[id]
   }
   render()
 }catch(e){
   if(signal.aborted||rev!==revision)return;
   content.innerHTML='<button class="btn outline" data-retry>Retry</button>';toast(e.message);console.error(e.message)
 }
}
async function write(fields,button){
 if(busy)return;
 busy=true;button.disabled=true;
 try{
   await request(fields);
   if(signal.aborted)return;
   modal.close();
   if(fields.action==='comment'){delete state.moments[fields.id];delete state.drafts[fields.id]}
   await load();
   if(fields.action==='report')toast('Report received.');
   if(fields.action==='privacy')toast('Privacy updated.');
   const selector={like:'like',save:'save',follow:'follow',repost:'repost'}[fields.action];
   if(selector){
     const el=$('[data-'+selector+'="'+fields.id+'"]');
     el?.classList.add(selector==='repost'?'spin-once':'pop');
     if(el&&selector==='like'&&fields.on===1&&motion()){
       const box=el.getBoundingClientRect();
       for(let i=0;i<5;i++){
         const dot=document.createElement('i');dot.className='particle';
         dot.style.cssText='top:'+box.y+'px;left:'+(box.x+14)+'px;--x:'+(i-2)*10+'px;--y:-25px';
         root.append(dot);dot.onanimationend=()=>dot.remove()
       }
     }
   }
 }catch(e){if(!signal.aborted)toast(e.message)}
 finally{busy=false;button.disabled=false}
}
root.addEventListener('submit',e=>{
 e.preventDefault();const f=e.target,fields=new FormData(f),id=f.dataset.commentForm||f.dataset.id||0;
 const values={...Object.fromEntries(fields),action:f.dataset.op||'comment',id,nonce:f.dataset.nonce||=crypto.randomUUID()};
 if(values.action==='pins'){values.items=fields.getAll('item').join(',');values.revision=state.prefs.revision}
 if(values.action==='comment'){
   values.body=values.comment;
   if(values.timed){const mark=state.moments[id];values.song=mark.song;values.ms=Math.round(mark.at*1000)}
 }
 if(values.action==='repost'&&!values.clip)delete values.song;
 write(values,e.submitter||f.querySelector('button'))
});
root.addEventListener('input',e=>{
 const t=e.target;
 if(t.name==='comment')state.drafts[t.form.dataset.commentForm]=t.value;
 if(t.id==='peopleSearch'&&!e.isComposing){
   state.search=t.value;
   const tmp=document.createElement('div');tmp.innerHTML=discoverPage();$('#discoverResults').replaceWith(tmp.querySelector('#discoverResults'));window.VibeboxSignature?.refresh()
 }
});
root.addEventListener('change',e=>{
 const t=e.target;
 if(t.id==='matchSelect')go('match',t.value);
 if(t.dataset.waveSelect){state.selected[t.dataset.waveSelect]=Number(t.value);render()}
});
function motion(){return !matchMedia('(prefers-reduced-motion: reduce)').matches&&!$('[data-signature-motion=off]')}
async function queue(ids,b){
 const article=b.closest('[data-post]'),id=Number(article?.dataset.post);
 const prior=data;
 b.disabled=true;
 try{
   const fresh=await request(null,id?id+1:0);
   if(signal.aborted||prior!==data)return;
   const eligible=id?fresh.items[fresh.posts.find(p=>p.id===id)?.item]?.ids:
     b.dataset.dqueue?fresh.people[me].tracks:
     page==='match'?(fresh.people[me].match&&fresh.people[state.matchPerson]?.match?
       [...fresh.people[me].tracks,...fresh.people[state.matchPerson].tracks]:[]):Object.keys(fresh.songs).map(Number);
   if(!eligible||ids.some(n=>!eligible.includes(+n))){await load();return}
   const count=player.appendSnapshot(ids.map(n=>fresh.songs[n]));toast(count+' added to Queue');
 }catch(e){if(!signal.aborted)toast(e.message);return}
 finally{b.disabled=false}
 const art=b.closest('article,.music-card,.track-row')?.querySelector('.cover'),dest=document.getElementById('btn-queue');
 if(art&&dest&&motion()){
   const a=art.getBoundingClientRect(),q=dest.getBoundingClientRect(),fly=art.cloneNode();
   fly.style.cssText+=';position:fixed;z-index:2000;pointer-events:none;left:'+a.x+'px;top:'+a.y+'px;width:'+a.width+'px;height:'+a.height+'px';
   root.append(fly);fly.animate([{transform:'none'},{transform:'translate('+(q.x-a.x)+'px,'+(q.y-a.y)+'px) scale(.12)'}],360).finished.finally(()=>fly.remove())
 }
}
function play(id,at=null,ids=[id]){
 id=Number(id);
 if(current()===id){
   player.releaseClip();
   if(at===null)player.toggle();
   else{
     const ranges=media.seekable;
     for(let i=0;i<ranges.length;i++){
       if(at>=ranges.start(i)&&at<=ranges.end(i)+.05){
         media.currentTime=Math.min(at,ranges.end(i)-.01);return
       }
     }
     toast('Seeking unavailable until the track is ready.')
   }
 }else{
   player.setContext(ids.map(track));player.play(track(id),{startAt:at||0})
 }
}
root.addEventListener('click',async e=>{
 const b=e.target.closest('button');if(!b||b.type==='submit'&&b.form||busy)return;
 const d=b.dataset;
 const change=(action,id,on=1,extra={})=>write({action,id,on,...extra},b);
 if('close'in d)modal.close();
 else if('retry'in d)load();
 else if('more'in d)load(true);
 else if(d.nav)go(d.nav);
 else if(d.feedFilter)go('feed','',d.feedFilter);
 else if(d.detail)go('detail',d.detail);
 else if(d.profile)go(d.profile==='me'?'mine':'profile',d.profile==='me'?'':d.profile);
 else if(d.match)go('match',d.match);
 else if(d.compare){state.compare=d.compare;render()}
 else if(d.follow)change('follow',d.follow,+!state.following.has(d.follow));
 else if(d.artistFollow)change('artist',0,+!data.artists.includes(d.artistFollow),{artist:d.artistFollow});
 else if(d.genre||'clearSearch'in d||'allListeners'in d){state.genre=d.genre||'All';if(!d.genre)state.search='';render()}
 else if(d.dmode||d.dgenre||'moreDna'in d){
   if(d.dmode)state.dnaMode=d.dmode;
   if(d.dgenre)state.dnaGenre=d.dgenre;
   state.limit='moreDna'in d?state.limit+10:10;render();
   $('#dna-favorites [data-'+(d.dmode?'dmode':'dgenre')+'][aria-pressed=true]')?.focus({preventScroll:true})
 }
 else if(d.friends)dialog('Also liked by',[...state.following].filter(i=>people[i].tracks.includes(+d.friends)).map(personRow).join(''));
 else if(d.socialList){
   const [k,type]=d.socialList.split(':'),n=type==='followers'?1:0;
   dialog(type,data.edges.filter(pair=>key(pair[n])===k).map(pair=>personRow(key(pair[1-n]))).join('')||'No listeners yet.')
 }
 else if('compose'in d)edit('post','Share music',pick()+'<textarea class="field" name="body" placeholder="Caption" maxlength="500"></textarea>'+audience());
 else if('editProfile'in d)edit('bio','Edit profile','<a href="'+BASE_URL+'/profile">Name and avatar</a><textarea class="field" name="body" aria-label="Bio" maxlength="240">'+esc(people.me.bio)+'</textarea>');
 else if('pinEdit'in d)edit('pins','Spotlight',[0,1,2].map(i=>pick(data.pins[i],i)).join(''));
 else if(d.read||'allRead'in d)change('read',d.read||0,1,d.read?{}:{all:1});
 else if(d.unblock)change('block',d.unblock,0);
 else if(d.personMenu)dialog('Profile options','<button data-block="'+d.personMenu+'">Block listener</button>');
 else if(d.postMenu){
   const p=post(d.postMenu);
   dialog('Post options',p.uid===me?'<button data-delete="'+p.id+'">Delete share</button>':'<button data-hide="'+p.id+'">Hide</button><button data-report="'+p.id+'">Report</button><button data-block="'+p.uid+'">Block listener</button>')
 }
 else if(d.delete&&confirm('Delete this share and related reposts?'))change('delete',d.delete);
 else if(d.block&&confirm('Block this listener and remove mutual follows?'))change('block',d.block);
 else if(d.hide)change('hide',d.hide);
 else if(d.report)change('report',d.report);
 else if(d.like)change('like',d.like,+!post(d.like).liked);
 else if(d.save)change('save',d.save,+!post(d.save).saved);
 else if(d.share){
   const link=new URL(url('detail',d.share),location.href).href;
   try{await navigator.clipboard.writeText(link);toast('Link copied.')}catch{prompt('Copy link',link)}
 }
 else if(d.comments||d.moment){
   const id=+(d.comments||d.moment),song=local(post(id));
   if(d.moment)state.moments[id]={song,at:Math.min(track(song).duration-.001,seconds(song))};
   if(!d.moment&&state.commentsOpen.has(id))state.commentsOpen.delete(id);else state.commentsOpen.add(id);
   render();$('[data-comment-form="'+id+'"] [name=comment]')?.focus()
 }
 else if(d.jump){
   state.selected[d.thread]=+d.jump;state.commentsOpen.add(+d.thread);
   const paused=current()===+d.jump&&media.paused;
   play(d.jump,+d.at);if(paused)player.toggle();render();$('[data-comment-form="'+d.thread+'"]')?.scrollIntoView({block:'nearest'})
 }
 else if(d.repost){
   const p=post(d.repost),song=local(p),len=track(song).duration;
   if(p.repost)return change('delete',p.repost);
   const ms=Math.round(Math.min(seconds(song),Math.max(0,len-15))*1000);
   edit('repost','Repost','<textarea name="body" class="field" maxlength="240" placeholder="Add a note"></textarea>'+audience()+
     (len?'<label><input type="checkbox" name="clip"> Highlight '+esc(track(song).title)+' · '+format(ms/1000)+' to '+format(Math.min(len,ms/1000+15))+'</label><input type="hidden" name="song" value="'+song+'"><input type="hidden" name="ms" value="'+ms+'">':''),p.id)
 }
 else if(d.clip){
   const p=post(d.clip),startAt=p.offset_ms/1000;
   player.play(track(p.clip),{startAt,clipEnd:Math.min(track(p.clip).duration,startAt+15)})
 }
 else if(d.pinPlay)player.playSnapshot(data.items[d.pinPlay].ids.map(track));
 else if(d.playItem){const p=post(d.playItem);play(local(p),null,itemTracks(p))}
 else if(d.playTrack||d.dnaPlay)play(d.playTrack||d.dnaPlay);
 else if(d.queueItem)queue(itemTracks(post(d.queueItem)),b);
 else if(d.addTrack||d.dqueue||d.addSet)queue((d.addTrack||d.dqueue||d.addSet).split(','),b)
});

function bars(levels){
 return ['wide','narrow'].map(k=>{
   const step=880/levels[k].length;
   const path=levels[k].map((v,i)=>'M'+(step*(i+.5))+' 53v-'+(1+50*v/32768).toFixed(2)).join('');
   return '<svg class="'+k+'-wave" viewBox="0 0 880 78" preserveAspectRatio="none" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.75" stroke-linecap="round"><path d="'+path+'"/><path transform="translate(0 79.48) scale(1 -.48)" opacity=".43" d="'+path+'"/></svg>'
 }).join('')
}
async function waveform(el){
 const id=el.dataset.sound,w=el.querySelector('.wave');
 if(!w||w.querySelector('svg')||!track(id).duration)return;
 if(!waves.has(id)){
   if(waves.size>=32)waves.delete(waves.keys().next().value);
   waves.set(id,fetch(BASE_URL+'/community/wave?id='+id,{signal,cache:'no-store'}).then(r=>r.json()).then(x=>x&&bars(x)).catch(()=>null))
 }
 const svg=await waves.get(id);
 if(!svg||!el.isConnected||w.querySelector('svg'))return;
 w.insertAdjacentHTML('afterbegin',svg);
 for(const layer of w.querySelectorAll('.ink,.hover-ink'))layer.innerHTML=svg
}
const observer=new IntersectionObserver(entries=>{
 for(const entry of entries){
   if(entry.isIntersecting){visible.add(entry.target);waveform(entry.target)}else visible.delete(entry.target)
 }
 sync()
});
function paint(el,pos){
 const input=el.querySelector('[data-wave]');
 if(!input||!+input.max)return;
 const id=+el.dataset.sound;
 if(current()===id&&media.duration>0&&Number.isFinite(media.duration)&&+input.max!==media.duration)input.max=media.duration;
 input.value=pos;
 el.style.setProperty('--pct',100*input.value/input.max+'%');
 const label=el.querySelector('strong'),time=format(pos);
 if(label.textContent!==time){
   label.textContent=time;
   const moment=el.querySelector('[data-moment]');
   if(moment)moment.lastChild.textContent='Comment at '+time;
   input.setAttribute('aria-valuetext',time)
 }
 for(const marker of el.querySelectorAll('.marker'))marker.classList.toggle('on',current()===id&&Math.abs(+marker.dataset.at-pos)<.6)
}
function tick(){
 frame=0;
 let active=false;
 for(const el of visible)if(+el.dataset.sound===current()){
   if(drag?.el!==el)paint(el,media.currentTime);
   active=true
 }
 if(active&&!media.paused&&!document.hidden&&!signal.aborted)frame=requestAnimationFrame(tick)
}
function sync(){
 cancelAnimationFrame(frame);
 for(const el of visible)if(el!==drag?.el)paint(el,seconds(el.dataset.sound));
 for(const b of root.querySelectorAll('[data-play-item],[data-dna-play],[data-play-track]')){
   const id=b.dataset.playItem?local(post(b.dataset.playItem)):Number(b.dataset.dnaPlay||b.dataset.playTrack);
   const playing=id===current()&&!media.paused;
   const icon=ico(playing?'pause':'play');
   if(b.classList.contains('btn'))b.innerHTML=icon+(playing?'Pause':'Play');
   else (b.querySelector('.play-overlay')||b).innerHTML=icon;
   b.setAttribute('aria-label',(playing?'Pause ':'Play ')+track(id).title)
 }
 tick()
}
for(const type of ['playing','pause','seeked','loadedmetadata','emptied','ended'])media.addEventListener(type,sync,{signal});
document.addEventListener('visibilitychange',()=>{sync();if(!document.hidden&&!busy&&!modal.open)load()},{signal});
window.addEventListener('pageshow',e=>{if(e.persisted)load()},{signal});
window.addEventListener('vibebox:clip-unavailable',()=>toast('Highlight unavailable. This track cannot seek yet.'),{signal});
function preview(e){
 const input=e.target,w=input.parentElement,rect=w.getBoundingClientRect();
 const ratio=Math.max(0,Math.min(1,(e.clientX-rect.left)/rect.width));
 const pos=ratio*input.max;
 w.classList.add('inspecting');w.style.setProperty('--hover',ratio*100+'%');
 const tip=w.querySelector('.readout');tip.textContent=format(pos);tip.style.left='clamp(24px,'+ratio*100+'%,100% - 24px)';
 if(drag?.input===input)paint(drag.el,pos);
 return pos
}
root.addEventListener('pointerdown',e=>{
 if(!e.target.dataset.wave||!e.isPrimary||e.button!==0||!+e.target.max)return;
 e.preventDefault();e.target.setPointerCapture(e.pointerId);
 drag={input:e.target,el:e.target.closest('[data-sound]'),id:e.pointerId};preview(e)
});
root.addEventListener('pointermove',e=>{if(e.target.dataset.wave&&e.isPrimary)preview(e)});
root.addEventListener('pointerout',e=>{if(e.target.dataset.wave&&!drag)e.target.parentElement.classList.remove('inspecting')});
function finish(e){
 if(drag?.id!==e.pointerId)return;
 const {input}=drag;
 if(e.type==='pointerup')play(input.dataset.wave,preview(e));
 input.parentElement.classList.remove('inspecting');drag=null;sync()
}
for(const type of ['pointerup','pointercancel','lostpointercapture'])root.addEventListener(type,finish);
root.addEventListener('keydown',e=>{
 const id=e.target.dataset.wave;
 if(!id)return;
 const step=e.shiftKey?5:1,t=seconds(id),max=+e.target.max;
 const pos={ArrowLeft:t-step,ArrowRight:t+step,ArrowUp:t+step,ArrowDown:t-step,Home:0,End:max}[e.key];
 if(Number.isFinite(pos)){e.preventDefault();play(id,Math.max(0,Math.min(max-.01,pos)))}
});
dispose=()=>{controller.abort();observer.disconnect();cancelAnimationFrame(frame);visible.clear();waves.clear();modal.close();dispose=()=>{}};
load()
}
})();
