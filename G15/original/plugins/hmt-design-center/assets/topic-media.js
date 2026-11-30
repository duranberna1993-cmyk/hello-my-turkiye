(function(){'use strict';
document.addEventListener('click',function(e){
  var button=e.target.closest('.hmt-dc-choose-topic-media,.hmt-dc-use-topic-art,.hmt-dc-use-auto');
  if(!button)return;
  var tr=button.closest('tr[data-hmt-dc-topic]');if(!tr)return;
  var input=tr.querySelector('.hmt-dc-topic-input');var label=tr.querySelector('.hmt-dc-topic-label');var preview=tr.querySelector('.hmt-dc-topic-preview');
  if(button.classList.contains('hmt-dc-use-topic-art')){input.value=-1;preview.src=tr.dataset.hmtDcFallback;label.textContent='Tematik çizim';return;}
  if(button.classList.contains('hmt-dc-use-auto')){input.value=0;preview.src=tr.dataset.hmtDcAuto||tr.dataset.hmtDcFallback;label.textContent='Otomatik (Core)';return;}
  if(!window.wp||!window.wp.media){window.alert('WordPress medya seçici yüklenemedi.');return;}
  var frame=window.wp.media({title:'Konu için uygun bir görsel seçin',button:{text:'Bu fotoğrafı kullan'},multiple:false,library:{type:'image'}});
  frame.on('select',function(){var item=frame.state().get('selection').first();if(!item)return;var a=item.toJSON();if(!a.id)return;
    input.value=a.id;preview.src=(a.sizes&&a.sizes.medium&&a.sizes.medium.url)||a.url;label.textContent='WordPress medyası #'+a.id;
  });frame.open();
});
})();