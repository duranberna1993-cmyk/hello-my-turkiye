(function(){
'use strict';
function place(node,needles){
 var heads=Array.prototype.slice.call(document.querySelectorAll('h2,h3'));
 for(var i=0;i<needles.length;i++)for(var j=0;j<heads.length;j++){
  var h=heads[j],t=(h.textContent||'').trim().toLocaleLowerCase('tr-TR');
  if(h.closest('.hmtcb-zone')||t.indexOf(needles[i].toLocaleLowerCase('tr-TR'))===-1)continue;
  var sec=h.closest('section'),at=sec&&sec.querySelectorAll('h2').length<=5?sec:h;
  if(at.parentNode && !at.closest('.hmtcb-zone')){at.parentNode.insertBefore(node,at);return true;}
 }
 return false;
}
function apply(){
 var wrapper=document.getElementById('hmtcb-zonguldak-anchors');
 if(!wrapper||wrapper.dataset.moved==='1')return;
 var places=[['middle',['21 konuya göz at','İhtiyacınıza göre Zonguldak rehberi','Hafta sonunu Zonguldak’a ayırın']],['bottom',['Günlük İhtiyaçlar','Zonguldak’ta İşletmeniz mi Var']]];
 places.forEach(function(pair){
  var node=wrapper.querySelector('[data-hmtcb-position="'+pair[0]+'"]');
  if(node&&!place(node,pair[1]))node.dataset.hmtcbAnchorFallback='1';
 });
 wrapper.dataset.moved='1';
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',apply,{once:true});else apply();
})();
