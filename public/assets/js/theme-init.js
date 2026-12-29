// Applies the saved theme before the first paint, so a page never flashes the
// wrong colours. It is a separate, blocking script because the
// Content-Security-Policy does not allow inline ones. app.js handles the button.
(function () {
    'use strict';

    function apply() {
        var theme = null;
        try {
            theme = window.localStorage.getItem('theme');
        } catch (error) {
            // Storage blocked: the page keeps its default colours.
        }
        if (theme === 'light' || theme === 'dark') {
            document.documentElement.setAttribute('data-theme', theme);
        }
    }

    apply();
    // A page brought back by the Back button still has its old colours.
    window.addEventListener('pageshow', apply);
})();
