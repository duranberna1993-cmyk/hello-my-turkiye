/* Isolated HMT Events final two cards: relocate the server-rendered section after 6–10. */
(function(){
 'use strict';
 const config=window.HMTEventsConfig||{};
 if(!config.isEventsRoute)return;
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
