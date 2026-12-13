/* No legal text changes: only group existing headings and their sibling text into decorative sections. */
(function(){'use strict';
function group(container){if(!container||container.dataset.hmtOrnamentApplied==='1')return;
 var headers=Array.from(container.children).filter(function(el){return /^H[23]$/.test(el.tagName);});
 headers.forEach(function(head){if(head.closest('.hmt-legal-ornament-section'))return;
   var wrap=document.createElement('section');wrap.className='hmt-legal-ornament-section';
   head.parentNode.insertBefore(wrap,head);
   var node=head;while(node && (node===head || !/^H[23]$/.test(node.tagName))){var next=node.nextElementSibling;wrap.appendChild(node);node=next;}
 });container.dataset.hmtOrnamentApplied='1';}
function process(){var id=document.body.className.match(/page-id-(3|2412|2408)(?:\s|$)/);if(!id)return;
  if(id[1]==='2412'){document.querySelectorAll('#contentTR > p:first-child,#contentEN > p:first-child').forEach(function(p){if(/(?:Son Güncelleme|Last Updated)/.test(p.textContent))p.classList.add('hmt-legal-updated');});}
  switch(id[1]){
   case '3':document.querySelectorAll('.ht-legal-body').forEach(group);break;
   case '2412':document.querySelectorAll('#contentTR,#contentEN').forEach(group);break;
   case '2408':document.querySelectorAll('.hmt-tab-content').forEach(function(root){
      root.querySelectorAll('.hmt-policy-card').forEach(function(card){
        Array.from(card.querySelectorAll('.hmt-section')).forEach(function(section){section.classList.add('hmt-legal-ornament-section');});
      });
   });break;
  }
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',process,{once:true});else process();
})();
