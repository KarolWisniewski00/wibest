<script>
    (() => {
        const navigation = performance.getEntriesByType('navigation')[0];

        if (navigation?.type !== 'reload' || location.hash || !matchMedia('(pointer: coarse)').matches) {
            return;
        }

        const previousRestoration = history.scrollRestoration;
        history.scrollRestoration = 'manual';

        window.addEventListener('pageshow', () => {
            requestAnimationFrame(() => {
                window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
                history.scrollRestoration = previousRestoration;
            });
        }, { once: true });
    })();
</script>
