(() => {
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
