/* Explicit private preview only; third-party code never executes in the WP origin. */
(function(){'use strict';
 document.addEventListener('click',function(e){
  const btn=e.target.closest('.hmt-travel-060 .hmt-tw-load');if(!btn||btn.disabled)return;
  let u;try{u=new URL(btn.dataset.widget);}catch(_){return;}
  if(u.origin!=='https://tp.media'||u.pathname!=='/content'||u.username||u.password||u.hash)return;
  const root=btn.closest('.hmt-travel-060'),slot=root.querySelector('.hmt-tw-slot');if(!slot||slot.querySelector('iframe'))return;
  const frame=document.createElement('iframe');frame.title=root.lang==='en'?'Partner widget private preview':'Ortaklık widget özel önizleme';
  frame.setAttribute('sandbox','allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox');
  frame.referrerPolicy='no-referrer';
  const safe=btn.dataset.widget.replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  frame.srcdoc='<!doctype html><html lang="'+(root.lang==='en'?'en':'tr')+'"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="margin:0"><script async src="'+safe+'" charset="utf-8"></script></body></html>';
  slot.appendChild(frame);btn.disabled=true;
 });
})();
