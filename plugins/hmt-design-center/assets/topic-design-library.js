/* Shared HMT visual language. Never mutates card business data, URLs or HTML text. */
(function(){
'use strict';
var config=window.HMTTopicDesignLibrary||{};
if(!config.profiles||!Array.isArray(config.motions))return;
var profiles=config.profiles,motions=config.motions,motifs=config.motifs||{};
function topicFromUrl(url){
  if(!url)return '';
  try{var u=new URL(url,location.href);return u.searchParams.get('hmt_konu')||'';}
  catch(err){return '';}
}
function applyMotif(el,topic,index){
  if(!el||el.hasAttribute('data-hmt-ds-motif')||el.closest('.hmtcb-zone,.hmt-beach-heading,.hmt-beach-place,.hmt-beach-lake,.hmt-dc-food-editorial,.hmt-dc-stay-editorial,.hmt-dc-stay'))return;
  var set=profiles[topic]||profiles.places||[];
  var name=set[index%set.length];if(!name||!motifs[name])return;
  el.dataset.hmtDsMotif=name;
  el.classList.add('hmt-ds-motif');
  el.style.setProperty('--hmt-ds-icon','url("'+motifs[name].replace(/"/g,'')+'")');
}
function applyMotion(card,index,groupSize){
  if(!card||card.hasAttribute('data-hmt-ds-motion')||card.closest('.hmtcb-zone'))return;
  // Existing six-topic interactive photo decks are kept unmodified.
  if(card.matches('.hmt-beach-photo-deck,.hmt-beach-place,.hmtplaces42__card,.hmtfood__card'))return;
  if(card.querySelector('.hmt-beach-photo-deck')||card.matches('[class*="hmt-beach-photo"]'))return;
  var image=card.querySelector('img, .hmtmotion__discover-art, [class*="photo"], [class*="image"]');
  if(!image)return;
  card.dataset.hmtDsMotion=motions[Math.floor(index/groupSize)%motions.length];
  card.classList.add('hmt-ds-motion');
}
function decorateTopicCards(){
  var cards=Array.prototype.slice.call(document.querySelectorAll('#hmtip-topics .hmtmotion__discover-card, #hmtip-topics [id^="hmtip-topic-"], .hmt-dc-topic-navigation .hmtmotion__discover-card'));
  var seen=new Set();cards=cards.filter(function(x){if(seen.has(x))return false;seen.add(x);return true;});
  cards.forEach(function(card,i){
    var link=card.matches('a[href]')?card:card.querySelector('a[href*="hmt_konu="]');
    var topic=link?topicFromUrl(link.getAttribute('href')):'';
    if(!profiles[topic]){var id=card.id||'';topic=id.replace(/^hmtip-topic-/,'');}
    if(!profiles[topic])topic='home';
    var head=card.querySelector('h3,h2,.hmtmotion__discover-title');
    if(head)applyMotif(head,topic,i);
    applyMotion(card,i,1); // 1st card fan, 2nd deck, 3rd tilt, ... through all 15.
  });
}
function decorateTopicSections(){
  var topic=config.topic||'home';
  var nodes=document.querySelectorAll('.hmtmotion__topicbody > h2, .hmtmotion__topic-section > h3, .hmtmotion__topic-sources > h3, .hmtip__sectiontitle, #hmtip-profile > h2, .hmtmotion__gallery > h2');
  nodes.forEach(function(el,i){applyMotif(el,topic,i);});
}
function decorateCardGrids(){
  // Leave all approved core business/places/beach gallery layouts as-is.
  var selectors=['.hmtmotion__tiles','.hmtmotion__album','.hmt-ds-auto-grid'];
  selectors.forEach(function(sel){
    document.querySelectorAll(sel).forEach(function(grid){
      Array.prototype.forEach.call(grid.children,function(card,i){applyMotion(card,i,3);});
    });
  });
}
function init(){
  if(!document.body)return;
  if(document.body.dataset.hmtDsReady==='1')return;
  document.body.dataset.hmtDsReady='1';
  decorateTopicCards();decorateTopicSections();decorateCardGrids();
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
