
function hmtSearch(){
 const q=document.getElementById('hmt-search').value.trim();
 if(!q)return;
 const city=document.getElementById('hmt-city');
 if(city){for(let i=0;i<city.options.length;i++){if(city.options[i].text.toLowerCase()===q.toLowerCase()){city.selectedIndex=i;document.getElementById('hmt-plan').scrollIntoView({behavior:'smooth'});return;}}}
 alert('Arama altyapısı sonraki aşamada il, işletme ve gezi verilerini birlikte tarayacak.');
}
function hmtCreatePlan(){
 const city=document.getElementById('hmt-city').value;
 const days=parseInt(document.getElementById('hmt-days').value);
 const box=document.getElementById('hmt-result');
 let out='<h2>✈️ '+city+' Tatil Planın</h2><p>Seçimlerine göre örnek günlük akış. Gerçek sürümde işletmelerin çalışma saatleri, mesafeler, müsaitlik ve güncel veriler hesaba katılacaktır.</p>';
 const routines=[
  ['Kahvaltı','09:00','Şehirde yüksek puanlı kahvaltı seçenekleri'],
  ['Sabah gezisi','10:30','Yakındaki gezilecek yer'],
  ['Öğle yemeği','13:00','Bütçene uygun restoran'],
  ['Öğleden sonra','14:30','Aynı bölgedeki ikinci keşif noktası'],
  ['Dinlenme','17:30','Otele dönüş ve dinlenme'],
  ['Akşam yemeği','19:30','Yerel yemekler sunan restoran'],
  ['Akşam','21:00','Etkinlik / manzara / serbest zaman'],
 ];
 for(let d=1;d<=days;d++){
  out+='<div class="hmt-day"><h3>'+d+'. Gün</h3><ul>';
  routines.forEach(r=>out+='<li><strong>'+r[1]+' · '+r[0]+':</strong> '+r[2]+'</li>');
  out+='</ul></div>';
 }
 box.innerHTML=out;box.style.display='block';box.scrollIntoView({behavior:'smooth'});
}
