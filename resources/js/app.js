// Reusable lightweight focus-trap & initial-focus helpers for accessible modal dialogs (UX-06)
window.basokuFocusableElements = (container) => {
    if (!container) return [];
    return Array.from(
        container.querySelectorAll(
            'a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )
    ).filter((el) => el.offsetParent !== null);
};

window.basokuFocusFirst = (container) => {
    requestAnimationFrame(() => {
        const focusables = window.basokuFocusableElements(container);
        const preferred = focusables.find((el) => ['INPUT', 'SELECT', 'TEXTAREA'].includes(el.tagName)) || focusables[0];
        if (preferred) {
            preferred.focus({ preventScroll: true });
        }
    });
};

window.basokuTrapFocus = (container, event) => {
    const focusables = window.basokuFocusableElements(container);
    if (!focusables.length) return;
    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
};

document.addEventListener('DOMContentLoaded', () => {
    // Hormati prefers-reduced-motion & mode Hemat Data (saveData), serta lazy-load video auth khusus desktop >= 1024px
    function initMediaPreferences() {
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const saveDataEnabled = Boolean(navigator.connection && navigator.connection.saveData);
        const disableAutoplay = prefersReducedMotion || saveDataEnabled;

        if (disableAutoplay) {
            document.querySelectorAll('video[autoplay]').forEach((video) => {
                video.pause();
                video.removeAttribute('autoplay');
            });
        }

        const isDesktopViewport = window.matchMedia('(min-width: 1024px)').matches;
        document.querySelectorAll('video[data-desktop-src]').forEach((video) => {
            if (!isDesktopViewport || disableAutoplay) {
                return;
            }
            if (!video.querySelector('source')) {
                const source = document.createElement('source');
                source.src = video.dataset.desktopSrc;
                source.type = 'video/mp4';
                video.appendChild(source);
                video.load();
                video.play().catch(() => {});
            }
        });
    }

    // Sembunyikan elemen video jika gagal dimuat agar latar gelap editorial tetap tampil rapi
    const heroVideo = document.getElementById('hero-video');
    if (heroVideo) {
        heroVideo.addEventListener('error', () => {
            heroVideo.style.display = 'none';
        });
    }

    // ═══════════════════════════════════════════════════════════════════
    // REFINED HERO MOTION SYSTEM (Masked Reveal, Scroll-Linked Parallax, Magnetic CTA)
    // ═══════════════════════════════════════════════════════════════════
    function initHeroMotionSystem() {
        // Bersihkan listener sebelumnya agar tidak menumpuk saat navigasi Livewire SPA
        if (window.__basokuHeroMotionController) {
            window.__basokuHeroMotionController.abort();
        }
        const controller = new AbortController();
        window.__basokuHeroMotionController = controller;
        const { signal } = controller;

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const heroSection = document.getElementById('hero');
        const heroCluster = document.getElementById('hero-content-cluster');
        const kicker = document.getElementById('hero-kicker');
        const headlineLines = document.querySelectorAll('.hero-masked-line');
        const desc = document.getElementById('hero-desc');
        const ctaGroup = document.getElementById('hero-cta-group');
        const ctaBtn = document.getElementById('hero-cta-btn');

        // 1. Masked Headline Reveal (Restrained translation & opacity)
        if (prefersReducedMotion) {
            if (kicker) kicker.classList.add('is-revealed');
            headlineLines.forEach((line) => line.classList.add('is-revealed'));
            if (desc) desc.classList.add('is-revealed');
            if (ctaGroup) ctaGroup.classList.add('is-revealed');
        } else {
            setTimeout(() => { if (kicker) kicker.classList.add('is-revealed'); }, 90);

            headlineLines.forEach((line, index) => {
                setTimeout(() => {
                    line.classList.add('is-revealed');
                }, 220 + (index * 140));
            });

            setTimeout(() => { if (desc) desc.classList.add('is-revealed'); }, 540);
            setTimeout(() => { if (ctaGroup) ctaGroup.classList.add('is-revealed'); }, 700);

            // Safety fallback: ensure complete visibility even if delayed
            setTimeout(() => {
                if (kicker) kicker.classList.add('is-revealed');
                headlineLines.forEach((line) => line.classList.add('is-revealed'));
                if (desc) desc.classList.add('is-revealed');
                if (ctaGroup) ctaGroup.classList.add('is-revealed');
            }, 1200);
        }

        // 2. Scroll-Linked Typography (scale 1 -> 0.94, translateY 0 -> 55px, opacity 1 -> 0.35)
        if (heroSection && heroCluster && !prefersReducedMotion) {
            let ticking = false;

            const updateHeroParallax = () => {
                const scrollY = window.scrollY;
                const heroHeight = heroSection.offsetHeight || 600;

                if (scrollY <= heroHeight * 1.05) {
                    const progress = Math.min(1, Math.max(0, scrollY / (heroHeight * 0.85)));
                    const scale = 1 - (progress * 0.06);
                    const translateY = progress * 55;
                    const opacity = 1 - (progress * 0.65);

                    heroCluster.style.transform = `translate3d(0, ${translateY.toFixed(2)}px, 0) scale(${scale.toFixed(3)})`;
                    heroCluster.style.opacity = opacity.toFixed(2);
                }
                ticking = false;
            };

            window.addEventListener('scroll', () => {
                if (!ticking) {
                    window.requestAnimationFrame(updateHeroParallax);
                    ticking = true;
                }
            }, { passive: true, signal });

            updateHeroParallax();
        }

        // 3. CTA Microinteraction (Desktop fine-pointer magnetic motion, strict 4-6px limit)
        const isFinePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
        if (ctaBtn && isFinePointer && !prefersReducedMotion) {
            const maxOffset = 5;

            ctaBtn.addEventListener('mousemove', (e) => {
                const rect = ctaBtn.getBoundingClientRect();
                const centerX = rect.left + rect.width / 2;
                const centerY = rect.top + rect.height / 2;
                const deltaX = (e.clientX - centerX) * 0.16;
                const deltaY = (e.clientY - centerY) * 0.16;
                const moveX = Math.max(-maxOffset, Math.min(maxOffset, deltaX));
                const moveY = Math.max(-maxOffset, Math.min(maxOffset, deltaY));

                ctaBtn.style.transform = `translate3d(${moveX.toFixed(2)}px, ${moveY.toFixed(2)}px, 0)`;
            }, { signal });

            ctaBtn.addEventListener('mouseleave', () => {
                ctaBtn.style.transform = 'translate3d(0, 0, 0)';
            }, { signal });

            ctaBtn.addEventListener('blur', () => {
                ctaBtn.style.transform = 'translate3d(0, 0, 0)';
            }, { signal });
        }
    }

    // ═══════════════════════════════════════════════════════════════════
    // MOTION GRAPHICS SCROLL OBSERVER (Smooth 60fps kinetic reveals)
    // ═══════════════════════════════════════════════════════════════════
    function initMotionGraphics() {
        const motionElements = document.querySelectorAll(
            '.motion-reveal:not(.is-visible), .motion-reveal-text:not(.is-visible), .motion-scale:not(.is-visible), .motion-draw-line:not(.is-visible)'
        );

        if (!motionElements.length) return;

        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -40px 0px'
            });

            motionElements.forEach((el) => observer.observe(el));
        } else {
            motionElements.forEach((el) => el.classList.add('is-visible'));
        }
    }

    initMediaPreferences();
    initHeroMotionSystem();
    initMotionGraphics();

    // Re-check on Livewire DOM morphs
    document.addEventListener('livewire:navigated', () => {
        initMediaPreferences();
        initHeroMotionSystem();
        initMotionGraphics();
    });
    document.addEventListener('livewire:initialized', () => {
        initMediaPreferences();
        initHeroMotionSystem();
        initMotionGraphics();
    });
});
