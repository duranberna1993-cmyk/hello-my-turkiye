/* HMT 1.5.6: edit ONLY the bottom showcase on Zonguldak beaches.
 * The Central Banner owns cards, slots and labels. This adapter uses its
 * existing .hmtcb-media; it does not insert a second figure or move banners. */
(function(){
  'use strict';
  var exactCards={
    'Genç Soydaş Pide ve Kebap Çeşitleri':true,
    'Filyos Lotus Pansiyon':true,
    'Büyük Anadolu Ereğli Oteli':true
  };
  var bottomZoneSelector='.hmtcb-topic-placement[data-hmtcb-topic="beaches"][data-hmtcb-placement="bottom"] .hmtcb-zone--bottom';
  function beachRoute(){
    return document.body && document.body.classList.contains('page-id-6984') &&
      new URLSearchParams(window.location.search).get('hmt_konu')==='beaches';
  }
  function enhanceBottomBanner(){
    if(!beachRoute())return;
    var photos=window.HMTBeachBusinessPhotos||{};
    document.querySelectorAll(bottomZoneSelector).forEach(function(zone){
      zone.classList.add('hmt-beach-bottom-feature-zone');
      var cards=Array.prototype.slice.call(zone.querySelectorAll('.hmtcb-grid > .hmtcb-card'));
      cards.forEach(function(card){
        var h=card.querySelector('.hmtcb-body h3');
        var title=h?(h.textContent||'').replace(/\s+/g,' ').trim():'';
        if(!exactCards[title])return;
        card.classList.add('hmt-beach-bottom-feature-card');
        var photo=photos[title];
        // Three known businesses only. The third uses its associated WP media.
        if(!photo||!photo.url)return;
        var media=card.querySelector(':scope > .hmtcb-media');
        if(!media){
          media=document.createElement('div');
          media.className='hmtcb-media';
          card.insertBefore(media,card.querySelector('.hmtcb-body'));
        }
        var img=media.querySelector('img');
        if(!img)img=document.createElement('img');
        img.src=photo.url;
        img.alt=photo.alt||title+' işletme fotoğrafı';
        img.loading='lazy';img.decoding='async';
        // Replace the obsolete symbol/illustrative note and keep just one image.
        media.replaceChildren(img);
        media.classList.remove('hmtcb-media--empty');
        // Restore a single image area if older scripts appended another figure.
        card.querySelectorAll(':scope > .hmt-beach-banner-business-photo').forEach(function(extra){extra.remove();});
        card.dataset.hmtBeachBusinessPhoto='media';
      });
    });
  }
  function init(){
    enhanceBottomBanner();
    document.querySelectorAll('.hmt-dc-beaches .hmt-beach-photo-deck, .hmt-dc-beaches .hmt-beach-story-media').forEach(function(btn){
      if(btn.dataset.hmtDeckReady==='1')return;
      btn.dataset.hmtDeckReady='1';
      btn.addEventListener('click',function(){
        var open=btn.getAttribute('aria-pressed')==='true';
        btn.setAttribute('aria-pressed',open?'false':'true');
        btn.classList.toggle('is-open',!open);
      });
      btn.addEventListener('keydown',function(ev){
        if(ev.key==='Escape'){
          btn.classList.remove('is-open');btn.setAttribute('aria-pressed','false');
        }
      });
    });
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});
  else init();
})();
