/**
 * Adds the environment notice to statically published pages.
 * Asks the notice endpoint, which returns the notice for CMS users and 204 for everyone else.
 */
(function () {
    var loader = document.currentScript || document.querySelector('script[data-environment-notice-url]');
    if (!loader || !window.fetch || document.querySelector('.environment-notice')) {
        return;
    }
    var url = loader.getAttribute('data-environment-notice-url');

    function load() {
        fetch(url, { credentials: 'same-origin' })
            .then(function (response) {
                return response.status === 200 ? response.text() : null;
            })
            .then(function (html) {
                if (html && !document.querySelector('.environment-notice')) {
                    var template = document.createElement('template');
                    template.innerHTML = html;
                    document.body.appendChild(template.content);
                }
            })
            .catch(function () { /* the notice is optional, fail silently */ });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', load);
    } else {
        load();
    }
})();
