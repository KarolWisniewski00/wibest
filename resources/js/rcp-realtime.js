export function installRcpRealtime({
    echo,
    userId,
    sync,
    onRemoteChange,
    documentObject = document,
    windowObject = window,
}) {
    if (!userId || typeof sync !== 'function') {
        return;
    }

    documentObject.addEventListener('visibilitychange', () => {
        if (documentObject.visibilityState === 'visible') {
            sync();
        }
    });

    windowObject.addEventListener('online', () => sync());
    windowObject.addEventListener('pageshow', event => {
        if (event.persisted) {
            sync();
        }
    });

    if (!echo) {
        return;
    }

    const expectedUserId = String(userId);
    let lastEventKey = null;

    echo.private(`user.${expectedUserId}`)
        .listen('.work-session.updated', event => {
            if (String(event.user_id) !== expectedUserId) {
                return;
            }

            const eventKey = JSON.stringify([
                event.work_session_id,
                event.status,
                event.start_time,
                event.end_time,
            ]);

            if (eventKey === lastEventKey) {
                return;
            }

            lastEventKey = eventKey;
            sync(typeof onRemoteChange === 'function'
                ? () => onRemoteChange(event)
                : undefined);
        });

    const connection = echo.connector?.pusher?.connection;
    let hasConnected = connection?.state === 'connected';

    connection?.bind('connected', () => {
        if (hasConnected) {
            sync();
        }

        hasConnected = true;
    });
}
