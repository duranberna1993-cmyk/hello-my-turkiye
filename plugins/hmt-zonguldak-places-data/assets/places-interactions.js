(function(){
'use strict';
var root=document.getElementById('hmt-places-42');if(!root)return;
var en=root.getAttribute('lang')==='en';
var text=en?{
 selected:'Selected ',places:' places · Trip list',remove:'✓ Remove from list',add:'Add to trip',
 route:'My Zonguldak trip list:\n',copied:'List copied ✓',copyFailed:'Could not copy',
 copy:'Copy my selection',clear:'Clear list'
}:{selected:'Seçtiğin ',places:' yer · Gezi listesi',remove:'✓ Listeden Çıkar',add:'Gezi Planına Ekle',
 route:'Zonguldak gezi listem:\n',copied:'Liste kopyalandı ✓',copyFailed:'Kopyalama başarısız',
 copy:'Seçimimi kopyala',clear:'Listeyi temizle'};
var city=root.getAttribute('data-hmt-place-city');
var cityName=root.getAttribute('data-hmt-place-city-name');
var storageKey=city?'hmt-gezi-secimleri-'+city+'-v1':'hmt-zonguldak-gezi-secimleri-v1';
if(city && cityName)text.route=en?'My '+cityName+' trip list:\n':cityName+' gezi listem:\n';
var cards=Array.prototype.slice.call(root.querySelectorAll('.hmtplaces42__card'));
var byId=Object.create(null);
cards.forEach(function(c){if(!c.querySelector('.hmtplaces42__add'))return;byId[c.dataset.placeId]={id:c.dataset.placeId,name:c.dataset.placeName,district:c.dataset.placeDistrict,map:c.dataset.placeMap};});
function get(){try{var a=JSON.parse(localStorage.getItem(storageKey)||'[]');return Array.isArray(a)?a.filter(function(id){return !!byId[id];}).slice(0,city?cards.length:42):[];}catch(e){return [];}}
function save(ids){try{localStorage.setItem(storageKey,JSON.stringify(ids));}catch(e){} }
var selected=get();
var panel=document.getElementById('hmtplaces42-selection'), title=document.getElementById('hmtplaces42-selection-title'), items=document.getElementById('hmtplaces42-selected-items');
function rerender(){
 panel.hidden=selected.length===0;
 title.textContent=text.selected+selected.length+text.places;items.textContent='';
 selected.forEach(function(id){var tag=document.createElement('span');tag.textContent=byId[id].name;items.appendChild(tag);});
 cards.forEach(function(c){var active=selected.indexOf(c.dataset.placeId)!==-1;var btn=c.querySelector('.hmtplaces42__add');if(!btn)return;btn.setAttribute('aria-pressed',String(active));btn.innerHTML=active?text.remove:'<span aria-hidden="true">+</span> '+text.add;btn.classList.toggle('is-selected',active);});
}
function selectionText(){return text.route+selected.map(function(id,i){var p=byId[id];return (i+1)+'. '+p.name+' ('+p.district+')\n'+p.map;}).join('\n\n');}
async function copy(value){
 try{if(navigator.clipboard&&window.isSecureContext){await navigator.clipboard.writeText(value);return true;}}catch(e){}
 var t=document.createElement('textarea');t.value=value;t.style.position='fixed';t.style.left='-2000px';document.body.appendChild(t);t.select();var result=false;try{result=document.execCommand('copy');}catch(e){}t.remove();return result;
}
root.addEventListener('click',function(ev){
 var add=ev.target.closest('.hmtplaces42__add');if(add){var id=add.closest('.hmtplaces42__card').dataset.placeId;selected=selected.indexOf(id)===-1?selected.concat(id):selected.filter(function(n){return n!==id;});save(selected);rerender();add.blur();return;}
 if(ev.target.closest('#hmtplaces42-clear')){selected=[];save(selected);rerender();return;}
 if(ev.target.closest('#hmtplaces42-copy-route')){copy(selectionText()).then(function(ok){var btn=document.getElementById('hmtplaces42-copy-route');btn.textContent=ok?text.copied:text.copyFailed;setTimeout(function(){btn.textContent=text.copy;},1800);});}
});
rerender();
})();