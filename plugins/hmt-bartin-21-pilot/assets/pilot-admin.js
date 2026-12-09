/* HMT Bartın pilot; client-side editor convenience only. Server clamps 1–30. */
(function(){ 'use strict';
  function setup(){
    const count=document.getElementById('hmtbp2_section_count');
    if(!count)return;
    const panels=[...document.querySelectorAll('.hmtbp2-admin-section')];
    const update=()=>{
      const v=Math.max(1,Math.min(30,parseInt(count.value,10)||1));
      panels.forEach((p,i)=>p.style.display=i<v?'block':'none');
    };
    count.addEventListener('input',update);update();
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',setup);
  else setup();
})();
