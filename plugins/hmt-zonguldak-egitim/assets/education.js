(function(){"use strict";
function run(){var root=document.querySelector('.hmted');if(!root)return;var els=root.querySelectorAll('.hmted-reveal');
 if(!('IntersectionObserver' in window)||window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 var ob=new IntersectionObserver(function(entries){entries.forEach(function(entry){if(entry.isIntersecting){entry.target.classList.add('is-visible');ob.unobserve(entry.target);}});},{threshold:0.08,rootMargin:'0px 0px 45px 0px'});
 els.forEach(function(el){ob.observe(el);});root.classList.add('hmted-motion');}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
})();