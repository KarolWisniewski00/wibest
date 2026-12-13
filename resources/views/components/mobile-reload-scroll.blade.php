<script>
    (() => {
        const navigation = performance.getEntriesByType('navigation')[0];

        const touchDevice = navigator.maxTouchPoints > 0 || matchMedia('(pointer: coarse)').matches;

        if (!touchDevice || location.hash || navigation?.type === 'back_forward') {
            return;
        }

        const previousRestoration = history.scrollRestoration;
        history.scrollRestoration = 'manual';

        const userEvents = ['touchstart', 'pointerdown', 'wheel', 'keydown'];
        let settleTimer;

        function resetScroll() {
            if (window.scrollX !== 0 || window.scrollY !== 0) {
                window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
            }
        }

        function finish() {
            clearTimeout(settleTimer);
            window.removeEventListener('scroll', resetScroll);
            window.removeEventListener('pageshow', settle);
            window.removeEventListener('pagehide', finish);
            for (const event of userEvents) {
                window.removeEventListener(event, finish, true);
            }
            history.scrollRestoration = previousRestoration;
        }

        function settle() {
            resetScroll();
            // Mobile browsers can restore the old offset after pageshow.
            settleTimer = setTimeout(finish, 1200);
        }

        window.addEventListener('scroll', resetScroll, { passive: true });
        window.addEventListener('pageshow', settle, { once: true });
        window.addEventListener('pagehide', finish, { once: true });
        for (const event of userEvents) {
            window.addEventListener(event, finish, { capture: true, passive: true });
        }
    })();
</script>
