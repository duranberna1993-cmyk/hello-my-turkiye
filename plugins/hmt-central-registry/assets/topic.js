(() => {
    document.querySelectorAll('.hmt-registry-topic [data-hmt-topic-districts]').forEach(section => {
        const group = section.querySelector('[data-hmt-district-buttons]');
        const buttons = Array.from(group.querySelectorAll('button'));
        const panels = Array.from(section.querySelectorAll('[data-hmt-district-panel]'));
        const select = button => {
            const target = button.getAttribute('aria-controls');
            buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
            panels.forEach(panel => { panel.hidden = panel.id !== target; });
        };
        buttons.forEach(button => button.addEventListener('click', () => select(button)));
        select(buttons[0]);
        group.hidden = false;
    });

    if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                entry.target.setAttribute('data-entered', '');
                observer.unobserve(entry.target);
            }
        }
    }, { threshold: 0.16 });
    document.querySelectorAll('.hmt-registry-topic [data-hmt-topic-section]').forEach(section => {
        observer.observe(section);
    });
})();
