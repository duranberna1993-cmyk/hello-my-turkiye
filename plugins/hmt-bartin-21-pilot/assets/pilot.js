/* HMT Bartın example photo decks: tap to preview on touch, Escape to close; no business data changes. */
(function(){
  'use strict';
  var decks=document.querySelectorAll('.hmtbp2__visual[data-hmt-ds-motion]');
  if(!decks.length)return;
  decks.forEach(function(deck){
    function toggle(){
      if(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
      var willOpen=!deck.classList.contains('is-active');
      decks.forEach(function(other){other.classList.remove('is-active');});
      if(willOpen)deck.classList.add('is-active');
    }
    deck.addEventListener('click',toggle);
    deck.addEventListener('keydown',function(ev){
      if(ev.key==='Enter'||ev.key===' '){ev.preventDefault();toggle();}
      if(ev.key==='Escape')deck.classList.remove('is-active');
    });
  });
})();

/* 0.3.7 — opt-in touch and keyboard preview only; no navigation intercepted. */
(function(){
 'use strict';
 var cards=Array.prototype.slice.call(document.querySelectorAll('.hmt-bartin-pilot .hmtbp2__business[data-hmt-card-motion],.hmt-bartin-pilot .hmtbp2__directory-card[data-hmt-card-motion]'));
 if(!cards.length)return;
 function motionOff(){return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);}
 function toggle(card){if(motionOff())return;var next=!card.classList.contains('is-active');cards.forEach(function(other){other.classList.remove('is-active');});if(next)card.classList.add('is-active');}
 cards.forEach(function(card){
  card.addEventListener('pointerup',function(ev){
   if(ev.pointerType==='mouse' || ev.target.closest('a,button,input,select,textarea'))return;
   toggle(card);
  });
  card.addEventListener('keydown',function(ev){
   if(ev.target!==card)return;
   if(ev.key==='Enter'||ev.key===' '){ev.preventDefault();toggle(card);}
   if(ev.key==='Escape')card.classList.remove('is-active');
  });
 });
})();

/* v0.3.8 · Accessible sample district buttons, isolated to the Bartın pilot. */
(function(){
  'use strict';
  var root=document.querySelector('body.hmt-bartin-pilot .hmtbp2__district-demo');
  if(!root)return;
  var dataElement=root.querySelector('#hmtbp2-district-samples');
  var samples=[];
  try{samples=JSON.parse((dataElement&&dataElement.textContent)||'[]');}catch(error){return;}
  var buttons=Array.prototype.slice.call(root.querySelectorAll('button[data-hmt-demo-tab]'));
  var tag=root.querySelector('[data-hmt-district-tag]');
  var title=root.querySelector('[data-hmt-district-title]');
  var copy=root.querySelector('[data-hmt-district-copy]');
  if(!tag||!title||!copy)return;
  buttons.forEach(function(button){
    button.addEventListener('click',function(){
      var index=Number(button.getAttribute('data-hmt-demo-tab'));
      var entry=samples[index];
      if(!Array.isArray(entry)||entry.length<3)return;
      tag.textContent=String(entry[1]);
      title.textContent=String(entry[0]);
      copy.textContent=String(entry[2]);
      buttons.forEach(function(other){
        var current=other===button;
        other.classList.toggle('is-selected',current);
        other.setAttribute('aria-pressed',current?'true':'false');
      });
    });
  });
})();
