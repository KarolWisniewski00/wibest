const $ = window.jQuery;

if ($) {
    const $form = $('#blog-filters');
    const $results = $('#blog-results');
    const $content = $('#blog-results-content');
    const $loader = $('#blog-results-loader');
    const $spinner = $('#blog-search-spinner');
    const $status = $('#blog-results-status');
    const $error = $('#blog-results-error');
    let activeRequest;
    let searchTimer;
    let retry;

    function cancelPendingSearch() {
        window.clearTimeout(searchTimer);
        activeRequest?.abort();
    }

    function formUrl(scrollToResults = false) {
        const url = new URL($form.attr('action'), window.location.href);
        url.hash = scrollToResults ? 'blog-results' : '';

        for (const { name, value } of $form.serializeArray()) {
            const filterValue = name === 'q' ? value.trim() : value;

            if (filterValue !== '') {
                url.searchParams.set(name, filterValue);
            }
        }

        return url;
    }

    function syncForm(url) {
        $form.find('[name]').each(function () {
            this.value = url.searchParams.get(this.name) ?? '';

            if (this.selectedIndex === -1) {
                this.value = '';
            }
        });
    }

    function loadResults(url, { scrollToResults = false, updateHistory = true } = {}) {
        cancelPendingSearch();
        $error.prop('hidden', true);
        $content.attr('aria-busy', 'true');
        $status.text('Wczytywanie wpisów');

        const loaderTimer = window.setTimeout(() => {
            $loader.prop('hidden', false);
            $spinner.prop('hidden', false);

            if (scrollToResults) {
                $results[0].scrollIntoView();
            }
        }, 150);

        const showError = () => {
            retry = () => loadResults(url, { scrollToResults, updateHistory });
            $status.empty();
            $error.prop('hidden', false);
        };

        activeRequest = $.ajax({ url: url.pathname + url.search, dataType: 'html', timeout: 10000 });
        activeRequest.done((html) => {
            const $fragment = $($.parseHTML(html)).filter('[data-blog-results-fragment]');

            if ($fragment.length !== 1) {
                showError();
                return;
            }

            $content.empty().append($fragment);
            $status.text(`Liczba wpisów ${$fragment.attr('data-count')}`);

            if (updateHistory && url.href !== window.location.href) {
                window.history.pushState(null, '', url.href);
            }

            if (scrollToResults) {
                $content.find('#blog-results-title')[0].focus({ preventScroll: true });
                $results[0].scrollIntoView();
            }
        }).fail((_response, status) => {
            if (status !== 'abort') {
                showError();
            }
        }).always(() => {
            window.clearTimeout(loaderTimer);
            $loader.prop('hidden', true);
            $spinner.prop('hidden', true);
            $content.attr('aria-busy', 'false');
            activeRequest = null;
        });
    }

    $form.on('submit', (event) => {
        event.preventDefault();
        loadResults(formUrl(true), { scrollToResults: true });
    });

    $form.on('input', 'input[type="search"]', () => {
        cancelPendingSearch();
        searchTimer = window.setTimeout(() => loadResults(formUrl()), 300);
    });

    $form.on('change', 'select', () => loadResults(formUrl()));

    $results.on('click', '[data-blog-reset], [data-blog-page], [data-blog-pagination] a', function (event) {
        if (event.button > 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        const url = new URL(this.href);

        if (this.hasAttribute('data-blog-reset')) {
            syncForm(url);
            url.hash = 'blog-results';
        }

        loadResults(url, { scrollToResults: true });
    });

    $('#blog-results-retry').on('click', () => retry?.());

    $(window).on('popstate', () => {
        const url = new URL(window.location.href);
        syncForm(url);
        loadResults(url, { updateHistory: false });
    });
}
