<script>
    (() => {
        if (!matchMedia('(pointer: coarse)').matches && !navigator.maxTouchPoints) {
            return;
        }

        const root = document.documentElement;
        root.style.overscrollBehaviorY = 'none';
        let pull;

        function cancelPull() {
            pull = null;
        }

        function trackPull(event) {
            if (!pull) {
                return;
            }
            if (event.defaultPrevented || event.touches.length !== 1) {
                cancelPull();
                return;
            }

            const touch = event.touches[0];
            const down = touch.clientY - pull.y;
            const across = Math.abs(touch.clientX - pull.x);

            if (!pull.claimed) {
                if (down < -8 || across > Math.max(8, down)) {
                    cancelPull();
                    return;
                }
                if (down <= across) {
                    return;
                }
                pull.claimed = true;
            }

            if (event.cancelable) {
                event.preventDefault();
            }
            pull.ready = down >= 56 && down > across;
        }

        // WebKit can deliver non-cancelable moves when the listener is added during touchstart.
        document.addEventListener('touchmove', trackPull, { passive: false });

        window.addEventListener('touchstart', event => {
            cancelPull();
            if (event.defaultPrevented || event.touches.length !== 1 || window.scrollY > 1) {
                return;
            }
            if (event.target.closest('input, textarea, select, [contenteditable="true"], dialog, [role="dialog"], .gm-style')) {
                return;
            }

            for (let element = event.target; element && element !== document.body; element = element.parentElement) {
                if (element.scrollHeight > element.clientHeight && /^(auto|scroll)$/.test(getComputedStyle(element).overflowY)) {
                    return;
                }
            }

            const touch = event.touches[0];
            pull = { x: touch.clientX, y: touch.clientY, claimed: false, ready: false };
        }, { passive: true });

        window.addEventListener('touchend', () => {
            const refresh = pull?.ready;
            cancelPull();
            if (refresh) {
                window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
                window.location.reload();
            }
        }, { passive: true });

        window.addEventListener('touchcancel', cancelPull, { passive: true });
    })();
</script>
