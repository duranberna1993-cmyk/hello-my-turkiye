/* Isolated HMT Events final two cards: relocate the server-rendered section after 6–10. */
(function(){
 'use strict';
 const path=window.location.pathname.replace(/\/+$/, '/');
 if(path!=='/hmt-test/sehirler/zonguldak/' || new URLSearchParams(location.search).get('hmt_konu')!=='events')return;
 const position=()=>{
  const before=document.getElementById('hmt-events-next-five');
  const current=document.getElementById('hmt-events-last-two');
  if(!before||!current||!before.parentNode)return false;
  if(before.nextElementSibling!==current)before.insertAdjacentElement('afterend',current);
  return true;
 };
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',position,{once:true});else position();
 window.addEventListener('load',position,{once:true});
})();
