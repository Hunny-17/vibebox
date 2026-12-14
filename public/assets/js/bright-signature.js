(function () {
  'use strict';
  if(window.VibeboxSignature) return;
  var defaults=Object.freeze({palette:'bright',outline:2,caption:500,shape:21,motion:'expressive',saturation:100,lightness:0,hue:0});
  var palettes={bright:null, original:['#F4B035','#21BCA0','#9C75E0','#854ACD','#D94394','#E9854F','#4787DB','#D55BAB','#AF64D8','#CC5FC1','#27ADC9','#776DE0'],
    purple:[280,265,250], ocean:[176,196,215], sunset:[336,18,42], jewel:[166,310,230]};
  var icons=['hidden-gems','discovery','audio-features','daily-mix','favorites','top-tracks','musical-key','on-repeat','tempo','made-for-you','smart-library','listening-insights'];
  var reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
  var animations=new WeakMap(), mounted=new WeakSet(), originals=new WeakMap(), pref=defaults;
  var root=document.documentElement;
  var scope=/^[1-9]\d*$/.test(root.dataset.signatureAccount || '')?root.dataset.signatureAccount:null;
  var storage=scope?'vibebox-signature-v1:'+scope:null;
  function validate(o) {
    o=o && typeof o==='object'?o:{};
    var pick=(k,a)=>a.includes(o[k])?o[k]:defaults[k];
    var bounded=(k,min,max)=>Number.isInteger(o[k]) && o[k]>=min && o[k]<=max?o[k]:defaults[k];
    return {palette:pick('palette',Object.keys(palettes)),outline:pick('outline',[1,2,3]),caption:pick('caption',[400,500,600]),
      shape:pick('shape',[13,21,40]),motion:pick('motion',['off','subtle','balanced','expressive']),saturation:bounded('saturation',70,130),
      lightness:bounded('lightness',-15,15),hue:bounded('hue',-180,180)};
  }
  function read(){try {return storage?validate(JSON.parse(localStorage.getItem(storage))):defaults;}catch(_){return defaults;}}
  function color(hex, cfg, hue) {
    var [r,g,b]=hex.slice(1).match(/../g).map(x=>parseInt(x,16)/255);
    var max=Math.max(r,g,b),min=Math.min(r,g,b),d=max-min,l=(max+min)/2;
    var s=d?d/(1-Math.abs(2*l-1)):0;
    var h=!d?0:60*(max===r?(g-b)/d:max===g?(b-r)/d+2:(r-g)/d+4);
    h=((hue ?? h)+cfg.hue+720)%360;
    s=Math.min(1,s*cfg.saturation/100);
    l=Math.max(.22,Math.min(.93,l+cfg.lightness/100));
    var a=s*Math.min(l,1-l);
    function channel(n){var k=(n+h/30)%12;return Math.round(255*(l-a*Math.max(-1,Math.min(k-3,9-k,1)))).toString(16).padStart(2,'0');}
    return '#'+(channel(0)+channel(8)+channel(4)).toUpperCase();
  }
  function paint(el,cfg) {
    var rect=el.querySelector('svg>rect.outline');if(!rect)return;
    var layer=el.dataset.signature==='discovery'?el.querySelector('g path:last-child'):null;
    if(!originals.has(el)) originals.set(el,[rect.getAttribute('fill'),rect.getAttribute('stroke')]);
    var [base,border]=originals.get(el),idx=icons.indexOf(el.dataset.signature);
    var preset=palettes[cfg.palette],hue;
    if(preset?.length===12)base=preset[idx];
    else if(preset)hue=preset[idx%preset.length];
    if(cfg.palette!=='bright' || cfg.saturation!==100 || cfg.lightness!==0 || cfg.hue!==0) {
      base=color(base,cfg,hue);border=color(border,cfg,hue);
    }
    rect.setAttribute('fill',base);rect.setAttribute('stroke',border);rect.setAttribute('rx',cfg.shape);rect.setAttribute('stroke-width',cfg.outline);
    if(layer)layer.setAttribute('fill',base);
    el.dataset.signatureMotion=cfg.motion;
    el.closest('[data-icon-animate]')?.querySelector('[data-icon-color]')?.replaceChildren(base);
  }
  function paintPage() {
    root.style.setProperty('--signature-caption',String(pref.caption));
    document.querySelectorAll('[data-signature]:not([data-icon-preview] *)').forEach(e=>paint(e,pref));
  }
  function mount() {
    paintPage();
    var studio=document.querySelector('[data-signature-studio]');if(!studio || mounted.has(studio))return;
    mounted.add(studio);
    var f=studio.querySelector('form'),panel=studio.querySelector('[data-icon-preview]'),status=studio.querySelector('[data-icon-status]');
    f.elements.previewTheme.value=root.dataset.theme==='light'?'light':'dark';
    function draft(){return validate(Object.fromEntries(Object.keys(defaults).map(k=>[k,typeof defaults[k]==='number'?Number(f.elements[k].value):f.elements[k].value])));}
    function render() {
      var cfg=draft();panel.dataset.previewTheme=f.elements.previewTheme.value;
      panel.style.setProperty('--signature-preview-size',f.elements.previewSize.value==='52'?'52px':'76px');
      panel.style.setProperty('--signature-caption',String(cfg.caption));panel.querySelectorAll('[data-signature]').forEach(e=>paint(e,cfg));
      ['saturation','lightness','hue'].forEach(k=>f.querySelector('[data-value='+k+']').textContent=cfg[k]+(k==='hue'?'°':'%'));
    }
    function fill(cfg){Object.keys(defaults).forEach(k=>{f.elements[k].value=cfg[k];});render();}
    f.addEventListener('input',render);
    f.addEventListener('submit',function(e){e.preventDefault();
      try {if(!storage)throw new Error();var cfg=draft();localStorage.setItem(storage,JSON.stringify(cfg));pref=cfg;paintPage();status.textContent='Appearance saved on this device.';}
      catch(_){status.textContent='Appearance could not be saved.';}
    });
    f.querySelector('[data-icon-cancel]').addEventListener('click',()=>{fill(pref);status.textContent='Changes discarded.';});
    f.querySelector('[data-icon-reset]').addEventListener('click',()=>{fill(defaults);status.textContent='Default preview restored. Apply to save it.';});
    fill(pref);
  }
  var transforms={
    'hidden-gems':['translateY(-5px)','translateY(1px)'],discovery:['rotate(13deg)','rotate(-9deg)'],
    'audio-features':['scaleY(.62)','scaleY(1.12)'],'daily-mix':['rotate(175deg)','rotate(360deg)'],favorites:['scale(1.18)','scale(.96)'],
    'top-tracks':['scaleY(.55)','scaleY(1.11)'],'musical-key':['translateY(4px)','translateY(-1px)'],'on-repeat':['rotate(18deg)','rotate(-8deg)'],
    tempo:['scale(1.16)','scale(1)'],'made-for-you':['scale(1.12) rotate(7deg)','scale(.96)'],
    'smart-library':['rotate(-10deg)','rotate(4deg)'],'listening-insights':['translate(-2px,4px)','translate(1px,-2px)']
  };
  reduced.addEventListener('change',()=>{if(reduced.matches)document.querySelectorAll('[data-signature]').forEach(el=>animations.get(el)?.cancel());});
  function animate(icon){
    if(reduced.matches)return;
    var mode=icon?.dataset.signatureMotion;
    if(!mode || mode==='off')return;
    var target=icon.querySelector('svg>g');animations.get(icon)?.cancel();
    var frames=mode==='expressive'?transforms[icon.dataset.signature]:[mode==='balanced'?'translateY(-3px)':'scale(.96)','none'];
    var cycle=icon.dataset.signature==='daily-mix' && mode==='expressive';
    animations.set(icon,target.animate([{transform:'none'},{transform:frames[0],opacity:mode==='expressive'?.86:1},{transform:frames[1]},
      {transform:cycle?'rotate(360deg)':'none'}],{duration:mode==='expressive'?530:mode==='balanced'?220:140,easing:'ease-out'}));
  }
  document.addEventListener('click',function(e){
    var host=e.target.closest('[data-icon-animate]');if(host)animate(host.querySelector('[data-signature]'));
  });
  document.addEventListener('toggle',function(e){
    if(e.target.open && e.target.matches?.('.np-audio-settings'))animate(e.target.querySelector('[data-signature]'));
  },true);
  pref=read();window.VibeboxSignature={refresh:paintPage};
  window.addEventListener('vibebox:navigated',mount);mount();
})();
