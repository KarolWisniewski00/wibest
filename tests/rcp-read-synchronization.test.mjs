import assert from 'node:assert/strict';
import test from 'node:test';
import { createReadQueue, createVolatileCache } from '../resources/js/read-synchronization.js';

test('volatile entries are bounded, evicted by use and cleared with the scope', () => {
    const cache = createVolatileCache({ maxEntries: 2, maxBytes: 32 });
    cache.set('range 1', 'row 1');
    cache.set('range 2', 'row 2');
    assert.equal(cache.get('range 1'), 'row 1');
    cache.set('range 3', 'row 3');
    assert.equal(cache.get('range 2'), undefined);
    cache.set('oversized', 'x'.repeat(32));
    assert.equal(cache.get('oversized'), undefined);
    cache.clear();
    assert.equal(cache.get('range 1'), undefined);
    assert.equal(cache.get('range 3'), undefined);
});

test('refreshes coalesce and responses from a previous filter are discarded', async () => {
    const queue = createReadQueue();
    let finish;
    const requests = [];
    const first = queue.run(async ({ current }) => {
        requests.push('first');
        await new Promise(resolve => { finish = resolve; });
        if (current()) requests.push('stale result');
    });
    await Promise.resolve();
    assert.equal(queue.run(() => { requests.push('duplicate'); }), first);
    queue.run(() => { requests.push('old retry'); }, { after: true });

    queue.advance();
    await queue.run(() => { requests.push('new filter'); });
    finish();
    await first;
    assert.deepEqual(requests, ['first', 'new filter']);
});
