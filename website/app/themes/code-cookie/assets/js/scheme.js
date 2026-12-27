(function () {
    'use strict';

    var COOKIE = 'cc_scheme';
    var YEAR = 60 * 60 * 24 * 365;

    function current() {
        return document.documentElement.getAttribute('data-scheme') === 'light' ? 'light' : 'dark';
    }

    function apply(scheme) {
        document.documentElement.setAttribute('data-scheme', scheme);
        document.cookie = COOKIE + '=' + scheme + ';path=/;max-age=' + YEAR + ';samesite=lax';
    }

    document.addEventListener('click', function (event) {
        var toggle = event.target.closest('[data-cc-scheme-toggle]');
        if (!toggle) {
            return;
        }
        apply(current() === 'dark' ? 'light' : 'dark');
    });

    var menuToggle = document.querySelector('.cc-menu-toggle');
    var menu = document.getElementById('cc-nav');

    function setMenu(isOpen) {
        menu.classList.toggle('is-open', isOpen);
        menuToggle.setAttribute('aria-expanded', String(isOpen));
    }

    if (menuToggle && menu) {
        menuToggle.addEventListener('click', function () {
            setMenu(menuToggle.getAttribute('aria-expanded') !== 'true');
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.classList.contains('is-open')) {
                setMenu(false);
                menuToggle.focus();
            }
        });
    }

    document.querySelectorAll('.cc-header__nav .menu-item-has-children').forEach(function (item) {
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && (item.matches(':hover') || item.contains(document.activeElement))) {
                item.classList.add('is-dismissed');
            }
        });
        ['mouseleave', 'focusout'].forEach(function (name) {
            item.addEventListener(name, function () {
                item.classList.remove('is-dismissed');
            });
        });
    });
})();
