/**
 * Interaksi halaman landing UNCP Room.
 *
 * Semua fitur bersifat progressive enhancement: navigasi, anchor, dan konten
 * tetap berfungsi tanpa JavaScript. File ini hanya menambahkan glass navbar,
 * menu mobile, penanda section aktif, dan animasi reveal.
 */
(() => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const nav = document.querySelector('[data-landing-nav]');
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const mobileMenu = document.querySelector('[data-mobile-menu]');
    const navLinks = Array.from(document.querySelectorAll('[data-nav-target]'));
    const sections = ['beranda', 'fasilitas', 'panduan', 'tentang']
        .map((id) => document.getElementById(id))
        .filter(Boolean);

    const setMenuState = (isOpen) => {
        if (!menuToggle || !mobileMenu) {
            return;
        }

        menuToggle.classList.toggle('is-open', isOpen);
        menuToggle.setAttribute('aria-expanded', String(isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
        mobileMenu.classList.toggle('is-open', isOpen);
        document.body.classList.toggle('landing-menu-open', isOpen);
    };

    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', () => {
            setMenuState(menuToggle.getAttribute('aria-expanded') !== 'true');
        });

        mobileMenu.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => setMenuState(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
                setMenuState(false);
                menuToggle.focus();
            }
        });

        const desktopQuery = window.matchMedia('(min-width: 1024px)');
        const closeMenuOnDesktop = (event) => {
            if (event.matches) {
                setMenuState(false);
            }
        };

        if (typeof desktopQuery.addEventListener === 'function') {
            desktopQuery.addEventListener('change', closeMenuOnDesktop);
        } else {
            desktopQuery.addListener(closeMenuOnDesktop);
        }
    }

    const setActiveSection = (activeId) => {
        navLinks.forEach((link) => {
            const isActive = link.dataset.navTarget === activeId;

            link.classList.toggle('is-active', isActive);

            if (isActive) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };

    const updateActiveSection = () => {
        if (sections.length === 0) {
            return;
        }

        const probePosition = window.scrollY + window.innerHeight * 0.34;
        let activeSection = sections[0];

        sections.forEach((section) => {
            const sectionTop = section.getBoundingClientRect().top + window.scrollY;

            if (sectionTop <= probePosition) {
                activeSection = section;
            }
        });

        const atPageBottom = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;

        setActiveSection(atPageBottom ? sections[sections.length - 1].id : activeSection.id);
    };

    const updateNavAppearance = () => {
        if (nav) {
            nav.classList.toggle('is-scrolled', window.scrollY > 18);
        }
    };

    let scrollTicking = false;

    const updateOnScroll = () => {
        if (scrollTicking) {
            return;
        }

        scrollTicking = true;

        window.requestAnimationFrame(() => {
            updateNavAppearance();
            updateActiveSection();
            scrollTicking = false;
        });
    };

    window.addEventListener('scroll', updateOnScroll, { passive: true });
    window.addEventListener('resize', updateOnScroll, { passive: true });

    updateNavAppearance();
    updateActiveSection();

    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        return;
    }

    const revealElements = Array.from(document.querySelectorAll('[data-reveal]'));
    const initiallyHiddenElements = revealElements.filter(
        (element) => element.getBoundingClientRect().top > window.innerHeight * 0.9,
    );

    if (initiallyHiddenElements.length === 0) {
        return;
    }

    initiallyHiddenElements.forEach((element) => {
        element.classList.add('landing-reveal-hidden');
    });

    const revealObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.12,
            rootMargin: '0px 0px -8% 0px',
        },
    );

    initiallyHiddenElements.forEach((element) => revealObserver.observe(element));
})();
