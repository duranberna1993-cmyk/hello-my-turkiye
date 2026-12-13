(() => {
  if (window.parent === window) return;

  document.documentElement.classList.add("hmt-embedded");

  function resize() {
    window.parent.postMessage({
      type: "hmt-map-resize",
      height: Math.ceil(document.body.getBoundingClientRect().height)
    }, location.origin);
  }

  const observer = new ResizeObserver(resize);
  observer.observe(document.body);
  window.addEventListener("load", resize);
  document.fonts.ready.then(resize);
  resize();
})();

(() => {
  const lang = new URLSearchParams(location.search).get("lang");

  if (lang === "tr" || lang === "en") {
    document.querySelector('[data-language="' + lang + '"]')?.click();
  }
})();
