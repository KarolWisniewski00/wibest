import { captureReadPosition, restoreReadPosition } from './read-navigation';
import { createReadQueue, createVolatileCache, fetchVersionedRead, ReadAccessChanged, watchReadChanges } from './read-synchronization';

const pageSize = 3;
const historyKey = 'wibestRcp';
const returnMarker = '#rcp-list';
const logoutSignal = 'wibest:rcp:logout';
const maxRestoreAge = 60_000;
const maxHistoryAge = 2 * 60 * 60 * 1000;

function installSync(root, refresh, clear, restored = () => {}) {
    let active = true;
    const channel = root.dataset.audience;
    const connection = window.Echo?.connector?.pusher?.connection;
    const sync = watchReadChanges({
        echo: window.Echo, channel, eventName: '.rcp.changed',
        refresh: () => { if (active) refresh(); },
    });

    function invalidate(url = location.href) {
        active = false;
        sync.pause();
        clear();
        const state = { ...history.state };
        delete state[historyKey];
        history.replaceState(state, '');
        root.style.visibility = 'hidden';
        location.replace(url);
    }

    window.addEventListener('pagehide', () => {
        sync.pause();
        window.Echo?.disconnect();
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted || !active) return;
        connection?.connect();
        sync.resume();
        restored();
        sync.schedule(0);
    });
    window.addEventListener('online', () => sync.schedule(0));
    window.addEventListener('rcp:local-change', () => sync.schedule(0));
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') sync.schedule(0);
    });
    window.addEventListener('storage', event => {
        if (event.key === logoutSignal && event.newValue) invalidate();
    });
    const logoutUrl = new URL(root.dataset.logout ?? '/logout', location.href);
    function announceLogout() {
        clear();
        const state = { ...history.state };
        delete state[historyKey];
        history.replaceState(state, '');
        try {
            localStorage.setItem(logoutSignal, String(Date.now()));
            localStorage.removeItem(logoutSignal);
        } catch { /* Storage is optional. */ }
    }
    document.addEventListener('click', event => {
        if (event.target.closest('a')?.href === logoutUrl.href) announceLogout();
    }, true);
    document.addEventListener('submit', event => {
        if (event.target.action === logoutUrl.href) announceLogout();
    }, true);

    return invalidate;
}

function updateHeader(data) {
    const badge = document.querySelector('[data-rcp-task-count]');
    if (badge) {
        badge.hidden = data.countEvents <= 0;
        badge.classList.toggle('hidden', badge.hidden);
        badge.classList.toggle('flex', !badge.hidden);
        badge.querySelector('[data-rcp-task-value]').textContent = data.countEvents;
    }
    if (data.summary) window.dispatchEvent(new CustomEvent('rcp:summary', { detail: data.summary }));
    if (data.summaryError) window.dispatchEvent(new Event('rcp:summary-error'));
}

function replaceRows(container, html, empty) {
    const range = document.createRange();
    range.selectNodeContents(container);
    const nodes = range.createContextualFragment(html.length ? html.join('') : empty);
    if (!html.length) {
        container.replaceChildren(nodes);
        return;
    }

    const old = new Map([...container.children].map(node => [node.dataset.rcpRecord, node]));
    const keep = new Set();
    let before = container.firstElementChild;
    for (const next of [...nodes.children]) {
        const previous = old.get(next.dataset.rcpRecord);
        const node = previous?.isEqualNode(next) ? previous : next;
        if (previous && node !== previous) {
            const checkbox = node.querySelector('input[data-id]');
            if (checkbox) checkbox.checked = Boolean(previous.querySelector('input[data-id]')?.checked);
        }
        if (node !== before) container.insertBefore(node, before);
        keep.add(node);
        before = node.nextElementSibling;
    }
    for (const node of [...container.children]) {
        if (!keep.has(node)) node.remove();
    }
}

function mountList(root) {
    const state = JSON.parse(root.querySelector('[data-rcp-list-state]').textContent);
    state.offset ??= 0;
    const body = root.querySelector('#body');
    const list = root.querySelector('#list');
    const cardLoader = root.querySelector('[data-rcp-card-loader]').content.firstElementChild;
    const rowLoader = root.querySelector('[data-rcp-row-loader]').content.querySelector('tr');
    const memory = createVolatileCache();
    const queue = createReadQueue();
    let count = body.querySelectorAll('[data-rcp-record]').length;
    let etag;
    let lastVerified = Date.now();
    let failed = false;
    let retainPosition;
    let needsPersist = false;
    let requireAccessCheck = false;
    const desktopEmpty = root.querySelector('[data-rcp-empty]')?.content.querySelector('tr').outerHTML ?? '';
    const mobileEmpty = root.querySelector('[data-rcp-empty]')?.content.firstElementChild.outerHTML ?? '';

    function visibleRecord(id) {
        const records = (list.offsetParent ? list : body).querySelectorAll('[data-rcp-record]');
        if (id) return [...records].find(record => record.dataset.rcpRecord === id);
        return [...records].find(record => record.getBoundingClientRect().bottom >= 0);
    }

    function saveHistory(record) {
        retainPosition = {
            context: root.dataset.context, filters: state.filters, complete: state.complete, count, offset: state.offset, savedAt: Date.now(),
            record: record?.dataset.rcpRecord, scroll: captureReadPosition(record, root),
        };
        history.replaceState({ ...history.state, [historyKey]: retainPosition }, '');
    }

    function restorePosition() {
        if (!retainPosition) return;
        restoreReadPosition(retainPosition.scroll, visibleRecord(retainPosition.record), root);
        retainPosition = undefined;
    }

    function display(data, append) {
        const visible = !retainPosition && !append && visibleRecord();
        const previous = visible ? captureReadPosition(visible, root) : null;
        if (append) {
            body.insertAdjacentHTML('beforeend', data.table.join(''));
            list.insertAdjacentHTML('beforeend', data.list.join(''));
        } else {
            replaceRows(body, data.table, state.complete ? '<tr><td colspan="9" class="p-6 text-center text-gray-500 dark:text-gray-300">Brak wyników</td></tr>' :
                desktopEmpty);
            replaceRows(list, data.list, state.complete ? '<li class="p-6 text-center text-gray-500 dark:text-gray-300">Brak wyników</li>' :
                mobileEmpty);
        }
        count = append ? count + data.table.length : data.table.length;
        state.more = data.more;
        state.revision = data.revision;
        window.dispatchEvent(new Event('rcp:rows-updated'));
        updateHeader(data);
        if (previous) restoreReadPosition(previous, visibleRecord(visible.dataset.rcpRecord), root);
        restorePosition();
        root.style.removeProperty('visibility');
    }

    function setLoading(amount) {
        function skeleton(template) {
            const node = template.cloneNode(true);
            node.removeAttribute('id');
            node.classList.remove('hidden');
            node.dataset.rcpLoading = '';
            return node;
        }
        for (const [container, template] of [[body, rowLoader], [list, cardLoader]]) {
            container.replaceChildren(...Array.from({ length: amount }, () => skeleton(template)));
        }
    }

    function hideLoaders() {
        root.querySelectorAll('[data-rcp-loading], #loader, #loader-card').forEach(node => node.remove());
    }

    function requestUrl(append = false) {
        const url = new URL(root.dataset.endpoint, location.href);
        for (const [name, value] of Object.entries(state.filters)) {
            if (Array.isArray(value)) value.forEach(item => url.searchParams.append(`${name}[]`, item));
            else if (value) url.searchParams.set(name, typeof value === 'boolean' ? '1' : value);
        }
        if (state.complete) url.searchParams.set('complete', '1');
        const offset = state.offset + (append ? count : 0);
        if (offset) url.searchParams.set('offset', String(offset));
        const limit = state.complete || append ? pageSize : Math.min(10000, Math.max(pageSize, count));
        url.searchParams.set('limit', String(limit));
        return url;
    }

    function query({ append = false, persist = false, after = false } = {}) {
        return queue.run(async ({ signal, current }) => {
            const url = requestUrl(append);
            const key = url.href;
            if (persist) url.searchParams.set('persist', '1');
            try {
                const result = await fetchVersionedRead(url, {
                    context: root.dataset.context, signal, etag: append ? undefined : etag,
                });
                if (!current()) return;
                lastVerified = Date.now();
                requireAccessCheck = false;
                needsPersist = false;
                hideLoaders();
                if (append && result.data.revision !== state.revision) {
                    etag = undefined;
                    query({ after: true });
                    return;
                }
                if (!append) etag = result.etag;
                if (!result.unchanged) {
                    if (!append) memory.set(key, result);
                    display(result.data, append);
                } else {
                    restorePosition();
                    root.style.removeProperty('visibility');
                }
                failed = false;
                requestAnimationFrame(fillViewport);
            } catch (error) {
                if (!current()) return;
                failed = true;
                hideLoaders();
                if (error instanceof ReadAccessChanged) {
                    invalidate();
                } else if (persist && !body.querySelector('[data-rcp-record]')) {
                    replaceRows(body, [], '<tr><td colspan="9" class="p-6 text-center">Nie udało się pobrać danych</td></tr>');
                }
                if (!requireAccessCheck) {
                    restorePosition();
                    root.style.removeProperty('visibility');
                }
            }
        }, { after });
    }

    function fillViewport() {
        if (failed || queue.busy || !state.more || document.visibilityState === 'hidden') return;
        const container = list.offsetParent ? list : body;
        if (container.getBoundingClientRect().bottom > window.innerHeight + 100) return;
        const loader = (container === list ? cardLoader : rowLoader).cloneNode(true);
        loader.classList.remove('hidden');
        container.append(loader);
        query({ append: true });
    }

    function revalidate() {
        query({ persist: needsPersist, after: true });
    }

    const invalidate = installSync(root, revalidate, () => {
        queue.advance();
        memory.clear();
        body.replaceChildren();
        list.replaceChildren();
    }, () => {
        retainPosition = history.state?.[historyKey];
        requireAccessCheck = Date.now() - lastVerified > maxRestoreAge;
        if (requireAccessCheck) root.style.visibility = 'hidden';
        else restorePosition();
    });

    window.wibestOpenRcpSession = (href, target) => {
        const record = target.closest('[data-rcp-record]');
        if (!root.contains(record)) return location.assign(href);
        saveHistory(record);
        const url = new URL(href, location.href);
        url.hash = returnMarker;
        location.assign(url);
    };
    root.addEventListener('click', event => {
        const link = event.target.closest('a[data-rcp-open]');
        if (!link || !plainClick(event)) return;
        event.preventDefault();
        window.wibestOpenRcpSession(link.href, link);
    });
    window.addEventListener('rcp:list-filter', ({ detail }) => {
        if (state.complete && JSON.stringify(state.filters) === JSON.stringify(detail) && !failed) return;
        queue.advance();
        etag = undefined;
        state.filters = detail;
        state.complete = true;
        state.more = false;
        state.offset = 0;
        needsPersist = true;
        count = 0;
        const cached = memory.get(requestUrl().href);
        if (cached) {
            etag = cached.etag;
            display(cached.data, false);
        } else {
            setLoading(3);
        }
        query({ persist: true });
    });
    window.addEventListener('scroll', fillViewport, { passive: true, capture: true });
    window.addEventListener('resize', fillViewport, { passive: true });
    history.scrollRestoration = 'manual';
    const restored = history.state?.[historyKey];
    if (root.style.visibility === 'hidden' && restored?.context === root.dataset.context && Date.now() - restored.savedAt < maxHistoryAge) {
        retainPosition = restored;
        state.filters = restored.filters;
        state.complete = restored.complete;
        state.offset = restored.offset ?? 0;
        count = restored.count;
        window.dispatchEvent(new CustomEvent('rcp:restore-filters', { detail: state.filters }));
        query();
    } else {
        root.style.removeProperty('visibility');
        updateHeader(state);
        requestAnimationFrame(() => {
            fillViewport();
            if (!queue.busy && document.getElementById('attendance-summary-wrapper')) query();
        });
    }
}

function plainClick(event) {
    return event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
}

function mountPreview(root) {
    const back = document.querySelector('[data-rcp-back]');
    const queue = createReadQueue();
    let etag;
    let editedForm;
    let serverHtml = root.innerHTML.trim();
    let previewTimer;
    const invalidate = installSync(root, () => queue.run(async ({ signal, current }) => {
        try {
            const result = await fetchVersionedRead(location.href, {
                signal, context: root.dataset.context, etag, headers: { 'X-Rcp-Preview': '1' },
            });
            if (!current() || result.unchanged) return;
            const { html, countEvents } = result.data;
            updateHeader({ countEvents });
            etag = result.etag;
            if (html.trim() === serverHtml) return;
            serverHtml = html.trim();
            const active = document.activeElement;
            const focusedForm = root.contains(active) && active.matches('input, textarea, [contenteditable]') ? active.closest('form') : null;
            const preservedForm = editedForm ?? focusedForm;
            if (preservedForm) {
                const next = document.createElement('template');
                next.innerHTML = html;
                for (const section of root.querySelectorAll('[data-rcp-preview-section]')) {
                    if (section.contains(preservedForm)) continue;
                    const match = next.content.querySelector(`[data-rcp-preview-section="${section.dataset.rcpPreviewSection}"]`);
                    if (match && !section.isEqualNode(match)) section.replaceWith(match);
                }
            } else {
                root.innerHTML = html;
            }
            initControls();
        } catch (error) {
            if (current() && error instanceof ReadAccessChanged) invalidate(error.status === 404 ? back.href : location.href);
        }
    }, { after: true }), () => {
        queue.advance();
        etag = undefined;
        clearInterval(previewTimer);
        root.replaceChildren();
    });

    function initControls() {
        clearInterval(previewTimer);
        const timer = root.querySelector('[data-rcp-preview-start]');
        if (timer) {
            function tick() {
                const seconds = Math.max(0, Math.floor((Date.now() - Number(timer.dataset.rcpPreviewStart)) / 1000));
                timer.textContent = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60]
                    .map(value => String(value).padStart(2, '0')).join(':');
            }
            tick();
            previewTimer = setInterval(tick, 1000);
        }
        initTaskEditor(root);
    }

    const markEdited = event => { editedForm = event.target.closest('form') ?? editedForm; };
    root.addEventListener('input', markEdited);
    root.addEventListener('change', markEdited);
    back.addEventListener('click', event => {
        if (!plainClick(event) || location.hash !== returnMarker || !document.referrer) return;
        const referrer = new URL(document.referrer);
        const listUrl = new URL(back.href);
        if (referrer.origin !== listUrl.origin || referrer.pathname !== listUrl.pathname) return;
        event.preventDefault();
        history.back();
    });
    initControls();
}

let quillLoading;
function initTaskEditor(root) {
    const editor = root.querySelector('#myForm [data-rcp-editor]');
    if (!editor || editor.dataset.initialized) return;
    editor.dataset.initialized = 'true';
    if (!quillLoading) {
        const stylesheet = document.createElement('link');
        stylesheet.rel = 'stylesheet';
        stylesheet.href = 'https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css';
        document.head.append(stylesheet);
        quillLoading = new Promise((resolve, reject) => {
            if (window.Quill) return resolve(window.Quill);
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js';
            script.onload = () => resolve(window.Quill);
            script.onerror = reject;
            document.head.append(script);
        });
    }
    quillLoading.then(Quill => {
        if (!root.contains(editor)) return;
        const quill = new Quill(editor, {
            theme: 'snow', placeholder: '👈 Wpisz tutaj treść...',
            modules: { toolbar: [['bold', 'italic', 'underline']] },
        });
        const form = editor.closest('form');
        form.addEventListener('submit', () => { form.elements.content.value = quill.root.innerHTML; });
        quill.on('text-change', (_delta, _old, source) => {
            if (source === 'user') editor.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }).catch(() => { quillLoading = undefined; });
}

export function installRcpViews() {
    const list = document.querySelector('[data-rcp-list]');
    const preview = document.querySelector('[data-rcp-preview]');
    if (list) mountList(list);
    if (preview) mountPreview(preview);
}
