/** Scroll and pointer motion for the third landing-page concept. */
const page = document.querySelector('.look3');

if (page) {
    const menu = document.querySelector('#l3-menu');
    const toggle = document.querySelector('[data-l3-menu-toggle]');
    const closeButton = menu?.querySelector('[data-l3-menu-close]');
    const main = document.querySelector('#main');
    const footer = document.querySelector('footer');
    const headerAction = document.querySelector('.l3-header-action');
    let open = false;
    let closeTimer = 0;
    let menuPointerFrame = 0;
    let menuPointer = null;

    function setMenuLabel(value) {
        toggle.setAttribute('aria-expanded', String(value));
        const words = value ? toggle.dataset.closeLabel : toggle.dataset.openLabel;
        toggle.setAttribute('aria-label', words);
        toggle.querySelector('[data-l3-menu-label]').textContent = words;
        const visibleWord = toggle.querySelector('[data-l3-menu-word]');
        visibleWord.textContent = value ? visibleWord.dataset.closeWord : visibleWord.dataset.menuWord;
    }

    function showMenu() {
        clearTimeout(closeTimer);
        open = true;
        menu.hidden = false;
        menu.inert = false;
        menu.setAttribute('aria-hidden', 'false');
        main.inert = true;
        if (footer) footer.inert = true;
        if (headerAction) headerAction.inert = true;
        document.body.classList.add('l3-menu-lock');
        setMenuLabel(true);
        requestAnimationFrame(() => {
            document.body.classList.add('l3-menu-open');
            menu.querySelector('.l3-menu-links a')?.focus();
        });
    }

    function hideMenu() {
        if (!open) return;
        open = false;
        document.body.classList.remove('l3-menu-open', 'l3-menu-lock');
        main.inert = false;
        if (footer) footer.inert = false;
        if (headerAction) headerAction.inert = false;
        toggle.focus();
        menu.inert = true;
        menu.setAttribute('aria-hidden', 'true');
        setMenuLabel(false);
        menuPointer = null;
        menu.style.removeProperty('--l3-menu-x');
        menu.style.removeProperty('--l3-menu-y');
        const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('still');
        closeTimer = window.setTimeout(() => { if (!open) menu.hidden = true; }, reduced ? 0 : 300);
    }

    toggle?.addEventListener('click', () => open ? hideMenu() : showMenu());
    closeButton?.addEventListener('click', hideMenu);
    document.querySelector('.l3-brand')?.addEventListener('click', hideMenu);
    menu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', hideMenu));
    document.addEventListener('keydown', (event) => {
        if (!open) return;
        if (event.key === 'Escape') { hideMenu(); return; }
        if (event.key !== 'Tab') return;
        const links = [...menu.querySelectorAll('a, button')].filter((item) => !item.hidden);
        const first = links[0];
        const last = links.at(-1);
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });

    menu?.addEventListener('pointermove', (event) => {
        if (!open || event.pointerType !== 'mouse' || document.hidden || document.documentElement.classList.contains('still') || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        menuPointer = [event.clientX, event.clientY];
        if (menuPointerFrame) return;
        menuPointerFrame = requestAnimationFrame(() => {
            menuPointerFrame = 0;
            if (!menuPointer || !open) return;
            const box = menu.getBoundingClientRect();
            menu.style.setProperty('--l3-menu-x', `${(menuPointer[0] / box.width - 0.5) * 40}px`);
            menu.style.setProperty('--l3-menu-y', `${(menuPointer[1] / box.height - 0.5) * 40}px`);
        });
    });
    menu?.addEventListener('pointerleave', () => {
        menuPointer = null;
        menu.style.removeProperty('--l3-menu-x');
        menu.style.removeProperty('--l3-menu-y');
    });
}

if (page && 'IntersectionObserver' in window) {
    const targets = page.querySelectorAll([
        '.l3-feature-inner > div', '.l3-feature-actions',
        '.l3-event-grid > div', '.l3-join .l3-steps li', '.l3-story-image',
        '.l3-story-copy', '.l3-schedule-grid > div', '.l3-dancers-heading',
        '.l3-dancer-grid li', '.l3-why-grid > div', '.l3-why dl > div',
        '.l3-faq-grid > div', '.l3-last .l3-wrap',
    ].join(', '));

    targets.forEach((target) => target.classList.add('l3-reveal'));

    const reveal = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('l3-in');
            reveal.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

    targets.forEach((target) => reveal.observe(target));
    page.classList.add('l3-motion-ready');

    const hero = page.querySelector('.l3-hero');
    if (hero) {
        const pause = new IntersectionObserver(([entry]) => {
            page.classList.toggle('l3-hero-resting', !entry.isIntersecting);
        });
        pause.observe(hero);
    }

    document.addEventListener('visibilitychange', () => {
        page.classList.toggle('l3-hidden-tab', document.hidden);
    });
    page.classList.toggle('l3-hidden-tab', document.hidden);

    const stage = page.querySelector('.l3-intro-stage');
    const pin = page.querySelector('.l3-intro-pin');
    const glow = page.querySelector('.l3-pointer-glow');
    const pattern = page.querySelector('.l3-hero-pattern');
    const photoOrigin = page.querySelector('[data-l3-photo-origin]');
    const wordFrame = page.querySelector('.l3-word-frame');
    const photoBanner = page.querySelector('.l3-photo-banner');
    const story = page.querySelector('.l3-story');
    const steps = page.querySelector('.l3-steps');
    const header = document.querySelector('.l3-header');
    const scrollMotion = window.matchMedia('(min-width: 768px) and (min-height: 22rem) and (prefers-reduced-motion: no-preference)');
    let scrollFrame = 0;
    let pointerFrame = 0;
    let pointerPosition = null;
    let wordFocus = null;
    const visible = new Set();

    const sceneWatcher = new IntersectionObserver((entries) => {
        entries.forEach(({ target, isIntersecting }) => {
            if (isIntersecting) visible.add(target);
            else visible.delete(target);
        });
        queueScroll();
    });
    [stage, story, steps].filter(Boolean).forEach((scene) => sceneWatcher.observe(scene));

    const clamp = (value) => Math.max(0, Math.min(1, value));
    const active = () => scrollMotion.matches && !document.documentElement.classList.contains('still');

    function drawScroll() {
        scrollFrame = 0;
        if (!active() || document.hidden) return;

        const pageTravel = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        header.style.setProperty('--l3-page-progress', clamp(window.scrollY / pageTravel));

        if (visible.has(stage)) {
            const travel = Math.max(1, stage.offsetHeight - pin.offsetHeight);
            const progress = clamp((header.offsetHeight - stage.getBoundingClientRect().top) / travel);
            const reveal = clamp((progress - 0.08) / 0.72);
            const zoomProgress = clamp(progress / 0.8);
            const zoomEase = zoomProgress * zoomProgress * (3 - 2 * zoomProgress);
            const photoProgress = clamp((progress - 0.68) / 0.32);

            if (!wordFocus && photoOrigin && wordFrame) {
                const dBox = photoOrigin.getBoundingClientRect();
                const pinBox = pin.getBoundingClientRect();
                wordFocus = {
                    x: pinBox.left + pinBox.width / 2 - (dBox.left + dBox.width / 2),
                    y: pinBox.top + pinBox.height / 2 - (dBox.top + dBox.height / 2) + 35,
                };
                page.style.setProperty('--l3-word-origin-x', `${photoOrigin.offsetLeft + photoOrigin.offsetWidth / 2}px`);
                page.style.setProperty('--l3-word-origin-y', `${photoOrigin.offsetTop + photoOrigin.offsetHeight / 2}px`);
            }

            hero.inert = reveal > 0.95;
            // Start the expanding photo on the visible circular image, not on
            // the font's taller line box around the letter. Clip coordinates
            // belong to the banner, which can differ from the sticky pin.
            const originBox = photoOrigin?.querySelector('image')?.getBoundingClientRect();
            const bannerBox = photoBanner?.getBoundingClientRect();
            const originX = originBox && bannerBox ? originBox.left + originBox.width / 2 - (bannerBox.left + bannerBox.width / 2) : 0;
            const originY = originBox && bannerBox ? originBox.top + originBox.height / 2 - (bannerBox.top + bannerBox.height / 2) : 0;
            const spread = photoProgress * photoProgress * (3 - 2 * photoProgress);
            const initialRadius = (originBox?.width ?? 36) * 0.5;
            const finalRadius = bannerBox ? Math.hypot(bannerBox.width, bannerBox.height) : 0;

            page.style.setProperty('--l3-photo-x', `${originX * (1 - spread)}px`);
            page.style.setProperty('--l3-photo-y', `${originY * (1 - spread)}px`);
            page.style.setProperty('--l3-photo-radius', `${initialRadius + (finalRadius - initialRadius) * spread}px`);
            page.style.setProperty('--l3-origin-opacity', `${1 - clamp(photoProgress / 0.18)}`);
            page.style.setProperty('--l3-photo-overlay-opacity', `${clamp(photoProgress / 0.18)}`);
            page.style.setProperty('--l3-word-scale', `${1 + zoomEase * 6.5}`);
            page.style.setProperty('--l3-word-x', `${(wordFocus?.x ?? 0) * zoomEase}px`);
            page.style.setProperty('--l3-word-y', `${(wordFocus?.y ?? 0) * zoomEase}px`);
            page.style.setProperty('--l3-caption-opacity', `${clamp((progress - 0.92) / 0.08)}`);
            page.style.setProperty('--l3-support-opacity', `${1 - clamp((progress - 0.12) / 0.25)}`);
            page.style.setProperty('--l3-word-opacity', `${1 - clamp((progress - 0.84) / 0.12)}`);
            page.style.setProperty('--l3-hero-y', `${-progress * 35}px`);
            page.style.setProperty('--l3-pattern-y', `${-progress * 45}px`);
        }

        if (story && visible.has(story)) {
            const box = story.getBoundingClientRect();
            const progress = clamp((window.innerHeight - box.top) / (window.innerHeight + box.height));
            story.style.setProperty('--l3-story-y', `${(0.5 - progress) * 50}px`);
        }

        if (steps && visible.has(steps)) {
            const box = steps.getBoundingClientRect();
            steps.style.setProperty('--l3-steps-progress', clamp((window.innerHeight * 0.75 - box.top) / (box.height + window.innerHeight * 0.3)));
        }
    }

    function queueScroll() {
        if (!scrollFrame && active()) scrollFrame = requestAnimationFrame(drawScroll);
    }

    function syncMotion() {
        const enabled = active();
        wordFocus = null;
        page.style.removeProperty('--l3-word-scale');
        page.style.removeProperty('--l3-word-x');
        page.style.removeProperty('--l3-word-y');
        page.style.removeProperty('--l3-word-origin-x');
        page.style.removeProperty('--l3-word-origin-y');
        page.classList.toggle('l3-scroll-active', enabled);
        glow?.classList.remove('l3-glow-on');
        if (enabled) queueScroll();
        else {
            hero.inert = false;
            pointerPosition = null;
            cancelAnimationFrame(pointerFrame);
            pointerFrame = 0;
            pattern?.style.removeProperty('--l3-pointer-x');
            pattern?.style.removeProperty('--l3-pointer-y');
            document.querySelectorAll('.l3-header-action span[aria-hidden], .look3 .l3-button span[aria-hidden]').forEach((arrow) => {
                arrow.style.removeProperty('--l3-arrow-x');
                arrow.style.removeProperty('--l3-arrow-y');
            });
            cancelAnimationFrame(scrollFrame);
            scrollFrame = 0;
            page.style.removeProperty('--l3-photo-y');
            page.style.removeProperty('--l3-photo-x');
            page.style.removeProperty('--l3-photo-radius');
            page.style.removeProperty('--l3-origin-opacity');
            page.style.removeProperty('--l3-photo-overlay-opacity');
            page.style.removeProperty('--l3-word-scale');
            page.style.removeProperty('--l3-caption-opacity');
            page.style.removeProperty('--l3-support-opacity');
            page.style.removeProperty('--l3-word-opacity');
            page.style.removeProperty('--l3-hero-y');
            page.style.removeProperty('--l3-pattern-y');
            story?.style.removeProperty('--l3-story-y');
            steps?.style.removeProperty('--l3-steps-progress');
            header?.style.removeProperty('--l3-page-progress');
        }
    }

    window.addEventListener('scroll', queueScroll, { passive: true });
    window.addEventListener('resize', syncMotion, { passive: true });
    scrollMotion.addEventListener('change', syncMotion);
    new MutationObserver(syncMotion).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    document.addEventListener('visibilitychange', queueScroll);

    hero?.addEventListener('pointermove', (event) => {
        if (!active() || event.pointerType !== 'mouse' || document.hidden) return;
        pointerPosition = [event.clientX, event.clientY];
        if (pointerFrame) return;
        pointerFrame = requestAnimationFrame(() => {
            pointerFrame = 0;
            if (!pointerPosition || !active()) return;
            const box = hero.getBoundingClientRect();
            const x = pointerPosition[0] - box.left;
            const y = pointerPosition[1] - box.top;
            glow.style.transform = `translate3d(${x}px, ${y}px, 0) translate(-50%, -50%)`;
            glow.classList.add('l3-glow-on');
            pattern.style.setProperty('--l3-pointer-x', `${(x / box.width - 0.5) * 44}px`);
            pattern.style.setProperty('--l3-pointer-y', `${(y / box.height - 0.5) * 44}px`);
        });
    });
    hero?.addEventListener('pointerleave', () => {
        pointerPosition = null;
        glow?.classList.remove('l3-glow-on');
        pattern?.style.removeProperty('--l3-pointer-x');
        pattern?.style.removeProperty('--l3-pointer-y');
    });

    document.querySelectorAll('.l3-header-action, .look3 .l3-button').forEach((button) => {
        const arrow = button.querySelector('span[aria-hidden]');
        if (!arrow) return;
        button.addEventListener('pointermove', (event) => {
            if (!active() || event.pointerType !== 'mouse') return;
            const box = button.getBoundingClientRect();
            arrow.style.setProperty('--l3-arrow-x', `${(event.clientX - box.left) / box.width * 8 - 4}px`);
            arrow.style.setProperty('--l3-arrow-y', `${(event.clientY - box.top) / box.height * 8 - 4}px`);
        });
        button.addEventListener('pointerleave', () => {
            arrow.style.removeProperty('--l3-arrow-x');
            arrow.style.removeProperty('--l3-arrow-y');
        });
    });
    page.querySelector('[data-l3-scroll-cue]')?.addEventListener('click', (event) => {
        if (!active()) return;
        event.preventDefault();
        const travel = Math.max(1, stage.offsetHeight - pin.offsetHeight);
        const top = window.scrollY + stage.getBoundingClientRect().top + travel * 0.72;
        window.scrollTo({ top, behavior: 'smooth' });
    });

    syncMotion();
}
