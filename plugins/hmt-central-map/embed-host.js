window.addEventListener("message", event => {
  if (event.origin !== location.origin) return;
  if (event.data?.type !== "hmt-map-resize") return;

  const height = Number(event.data.height);
  if (!Number.isFinite(height) || height < 100 || height > 5000) return;

  document.querySelectorAll("iframe.hmt-central-map").forEach(frame => {
    if (frame.contentWindow === event.source) {
      frame.style.height = Math.ceil(height) + "px";
    }
  });
});
