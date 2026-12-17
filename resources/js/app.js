if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/service-worker.js').catch(() => {});
}

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || new URL(form.action, window.location.origin).pathname !== '/logout') {
        return;
    }

    if (!('serviceWorker' in navigator)) {
        return;
    }

    event.preventDefault();

    let submitted = false;
    const submitLogout = () => {
        if (submitted) {
            return;
        }

        submitted = true;
        HTMLFormElement.prototype.submit.call(form);
    };

    const timeout = window.setTimeout(submitLogout, 3000);

    const activeWorker = navigator.serviceWorker.controller
        ? Promise.resolve(navigator.serviceWorker.controller)
        : navigator.serviceWorker.ready.then((registration) => registration.active);

    activeWorker.then((worker) => {
        if (!worker) {
            window.clearTimeout(timeout);
            submitLogout();

            return;
        }

        const channel = new MessageChannel();
        channel.port1.onmessage = () => {
            window.clearTimeout(timeout);
            submitLogout();
            channel.port1.close();
        };

        worker.postMessage({ type: 'CLEAR_APP_CACHE' }, [channel.port2]);
    }).catch(() => {
        window.clearTimeout(timeout);
        submitLogout();
    });
});
