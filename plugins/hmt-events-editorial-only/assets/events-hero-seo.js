/* HMT events hero v0.6.5 — exclusive Zonguldak events route, HTML-first H1. */
(function(){'use strict';
 const config=window.HMTEventsConfig||{};
 if(!config.isEventsRoute)return;
 const en=config.lang==='en';
 const PHOTO=window.hmtEventsMedia&&window.hmtEventsMedia.hero||'';
 const THUMB=window.hmtEventsMedia&&window.hmtEventsMedia.thumbnail||'';
 const TITLE=en?'Zonguldak Events and Festivals':'Zonguldak Etkinlikleri ve Festivalleri';
 const norm=(t)=>(t||'').replace(/\s+/g,' ').replace(/&amp;/g,'&').trim();
 const desc=en
   ?'Discover festivals, concerts, theatre, family activities and outdoor experiences in Zonguldak. Explore the city’s culture, coal heritage and Black Sea coast in one guide.'
   :'Zonguldak’ta festival, konser, tiyatro, aile etkinlikleri ve doğa deneyimlerini keşfedin. Şehrin kültürünü, Karaelmas mirasını ve Karadeniz kıyılarını tek rehberde tanıyın.';
 const plate=(oldEl,newTag,extraClass,text)=>{
   const el=document.createElement(newTag);
   for(const attr of [...oldEl.attributes])el.setAttribute(attr.name,attr.value);
   el.classList.add(extraClass);el.textContent=text;
   oldEl.replaceWith(el);return el;
 };
 function apply(){
   let title=[...document.querySelectorAll('h1,h2')].find(el=>norm(el.textContent)===TITLE || norm(el.textContent)===(en?'Events & Experiences':'Etkinlik & Deneyimler'));
   if(!title)return false;
   const cta=[...document.querySelectorAll('a[href*="#hmtip-topic-guide"]')].find(el=>/Read the guide|Explore Zonguldak events|Rehberi oku|etkinlik rehberini keşfet/i.test(norm(el.textContent)));
   // Locate only the actual hero with the topic title and its guide CTA.
   let hero=title.closest('.hmtip__hero,.hmtmotion__hero,.hmtip-hero,.hmtmotion-hero');
   if(!hero && cta){
     const ancestors=[];
     for(let el=title.parentElement,i=0;el && i<9;el=el.parentElement,i++){
       if(el.contains(cta) && norm(el.textContent).length<3500 && !el.querySelector('#hmt-events-editorial-intro'))ancestors.push(el);
     }
     hero=ancestors[0]||null;
   }
   if(!hero)hero=title.parentElement;
   if(!hero)return false;
   hero.classList.add('hmt-events-hero-premium');
   // The existing H1 "Zonguldak" is a city label, never the topic H1.
   let city=[...hero.querySelectorAll('h1,span')].find(el=>norm(el.textContent)==='Zonguldak');
   if(city&&city.tagName==='H1')city=plate(city,'span','hmt-events-hero-city-pill','Zonguldak');
   if(city)city.classList.add('hmt-events-hero-city-pill');
   if(title.tagName!=='H1')title=plate(title,'h1','hmt-events-hero-main-title',TITLE);
   else {title.classList.add('hmt-events-hero-main-title');title.textContent=TITLE;}
   let eyebrow=hero.querySelector('.hmt-events-hero-eyebrow');
   if(!eyebrow){eyebrow=document.createElement('span');eyebrow.className='hmt-events-hero-eyebrow';eyebrow.textContent=en?'THE CITY OF KARAELMAS · RHYTHM OF THE BLACK SEA':'KARAELMASIN ŞEHRİ · KARADENİZ’İN RİTMİ';title.parentNode.insertBefore(eyebrow,title)}
   if(!hero.contains(eyebrow))title.parentNode.insertBefore(eyebrow,title);
   let img=hero.querySelector('#hmt-events-hero-photo') || document.getElementById('hmt-events-hero-photo');
   if(!PHOTO)return;
   if(!img){img=document.createElement('img');img.id='hmt-events-hero-photo';img.className='hmt-events-hero-photo';}
   img.src=PHOTO;img.srcset=THUMB+' 768w, '+PHOTO+' 1280w';img.sizes='(max-width:760px) 100vw, 1200px';
   img.alt=en?'A live concert stage and audience; illustrative event image':'Canlı konser sahnesi ve izleyiciler; temsili etkinlik görseli';img.width=1280;img.height=853;
   img.loading='eager';img.decoding='async';img.setAttribute('fetchpriority','high');
   if(img.parentElement!==hero)hero.insertBefore(img,hero.firstChild);
   hero.style.setProperty('background-image','none','important');
   const old=[...hero.querySelectorAll('p')].find(el=>norm(el.textContent).includes('Kültür, sanat ve yerel etkinlikleri resmî duyurulardan takip edin.'));
   if(old)old.textContent=desc;
   if(cta && /Read the guide|Rehberi oku/i.test(norm(cta.textContent)))cta.textContent=en?'Explore Zonguldak events ↓':'Zonguldak etkinlik rehberini keşfet ↓';
   return true;
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',apply,{once:true});else apply();
 window.addEventListener('load',apply,{once:true});
 // One last chance if another shortcode populates the hero after DOMContentLoaded.
 if(!apply()){
   const observer=new MutationObserver(()=>{if(apply())observer.disconnect();});
   observer.observe(document.documentElement,{childList:true,subtree:true});
   window.addEventListener('load',()=>observer.disconnect(),{once:true});
 }
})();
