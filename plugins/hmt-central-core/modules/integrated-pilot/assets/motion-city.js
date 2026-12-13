(() => {
  const albums = [...document.querySelectorAll('.hmtip--motion .hmtmotion__album--stack')];
  if (!albums.length) return;
  const stacked = matchMedia('(min-width: 760px) and (prefers-reduced-motion: no-preference)');
  let scheduled = false;
  const draw = () => {
    scheduled = false;
    for (const album of albums) {
      if (!stacked.matches) {
        album.style.removeProperty('--spread');
        continue;
      }
      const box = album.getBoundingClientRect();
      const distance = Math.abs(box.top + box.height / 2 - innerHeight / 2);
      const spread = Math.max(.12, 1 - distance / (innerHeight * .8));
      album.style.setProperty('--spread', spread.toFixed(3));
    }
  };
  const schedule = () => {
    if (scheduled) return;
    scheduled = true;
    requestAnimationFrame(draw);
  };
  addEventListener('scroll', schedule, { passive: true });
  addEventListener('resize', schedule);
  stacked.addEventListener('change', schedule);
  draw();
})();
