// Perlindungan formulir, jQuery/XHR dan fetch pada halaman lama maupun konten dinamis.
(function () {
    'use strict';
    const {name, cookie} = document.currentScript.dataset;
    function token(method, target) {
        if (String(method).toUpperCase() !== 'POST') return '';
        if (new URL(target, document.baseURI).origin !== location.origin) return '';
        const entry = document.cookie.split(/;\s*/).find(s => s.startsWith(cookie + '='));
        return entry ? entry.slice(cookie.length + 1) : '';
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;
        const button = event.submitter;
        const value = token((button && button.formMethod) || form.method,
            button && button.hasAttribute('formaction') ? button.formAction : form.action);
        if (!value) return;
        let input = form.elements.namedItem(name);
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            form.appendChild(input);
        }
        input.value = value;
    }, true);

    const open = XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open = function (method, url) {
        const result = open.apply(this, arguments);
        const value = token(method, url);
        if (value) this.setRequestHeader('X-CSRF-Token', value);
        return result;
    };

    if (!window.fetch) return;
    const originalFetch = window.fetch;
    window.fetch = function (input, init) {
        const req = input instanceof Request ? input : null;
        const value = token((init && init.method) || (req && req.method), req ? req.url : input);
        if (!value) return originalFetch.apply(this, arguments);
        const headers = new Headers((init && init.headers) || (req && req.headers) || {});
        headers.set('X-CSRF-Token', value);
        return originalFetch.call(this, input, Object.assign({}, init, {headers}));
    };
})();
