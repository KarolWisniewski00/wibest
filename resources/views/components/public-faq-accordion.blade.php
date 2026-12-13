<div class="mx-auto max-w-3xl space-y-4">
    {{ $slot }}
</div>
<script>
    (() => {
        const accordion = document.currentScript.previousElementSibling;
        let openButton = null;
        const resize = new ResizeObserver(() => {
            if (openButton) {
                const panel = openButton.nextElementSibling;
                panel.style.maxHeight = panel.scrollHeight + 'px';
            }
        });

        function setExpanded(button, expanded) {
            const panel = button.nextElementSibling;
            button.setAttribute('aria-expanded', expanded);
            panel.inert = !expanded;
            panel.classList.toggle('border-t', expanded);
            panel.style.maxHeight = expanded ? panel.scrollHeight + 'px' : '';
            button.querySelector('.toggle-icon').style.transform = expanded ? 'rotate(45deg)' : 'rotate(0deg)';
        }

        accordion.addEventListener('click', event => {
            const button = event.target.closest('.faq-toggle');
            if (!button) return;

            const shouldOpen = button !== openButton;
            resize.disconnect();
            if (openButton) setExpanded(openButton, false);
            openButton = shouldOpen ? button : null;
            if (openButton) {
                setExpanded(openButton, true);
                resize.observe(openButton.nextElementSibling.firstElementChild);
            }
        });
    })();
</script>
