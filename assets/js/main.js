/**
 * Merchant Brothers – Enterprise Global JavaScript
 * Handles: mobile menu toggle, scroll reveal animations, category accordion,
 *          inquiry category pill selection, and smooth scroll behavior.
 */

document.addEventListener('DOMContentLoaded', function () {

    /* ── Intersection Observer for Scroll Reveal Animations ────── */
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.01, rootMargin: '0px 0px 100px 0px' });

        document.querySelectorAll('.reveal-fade-up').forEach(function (el) {
            revealObserver.observe(el);
        });

        window.observeRevealElements = function (container) {
            const root = container || document;
            root.querySelectorAll('.reveal-fade-up').forEach(function (el) {
                if (!el.classList.contains('visible')) {
                    revealObserver.observe(el);
                }
            });
        };
    } else {
        // Fallback for legacy browsers
        document.querySelectorAll('.reveal-fade-up').forEach(function (el) {
            el.classList.add('visible');
        });
        window.observeRevealElements = function (container) {
            const root = container || document;
            root.querySelectorAll('.reveal-fade-up').forEach(function (el) {
                el.classList.add('visible');
            });
        };
    }

    /* ── Home Page Category Part Accordion ──────────────────────── */
    window.toggleParts = function (categoryId) {
        const partsList = document.getElementById(categoryId + '-parts');
        if (!partsList) return;
        const card = partsList.closest('.category-card') || partsList.parentElement;

        partsList.classList.toggle('show');
        if (card) card.classList.toggle('active');

        const icon = card ? card.querySelector('.fa-chevron-down') : null;
        if (icon) {
            icon.style.transform = partsList.classList.contains('show')
                ? 'rotate(180deg)'
                : 'rotate(0deg)';
        }
    };

    /* ── Inquiry Category Pill Selection ────────────────────────── */
    document.querySelectorAll('.category-pill').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.category-pill').forEach(function (b) {
                b.classList.remove('bg-brand-dark', 'text-white', 'border-brand-dark', 'shadow-sm');
                b.classList.add('bg-gray-50', 'border-gray-200', 'text-gray-700');
            });
            btn.classList.add('bg-brand-dark', 'text-white', 'border-brand-dark', 'shadow-sm');
            btn.classList.remove('bg-gray-50', 'border-gray-200', 'text-gray-700');

            const hiddenInput = document.getElementById('inq-category');
            if (hiddenInput) {
                hiddenInput.value = btn.getAttribute('data-category') || btn.textContent.trim();
            }
        });
    });

    /* ── Header Sticky Scroll Blur Listener ────────────────────── */
    const header = document.getElementById('header');
    if (header) {
        let lastScrolled = false;
        window.addEventListener('scroll', function () {
            const isScrolled = window.scrollY > 30;
            if (isScrolled !== lastScrolled) {
                lastScrolled = isScrolled;
                header.classList.toggle('scrolled', isScrolled);
            }
        }, { passive: true });
    }

});
