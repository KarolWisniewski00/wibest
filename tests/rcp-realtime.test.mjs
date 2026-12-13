import assert from 'node:assert/strict';
import test from 'node:test';
import { installRcpRealtime } from '../resources/js/rcp-realtime.js';

function realtimeHarness(connectionState = 'connecting') {
    const channelListeners = new Map();
    const connectionListeners = new Map();
    const documentListeners = new Map();
    const windowListeners = new Map();
    const subscriptions = [];

    const echo = {
        private(channel) {
            subscriptions.push(channel);
            return {
                listen(event, callback) {
                    channelListeners.set(event, callback);
                    return this;
                },
            };
        },
        connector: {
            pusher: {
                connection: {
                    state: connectionState,
                    bind(event, callback) {
                        connectionListeners.set(event, callback);
                    },
                },
            },
        },
    };

    const documentObject = {
        visibilityState: 'hidden',
        addEventListener(event, callback) {
            documentListeners.set(event, callback);
        },
    };
    const windowObject = {
        addEventListener(event, callback) {
            windowListeners.set(event, callback);
        },
    };

    return {
        echo,
        documentObject,
        windowObject,
        subscriptions,
        channelListeners,
        connectionListeners,
        documentListeners,
        windowListeners,
    };
}

test('RCP realtime notifies once and only after a remote event is synchronized', () => {
    const harness = realtimeHarness();
    let syncs = 0;
    let notifications = 0;
    let finishSynchronization;

    installRcpRealtime({
        echo: harness.echo,
        userId: 15,
        sync: onSynchronized => {
            syncs++;
            finishSynchronization = onSynchronized;
        },
        onRemoteChange: () => notifications++,
        documentObject: harness.documentObject,
        windowObject: harness.windowObject,
    });

    assert.deepEqual(harness.subscriptions, ['user.15']);
    const receive = harness.channelListeners.get('.work-session.updated');
    const start = {user_id: 15, work_session_id: 91, status: 'W trakcie pracy', start_time: '08:00:00', end_time: null};

    receive({...start, user_id: 16});
    assert.equal(syncs, 0);
    receive(start);
    receive(start);
    assert.equal(syncs, 1);
    assert.equal(notifications, 0);
    finishSynchronization();
    assert.equal(notifications, 1);

    receive({...start, status: 'Praca zakończona', end_time: '16:00:00'});
    assert.equal(syncs, 2);
    assert.equal(notifications, 1);
    finishSynchronization();
    assert.equal(notifications, 2);
});

test('RCP realtime resynchronizes after reconnect and when a suspended page returns', () => {
    const harness = realtimeHarness();
    let syncs = 0;
    let notifications = 0;

    installRcpRealtime({
        echo: harness.echo,
        userId: 15,
        sync: () => syncs++,
        onRemoteChange: () => notifications++,
        documentObject: harness.documentObject,
        windowObject: harness.windowObject,
    });

    const connected = harness.connectionListeners.get('connected');
    connected();
    assert.equal(syncs, 0, 'initial connection uses the normal initial status request');
    connected();
    assert.equal(syncs, 1, 'reconnect requests authoritative backend state');

    harness.documentListeners.get('visibilitychange')();
    assert.equal(syncs, 1);
    harness.documentObject.visibilityState = 'visible';
    harness.documentListeners.get('visibilitychange')();
    harness.windowListeners.get('online')();
    harness.windowListeners.get('pageshow')({persisted: false});
    harness.windowListeners.get('pageshow')({persisted: true});
    assert.equal(syncs, 4);
    assert.equal(notifications, 0, 'reconnect and page recovery do not look like remote operations');
});
