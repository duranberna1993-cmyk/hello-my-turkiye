/* HMT Places v47: row-based hover motion only. Does not filter cards or touch surrounding page sections. */
(function () {
  'use strict';
  var classes = ['hmtplaces__row-a', 'hmtplaces__row-b', 'hmtplaces__row-c'];
  var pending = false;
  function layout(section) {
    var cards = section.querySelectorAll('.hmtplaces__card');
    var row = -1, previousTop = null;
    for (var i = 0; i < cards.length; i++) {
      var card = cards[i], top = Math.round(card.getBoundingClientRect().top);
      if (previousTop === null || Math.abs(previousTop - top) > 6) { row++; previousTop = top; }
      for (var j = 0; j < classes.length; j++) { card.classList.remove(classes[j]); }
      card.classList.add(classes[row % classes.length]);
    }
  }
  function update() {
    if (pending) return;
    pending = true;
    window.requestAnimationFrame(function () {
      pending = false;
      document.querySelectorAll('.hmtplaces').forEach(layout);
    });
  }
  function init() {
    var sections = document.querySelectorAll('.hmtplaces');
    if (!sections.length) return;
    update();
    if ('ResizeObserver' in window) {
      var observer = new ResizeObserver(update);
      sections.forEach(function (section) {
        var grid = section.querySelector('.hmtplaces__grid');
        if (grid) observer.observe(grid);
      });
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
  else init();
  window.addEventListener('resize', update, {passive: true});
  window.addEventListener('load', update, {once: true});
})();
