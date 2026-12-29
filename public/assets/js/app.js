// Small behaviours shared by all pages. Loaded as a file because the
// Content-Security-Policy does not allow inline scripts.
(function () {
    'use strict';

    // Show / hide password.
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        var input = document.getElementById(button.dataset.togglePassword);
        if (!input) {
            return;
        }
        button.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Hide' : 'Show';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    // Theme switch: swaps yellow and black. theme-init.js applies the saved choice.
    var themeButton = document.querySelector('[data-theme-toggle]');
    if (themeButton) {
        var root = document.documentElement;
        var describe = function () {
            var name = root.getAttribute('data-theme') === 'dark' ? 'Dark' : 'Light';
            themeButton.setAttribute('aria-label', 'Theme: ' + name + '. Click to change.');
        };

        themeButton.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            var apply = function () {
                root.setAttribute('data-theme', next);
                describe();
            };
            try {
                window.localStorage.setItem('theme', next);
            } catch (error) {
                // Storage blocked: the choice lasts for this page only.
            }
            // Wipes the new colours in where the browser can, unless motion is reduced.
            if (document.startViewTransition && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.startViewTransition(apply);
            } else {
                apply();
            }
        });

        window.addEventListener('pageshow', describe);
        describe();
        themeButton.hidden = false;
    }

    // A field with a mistake inside a closed section cannot show its message, so open it.
    document.addEventListener('invalid', function (event) {
        var section = event.target.closest('details');
        if (section) {
            section.open = true;
        }
    }, true);

    // Ask before destructive form submissions.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
})();
