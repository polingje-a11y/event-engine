/**
 * Event Engine — Public JS
 * Handles: lightbox modal + scroll-triggered entrance animations
 */
(function () {
    'use strict';

    /* ----------------------------------------------------------
       Lightbox / Modal
    ---------------------------------------------------------- */
    function initModal() {
        var modal    = document.getElementById('ee-modal');
        if (!modal) return;

        // Move modal to document.body so it escapes any ancestor stacking context
        if (modal.parentNode !== document.body) {
            document.body.appendChild(modal);
        }

        var img      = modal.querySelector('.ee-modal__img');
        var caption  = modal.querySelector('.ee-modal__caption');
        var backdrop = modal.querySelector('.ee-modal__backdrop');
        var closeBtn = modal.querySelector('.ee-modal__close');

        function openModal(src, title) {
            img.src             = src;
            img.alt             = title || '';
            caption.textContent = title || '';
            modal.hidden        = false;
            document.body.style.overflow = 'hidden';
            closeBtn.focus();
        }

        function closeModal() {
            modal.hidden = true;
            img.src      = '';
            document.body.style.overflow = '';
        }

        // Delegated click on popup buttons AND clickable images
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.ee-btn--popup');
            if (btn) {
                e.preventDefault();
                openModal(btn.dataset.eeImg, btn.dataset.eeTitle);
                return;
            }
            var imgWrap = e.target.closest('.ee-card__image--clickable');
            if (imgWrap) {
                e.preventDefault();
                openModal(imgWrap.dataset.eeImg, imgWrap.dataset.eeTitle);
            }
        });

        // Keyboard activation for clickable images (Enter / Space)
        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            var imgWrap = e.target.closest('.ee-card__image--clickable');
            if (imgWrap) {
                e.preventDefault();
                openModal(imgWrap.dataset.eeImg, imgWrap.dataset.eeTitle);
            }
        });

        // Close on backdrop click
        backdrop.addEventListener('click', closeModal);

        // Close button
        closeBtn.addEventListener('click', closeModal);

        // Close on Escape
        document.addEventListener('keydown', function (e) {
            if ((e.key === 'Escape' || e.keyCode === 27) && !modal.hidden) {
                closeModal();
            }
        });

        // Trap focus inside modal (Tab key)
        modal.addEventListener('keydown', function (e) {
            if (e.key !== 'Tab') return;
            var focusable = modal.querySelectorAll('button, [href], [tabindex]:not([tabindex="-1"])');
            var first = focusable[0];
            var last  = focusable[focusable.length - 1];
            if (e.shiftKey) {
                if (document.activeElement === first) { e.preventDefault(); last.focus(); }
            } else {
                if (document.activeElement === last)  { e.preventDefault(); first.focus(); }
            }
        });
    }

    /* ----------------------------------------------------------
       Swiper — Slider (1 slide at a time, full-width)
    ---------------------------------------------------------- */
    function initSliders() {
        if (typeof Swiper === 'undefined') return;
        document.querySelectorAll('.ee-slider').forEach(function (el) {
            var delay = parseInt(el.dataset.eeDelay, 10) || 3000;
            new Swiper(el, {
                loop:            true,
                slidesPerView:   1,
                spaceBetween:    0,
                autoplay: {
                    delay:                delay,
                    disableOnInteraction: false,
                    pauseOnMouseEnter:    true,
                },
                effect:     'fade',
                fadeEffect: { crossFade: true },
                speed:      600,
                pagination: {
                    el:        el.querySelector('.ee-slider-pagination'),
                    clickable: true,
                },
                navigation: {
                    prevEl: el.querySelector('.ee-slider-prev'),
                    nextEl: el.querySelector('.ee-slider-next'),
                },
                a11y: {
                    prevSlideMessage: 'Previous event',
                    nextSlideMessage: 'Next event',
                },
            });
        });
    }

    /* ----------------------------------------------------------
       Swiper — Carousel (multi-card row, auto-scroll)
       Uses slidesPerView:'auto' so CSS min-width:300px is honoured
    ---------------------------------------------------------- */
    function initCarousels() {
        if (typeof Swiper === 'undefined') return;
        document.querySelectorAll('.ee-carousel, .ee-carousel--lite').forEach(function (el) {
            var delay = parseInt(el.dataset.eeDelay, 10) || 3000;
            new Swiper(el, {
                loop:          true,
                slidesPerView: 'auto',   // CSS sets slide width; min 300px
                spaceBetween:  24,
                autoplay: {
                    delay:                delay,
                    disableOnInteraction: false,
                    pauseOnMouseEnter:    true,
                },
                speed: 500,
                pagination: {
                    el:        el.querySelector('.ee-carousel-pagination, .ee-carousel-lite-pagination'),
                    clickable: true,
                },
                navigation: {
                    prevEl: el.querySelector('.ee-carousel-prev, .ee-carousel-lite-prev'),
                    nextEl: el.querySelector('.ee-carousel-next, .ee-carousel-lite-next'),
                },
                a11y: {
                    prevSlideMessage: 'Previous event',
                    nextSlideMessage: 'Next event',
                },
            });
        });
    }

    /* ----------------------------------------------------------
       View toggle (grid ↔ list)
    ---------------------------------------------------------- */
    function initViewToggle() {
        // Only restore saved preference on wrappers that actually have a toggle
        document.querySelectorAll('.ee-wrapper[id]').forEach(function (wrapper) {
            if (!wrapper.querySelector('.ee-view-toggle')) return; // no toggle = skip
            var saved;
            try { saved = sessionStorage.getItem('ee-view-' + wrapper.id); } catch(err) {}
            if (!saved) return;
            applyView(wrapper, saved);
        });

        // Click handler
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.ee-toggle-btn[data-ee-toggle]');
            if (!btn) return;
            var wrapper = btn.closest('.ee-wrapper');
            if (!wrapper) return;
            var targetView = btn.dataset.eeToggle;
            applyView(wrapper, targetView);
            try { sessionStorage.setItem('ee-view-' + wrapper.id, targetView); } catch(err) {}
        });
    }

    function applyView(wrapper, view) {
        var grid = wrapper.querySelector('.ee-grid');
        var list = wrapper.querySelector('.ee-list');

        if (view === 'list') {
            grid && grid.classList.add('ee-hidden');
            list && list.classList.remove('ee-hidden');
        } else {
            list && list.classList.add('ee-hidden');
            grid && grid.classList.remove('ee-hidden');
        }

        wrapper.querySelectorAll('.ee-toggle-btn').forEach(function (b) {
            var active = b.dataset.eeToggle === view;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    /* ----------------------------------------------------------
       Scroll-triggered entrance animations
    ---------------------------------------------------------- */
    function initAnimations() {
        if (!('IntersectionObserver' in window)) return;
        var cards = document.querySelectorAll('.ee-card, .ee-list-row');
        if (!cards.length) return;

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });

        cards.forEach(function (card) {
            card.style.animationPlayState = 'paused';
            observer.observe(card);
        });
    }

    /* ----------------------------------------------------------
       Boot
    ---------------------------------------------------------- */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initSliders();
            initCarousels();
            initViewToggle();
            initModal();
            initAnimations();
        });
    } else {
        initSliders();
        initCarousels();
        initViewToggle();
        initModal();
        initAnimations();
    }

})();
