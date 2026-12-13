(() => {
    const view = document.querySelector('.hmt-cities-view');
    if (!view) return;
    const select = view.querySelector('#at-city-select');
    const go = view.querySelector('#at-city-go');
    if (!select || !go) return;
    const open = () => {
        if (!select.value) { select.focus(); return; }
        const url = new URL(select.value, window.location.href);
        if (url.origin === window.location.origin) window.location.assign(url.href);
    };
    go.addEventListener('click', open);
    select.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        open();
    });
})();
