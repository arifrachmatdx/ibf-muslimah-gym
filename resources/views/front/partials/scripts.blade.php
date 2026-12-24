<!-- javascript libraries -->
<script type="text/javascript" src="{{ asset('js/jquery.js') }}"></script>
<script type="text/javascript" src="{{ asset('js/vendors.min.js') }}"></script>
@if ($hasRevolutionSlider ?? false)
    <script type="text/javascript" src="{{ asset('revolution/js/jquery.themepunch.tools.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('revolution/js/jquery.themepunch.revolution.min.js') }}"></script>
@endif
<script type="text/javascript" src="{{ asset('js/main.js') }}"></script>
<script>
    window.LbfLoader = (function () {
        var loader = document.getElementById('lbf-page-loader');
        var hidden = false;

        function hide() {
            if (!loader || hidden) {
                return;
            }
            hidden = true;
            loader.classList.add('is-hidden');
            document.body.classList.remove('lbf-is-loading');
            setTimeout(function () {
                if (loader.parentNode) {
                    loader.parentNode.removeChild(loader);
                }
            }, 480);
        }

        if (!document.getElementById('gym-and-fitness-slider')) {
            if (document.readyState === 'complete') {
                setTimeout(hide, 120);
            } else {
                window.addEventListener('load', function () {
                    setTimeout(hide, 120);
                });
            }
        }

        return { hide: hide };
    })();

    document.addEventListener('shown.bs.tab', function (event) {
        var trigger = event.target;
        var group = trigger.closest('.lbf-program-switch, .lbf-day-switch, .lbf-package-filter, .lbf-package-subfilter');
        if (!group) return;
        group.querySelectorAll('.lbf-program-switch__btn, .lbf-day-switch__btn, .lbf-package-filter__btn, .lbf-package-subfilter__btn').forEach(function (btn) {
            btn.classList.remove('is-active');
        });
        trigger.classList.add('is-active');
    });

    // Smooth scroll untuk anchor di halaman yang sama (hero, navbar, footer, dll).
    (function () {
        function prefersReducedMotion() {
            return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        }

        function navOffset() {
            var header = document.querySelector('header');
            if (!header) return 88;
            return Math.round(header.getBoundingClientRect().height) + 16;
        }

        function resolveTarget(hash) {
            if (!hash || hash === '#') return null;
            var id = decodeURIComponent(hash.replace(/^#/, ''));
            if (!id) return null;
            return document.getElementById(id);
        }

        function closePushMenu() {
            var closeBtn = document.querySelector('.push-menu .close-menu, .hamburger-nav .close-menu');
            if (closeBtn && (document.body.classList.contains('show-menu') || document.querySelector('.push-menu.show, .hamburger-nav.menu-open'))) {
                closeBtn.click();
                return;
            }

            var pushButton = document.querySelector('.header-push-button .push-button');
            if (pushButton && (document.body.classList.contains('show-menu') || document.documentElement.classList.contains('show-menu'))) {
                pushButton.click();
            }
        }

        function smoothScrollTo(target, updateHash) {
            if (!target) return false;

            var top = 0;
            if (target.id !== 'top') {
                top = target.getBoundingClientRect().top + window.pageYOffset - navOffset();
                if (top < 0) top = 0;
            }

            window.scrollTo({
                top: top,
                behavior: prefersReducedMotion() ? 'auto' : 'smooth',
            });

            if (updateHash) {
                if (history.pushState) {
                    history.pushState(null, '', '#' + target.id);
                } else {
                    window.location.hash = target.id;
                }
            }

            return true;
        }

        function isSamePageLink(anchor) {
            var href = anchor.getAttribute('href');
            if (!href || href.charAt(0) === '?' ) return null;

            try {
                var url = new URL(href, window.location.href);
            } catch (e) {
                return null;
            }

            if (url.origin !== window.location.origin) return null;
            if (!url.hash || url.hash === '#') return null;

            var currentPath = window.location.pathname.replace(/\/$/, '') || '/';
            var linkPath = url.pathname.replace(/\/$/, '') || '/';
            if (currentPath !== linkPath) return null;

            return url.hash;
        }

        document.addEventListener('click', function (event) {
            var anchor = event.target.closest('a[href]');
            if (!anchor) return;

            if (anchor.hasAttribute('data-bs-toggle') || anchor.hasAttribute('data-toggle')) return;
            if (anchor.hasAttribute('data-lbf-no-smooth')) return;
            if (anchor.classList.contains('popup-youtube')) return;

            var hash = isSamePageLink(anchor);
            if (!hash) return;

            var target = resolveTarget(hash);
            if (!target) return;

            event.preventDefault();
            closePushMenu();
            smoothScrollTo(target, true);
        }, true);

        function scrollFromLocationHash() {
            if (!window.location.hash) return;
            var target = resolveTarget(window.location.hash);
            if (!target) return;
            setTimeout(function () {
                smoothScrollTo(target, false);
            }, 120);
        }

        if (document.readyState === 'complete') {
            scrollFromLocationHash();
        } else {
            window.addEventListener('load', scrollFromLocationHash);
        }
    })();

    (function () {
        var pendingForm = null;
        var modal = document.getElementById('lbf-logout-modal');
        if (!modal) return;

        var confirmBtn = modal.querySelector('[data-lbf-logout-confirm]');
        var cancelBtns = modal.querySelectorAll('[data-lbf-logout-cancel]');

        function openModal(form) {
            pendingForm = form;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('lbf-modal-open');
        }

        function closeModal() {
            pendingForm = null;
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('lbf-modal-open');
        }

        document.querySelectorAll('form.lbf-logout-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                openModal(form);
            });
        });

        cancelBtns.forEach(function (btn) {
            btn.addEventListener('click', function (event) {
                event.preventDefault();
                closeModal();
            });
        });

        if (confirmBtn) {
            confirmBtn.addEventListener('click', function (event) {
                event.preventDefault();
                if (pendingForm) {
                    pendingForm.submit();
                }
            });
        }

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });
    })();
</script>
