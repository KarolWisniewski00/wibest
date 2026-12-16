export function createVolatileCache({ maxEntries = 8, maxBytes = 2_000_000, maxAge = 120_000 } = {}) {
    const entries = new Map();
    let bytes = 0;
    function remove(key) {
        bytes -= entries.get(key)?.size ?? 0;
        entries.delete(key);
    }
    return {
        get(key) {
            const entry = entries.get(key);
            if (!entry || Date.now() - entry.time > maxAge) {
                remove(key);
                return undefined;
            }
            entries.delete(key);
            entries.set(key, entry);
            return entry.value;
        },
        set(key, value) {
            remove(key);
            const size = JSON.stringify(value).length * 2;
            if (size > maxBytes) return;
            entries.set(key, { value, size, time: Date.now() });
            bytes += size;
            while (entries.size > maxEntries || bytes > maxBytes) remove(entries.keys().next().value);
        },
        clear() {
            entries.clear();
            bytes = 0;
        },
    };
}

export class ReadAccessChanged extends Error {
    constructor(status) {
        super('Access to the view changed.');
        this.status = status;
    }
}

export async function fetchVersionedRead(url, { context, signal, etag, headers = {} }) {
    const response = await fetch(url, {
        cache: 'no-store',
        credentials: 'same-origin',
        signal,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...headers,
            ...(etag ? { 'If-None-Match': etag } : {}),
        },
    });
    if ([401, 403, 404, 419].includes(response.status) || response.redirected) throw new ReadAccessChanged(response.status);
    if (response.status !== 304 && !response.ok) throw new Error(`HTTP ${response.status}`);
    if (response.headers.get('X-Wibest-Context') !== context) throw new ReadAccessChanged(response.status);
    if (response.status === 304) return { etag, unchanged: true };

    return { data: await response.json(), etag: response.headers.get('ETag') };
}

export function createReadQueue() {
    let generation = 0;
    let pending;
    let running;

    function advance() {
        generation++;
        pending = undefined;
        running?.controller.abort();
        running = undefined;
    }

    function run(task, { after = false } = {}) {
        if (running) {
            if (after) pending = task;
            return running.promise;
        }
        const controller = new AbortController();
        const expected = generation;
        const current = () => expected === generation && !controller.signal.aborted;
        const entry = { controller };
        running = entry;
        entry.promise = Promise.resolve().then(() => task({ signal: controller.signal, current })).finally(() => {
            if (running !== entry) return;
            running = undefined;
            const next = pending;
            pending = undefined;
            if (next) run(next);
        });
        return entry.promise;
    }

    return { run, advance, get busy() { return Boolean(running); } };
}

export function watchReadChanges({ echo, channel, eventName, refresh }) {
    const seen = new Set();
    let subscription;
    let subscribed = false;
    let hasSubscribed = false;
    let refreshedAt = Date.now();
    let timer;
    let poll;
    const connection = echo?.connector?.pusher?.connection;

    function schedule(delay = 200) {
        clearTimeout(timer);
        if (document.visibilityState === 'hidden' || navigator.onLine === false) return;
        timer = setTimeout(() => {
            refreshedAt = Date.now();
            refresh();
        }, delay);
    }

    function acceptEvent(event) {
        if (!event.change || seen.has(event.change)) return;
        seen.add(event.change);
        if (seen.size > 64) seen.delete(seen.values().next().value);
        schedule();
    }

    function connectionChanged({ current }) {
        if (current !== 'connected') subscribed = false;
    }

    function resume() {
        if (!subscription && echo && channel) {
            subscription = echo.private(channel).listen(eventName, acceptEvent)
                .subscribed(() => {
                    subscribed = true;
                    if (hasSubscribed || Date.now() - refreshedAt > 2000) schedule(0);
                    hasSubscribed = true;
                }).error(() => {
                    subscribed = false;
                    schedule(0);
                });
            connection?.bind('state_change', connectionChanged);
        }
        clearInterval(poll);
        poll = setInterval(() => {
            if (Date.now() - refreshedAt >= (subscribed ? 90_000 : 30_000)) schedule(0);
        }, 5000);
    }

    function pause() {
        clearTimeout(timer);
        clearInterval(poll);
        connection?.unbind('state_change', connectionChanged);
        if (subscription) echo.leave(channel);
        subscription = undefined;
        subscribed = false;
    }

    resume();
    return { schedule, resume, pause };
}
