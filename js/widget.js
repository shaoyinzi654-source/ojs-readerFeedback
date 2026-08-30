/* ojs-plugin-suite: readerFeedback */
(function () {
    'use strict';
    var cfg = window.OjsReaderFeedback || {};
    function ready(fn) {
        if (document.readyState !== 'loading') { fn(); }
        else { document.addEventListener('DOMContentLoaded', fn); }
    }
    ready(function () {
        var btn = document.getElementById('otkFbBtn');
        var panel = document.getElementById('otkFbPanel');
        if (!btn || !panel) { return; }
        btn.addEventListener('click', function () {
            panel.classList.toggle('otk-fb-open');
        });
        var form = document.getElementById('otkFbForm');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var msg = document.getElementById('otkFbMsg');
            var data = new FormData(form);
            data.append('csrfToken', cfg.csrfToken || '');
            data.append('submissionId', cfg.submissionId || '');
            fetch(cfg.endpoint, { method: 'POST', body: new URLSearchParams(data), credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.ok) {
                        msg.textContent = res.message;
                        form.reset();
                        setTimeout(function () { panel.classList.remove('otk-fb-open'); }, 2200);
                    } else {
                        msg.textContent = (res && res.error) || 'Error';
                    }
                })
                .catch(function () { msg.textContent = 'Network error'; });
        });
    });
})();
