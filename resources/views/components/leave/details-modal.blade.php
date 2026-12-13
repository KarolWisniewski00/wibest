<dialog id="leave-details-modal" aria-labelledby="leave-details-title" class="m-auto w-[calc(100%-2rem)] max-w-5xl max-h-[calc(100dvh-2rem)] overflow-y-auto overscroll-contain rounded-3xl border border-gray-200 bg-gray-50 p-0 text-gray-900 shadow-2xl dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100">
    <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-gray-200 bg-white px-5 py-3 sm:px-8 dark:border-gray-700 dark:bg-gray-800">
        <h2 id="leave-details-title" class="text-lg font-semibold tracking-tight">Podgląd e-wniosku</h2>
        <form method="dialog">
            <button type="submit" autofocus aria-label="Zamknij podgląd wniosku" class="flex h-11 w-11 items-center justify-center rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-600 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600 dark:focus-visible:ring-green-300"><i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i></button>
        </form>
    </div>
    <div data-leave-modal-content class="p-3 sm:p-5"></div>
</dialog>
<style>
    #leave-details-modal::backdrop { background: rgb(0 0 0 / 50%); }
    html:has(#leave-details-modal[open]) { overflow: hidden; }
</style>
<script>
    (() => {
        const dialog = document.getElementById('leave-details-modal');
        let trigger = null;
        dialog.addEventListener('click', async function (event) {
            const button = event.target.closest('[data-leave-toggle-url]');
            if (!button || button.disabled) return;
            button.disabled = true;
            const error = dialog.querySelector('[data-leave-action-error]');
            try {
                const response = await fetch(button.dataset.leaveToggleUrl, { headers: { Accept: 'application/json' } });
                if (!response.ok || !(await response.json()).success) throw new Error();
                window.location.reload();
            } catch {
                error.textContent = 'Nie udało się zmienić realizacji wniosku. Spróbuj ponownie.';
                error.classList.remove('hidden');
                button.disabled = false;
            }
        });
        document.addEventListener('click', function (event) {
            const row = event.target.closest('[data-leave-record]');
            const button = event.target.closest('[data-open-leave]');
            if (!row || (event.target.closest('a, button, input, label, select, textarea') && !button)) return;
            if (window.getSelection().toString() || dialog.open) return;
            const template = row.querySelector('[data-leave-details]');
            if (!template) return;
            const content = template.content.cloneNode(true);
            const status = row.querySelector('[class*="status_"]');
            const badge = content.querySelector('[data-leave-modal-status]');
            if (badge) {
                const currentStatus = (status?.textContent ?? badge.textContent).trim();
                badge.textContent = currentStatus;
                badge.dataset.tone = ['zaakceptowane', 'zrealizowane'].includes(currentStatus) ? 'positive'
                    : ['oczekujące', 'odblokowane'].includes(currentStatus) ? 'pending'
                    : ['odrzucone', 'anulowane', 'zablokowane'].includes(currentStatus) ? 'negative' : 'neutral';
                badge.classList.remove('text-green-300', 'dark:text-green-300', 'text-yellow-500', 'dark:text-yellow-300', 'text-red-300', 'dark:text-red-300');
                const color = { positive: 'green', pending: 'yellow', negative: 'red' }[badge.dataset.tone];
                if (color) badge.classList.add(`text-${color}-${color === 'yellow' ? '500' : '300'}`, `dark:text-${color}-300`);
            }
            trigger = button || row.querySelector('[data-open-leave]');
            dialog.querySelector('[data-leave-modal-content]').replaceChildren(content);
            window.wibestLeaveCalendar?.(dialog.querySelector('[data-leave-calendar]'));
            dialog.showModal();
            dialog.scrollTop = 0;
        });
        dialog.addEventListener('close', () => trigger?.focus({ preventScroll: true }));
        dialog.addEventListener('click', function (event) {
            if (event.target !== this) return;
            const bounds = this.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) this.close();
        });
    })();
</script>
