import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const view = readFileSync(new URL('../resources/views/components/mobile-reload-scroll.blade.php', import.meta.url), 'utf8');
const script = view.match(/<script>([\s\S]*)<\/script>/)[1];

function mobilePage({ scrollY = 0, scrollable = false } = {}) {
    const listeners = new Map();
    const addEventListener = (name, handler, options) => listeners.set(name, { handler, options });
    const actions = [];
    const body = {};
    const target = {
        closest: () => null,
        parentElement: body,
        clientHeight: 100,
        scrollHeight: scrollable ? 300 : 100,
    };
    const window = {
        scrollY,
        addEventListener,
        scrollTo: ({ top }) => actions.push(['scroll', top]),
        location: { reload: () => actions.push(['reload']) },
    };
    runInNewContext(script, {
        window,
        document: { documentElement: { style: {} }, body, addEventListener },
        matchMedia: () => ({ matches: true }),
        navigator: { maxTouchPoints: 5 },
        getComputedStyle: () => ({ overflowY: scrollable ? 'auto' : 'visible' }),
    });

    return {
        actions,
        listeners,
        send(name, { y = 100, x = 200, cancelable = true } = {}) {
            const event = {
                target,
                touches: [{ clientY: y, clientX: x }],
                cancelable,
                defaultPrevented: false,
                preventDefault() {
                    assert.equal(cancelable, true);
                    this.defaultPrevented = true;
                },
            };
            listeners.get(name)?.handler(event);
            return event.defaultPrevented;
        },
    };
}

test('registers the active move listener before the first touch and reloads at scroll zero', () => {
    const page = mobilePage();
    assert.equal(page.listeners.get('touchmove').options.passive, false);
    page.send('touchstart');
    assert.equal(page.send('touchmove', { y: 170 }), true);
    page.send('touchend');
    assert.deepEqual(page.actions, [['scroll', 0], ['reload']]);
});

test('a non-cancelable move can still finish the refresh gesture', () => {
    const page = mobilePage();
    page.send('touchstart');
    assert.equal(page.send('touchmove', { y: 130, cancelable: false }), false);
    assert.equal(page.send('touchmove', { y: 170, cancelable: false }), false);
    page.send('touchend');
    assert.deepEqual(page.actions, [['scroll', 0], ['reload']]);
});

test('normal scrolling, nested scrollers and short pulls do not refresh', () => {
    for (const [options, y] of [[{ scrollY: 100 }, 180], [{ scrollable: true }, 180], [{}, 65], [{}, 130]]) {
        const page = mobilePage(options);
        page.send('touchstart');
        page.send('touchmove', { y });
        page.send('touchend');
        assert.deepEqual(page.actions, []);
    }
});
