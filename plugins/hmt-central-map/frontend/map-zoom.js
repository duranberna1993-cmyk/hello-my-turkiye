let mapScale = 1;
let mapX = 0;
let mapY = 0;

function renderMapZoom() {
  const svg = mapObject.contentDocument?.querySelector("svg");
  if (!svg) return;
  const w = 1000 / mapScale;
  const h = 460 / mapScale;
  mapX = Math.max(0, Math.min(1000-w,mapX));
  mapY = Math.max(0, Math.min(460-h,mapY));
  svg.setAttribute("viewBox",`${mapX} ${mapY} ${w} ${h}`);
}

function changeMapZoom(amount) {
  const cx = mapX + 500/mapScale;
  const cy = mapY + 230/mapScale;
  mapScale = Math.max(1,Math.min(5,mapScale+amount));
  mapX = cx-500/mapScale;
  mapY = cy-230/mapScale;
  renderMapZoom();
}

function resetMapZoom() {
  mapScale = 1;
  mapX = mapY = 0;
  renderMapZoom();
}

const zoomControls = document.createElement("div");
zoomControls.className = "map-zoom-controls";

for (const [label,action] of [
  ["+",()=>changeMapZoom(.5)],
  ["−",()=>changeMapZoom(-.5)],
  ["↺",resetMapZoom]
]) {
  const b = document.createElement("button");
  b.type = "button";
  b.textContent = label;
  b.onclick = action;
  zoomControls.append(b);
}
document.querySelector(".map-viewport").append(zoomControls);

function setupMapDrag() {
  const svg = mapObject.contentDocument?.querySelector("svg");
  if (!svg || svg.dataset.dragReady) return;
  svg.dataset.dragReady = "1";
  let drag = null;
  svg.addEventListener("pointerdown", e => {
    if (mapScale <= 1 || e.button !== 0) return;
    drag = {x:e.clientX,y:e.clientY};
  });
  svg.addEventListener("pointermove", e => {
    if (!drag) return;
    const r = svg.getBoundingClientRect();
    mapX -= (e.clientX-drag.x)*1000/mapScale/r.width;
    mapY -= (e.clientY-drag.y)*460/mapScale/r.height;
    drag = {x:e.clientX,y:e.clientY};
    renderMapZoom();
  });
  for (const event of ["pointerup","pointercancel","pointerleave"]) {
    svg.addEventListener(event,()=>{drag=null});
  }
}
mapObject.addEventListener("load",setupMapDrag);
setupMapDrag();

function setupPinchZoom() {
  const svg = mapObject.contentDocument?.querySelector("svg");
  if (!svg || svg.dataset.pinchReady) return;
  svg.dataset.pinchReady = "1";
  let distance = 0;

  const gap = t => Math.hypot(
    t[0].clientX-t[1].clientX,
    t[0].clientY-t[1].clientY
  );

  svg.addEventListener("touchstart", e => {
    if (e.touches.length === 2) {
      distance = gap(e.touches);
      e.preventDefault();
    }
  },{passive:false});

  svg.addEventListener("touchmove", e => {
    if (e.touches.length !== 2) return;
    e.preventDefault();
    const next = gap(e.touches);
    if (distance > 0) {
      changeMapZoom((next-distance)/65);
    }
    distance = next;
  },{passive:false});

  svg.addEventListener("touchend",()=>{distance=0});
  svg.addEventListener("touchcancel",()=>{distance=0});
}
mapObject.addEventListener("load",setupPinchZoom);
setupPinchZoom();

function preventDragClick() {
  const svg = mapObject.contentDocument?.querySelector("svg");
  if (!svg || svg.dataset.clickGuard) return;
  svg.dataset.clickGuard = "1";
  let x=0,y=0,moved=false;

  svg.addEventListener("pointerdown",e=>{
    x=e.clientX;
    y=e.clientY;
    moved=false;
  },true);

  svg.addEventListener("pointermove",e=>{
    if(e.buttons && Math.hypot(e.clientX-x,e.clientY-y)>7)
      moved=true;
  },true);

  svg.addEventListener("click",e=>{
    if(moved){
      e.preventDefault();
      e.stopImmediatePropagation();
      moved=false;
    }
  },true);
}
mapObject.addEventListener("load",preventDragClick);
preventDragClick();
