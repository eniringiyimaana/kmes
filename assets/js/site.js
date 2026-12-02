document.addEventListener('DOMContentLoaded', () => {
    const header = document.querySelector('[data-site-header]');
    const toggle = document.querySelector('[data-menu-toggle]');
    const navigation = document.querySelector('[data-site-nav]');

    const closeMenu = () => {
        if (!toggle || !navigation) return;
        toggle.setAttribute('aria-expanded', 'false');
        navigation.classList.remove('is-open');
        document.body.classList.remove('menu-open');
    };

    if (toggle && navigation) {
        toggle.addEventListener('click', () => {
            const isOpen = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!isOpen));
            if (!isOpen) navigation.scrollTop = 0;
            navigation.classList.toggle('is-open', !isOpen);
            document.body.classList.toggle('menu-open', !isOpen);
        });
        navigation.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeMenu();
        });
    }

    const updateHeader = () => header?.classList.toggle('is-scrolled', window.scrollY > 12);
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });

    const revealItems = document.querySelectorAll('[data-reveal]');
    if (revealItems.length && 'IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        revealItems.forEach((item) => observer.observe(item));
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    const counter = document.querySelector('[data-character-count]');
    const message = document.querySelector('#message');
    if (counter && message) {
        const updateCount = () => { counter.textContent = `${message.value.length} / 3,000`; };
        message.addEventListener('input', updateCount);
        updateCount();
    }

    const backgroundVideo = document.querySelector('[data-background-video]');
    const videoToggle = document.querySelector('[data-video-toggle]');
    if (backgroundVideo && videoToggle) {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const syncVideoToggle = () => {
            const isPlaying = !backgroundVideo.paused && !backgroundVideo.ended;
            videoToggle.textContent = isPlaying ? 'Pause video' : 'Play video';
            videoToggle.setAttribute('aria-label', isPlaying ? 'Pause background video' : 'Play background video');
            videoToggle.setAttribute('aria-pressed', String(isPlaying));
        };

        if (reducedMotion.matches) backgroundVideo.pause();
        backgroundVideo.addEventListener('play', syncVideoToggle);
        backgroundVideo.addEventListener('pause', syncVideoToggle);
        backgroundVideo.addEventListener('ended', syncVideoToggle);
        backgroundVideo.addEventListener('error', () => { videoToggle.hidden = true; });
        videoToggle.addEventListener('click', () => {
            if (backgroundVideo.paused) {
                backgroundVideo.play().catch(() => {});
            } else {
                backgroundVideo.pause();
            }
        });
        syncVideoToggle();
    }

    const programFilters = document.querySelectorAll('[data-programs-filter]');
    const setupTabs = (buttons, cards, emptyMessage, matchAttribute) => {
        if (!buttons.length || !cards.length) return;
        const apply = (category) => {
            let visible = 0;
            cards.forEach((card) => {
                const matches = category === 'all' || card.getAttribute(matchAttribute) === category;
                card.classList.toggle('is-hidden', !matches);
                if (matches) visible += 1;
            });
            if (emptyMessage) emptyMessage.hidden = visible !== 0;
            buttons.forEach((button) => {
                const active = (button.getAttribute(buttons === programFilters ? 'data-programs-filter' : 'data-openings-filter') || 'all') === category;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-selected', String(active));
            });
        };
        buttons.forEach((button) => {
            button.addEventListener('click', () => apply(button.getAttribute(matchAttribute === 'data-category' ? 'data-programs-filter' : 'data-openings-filter') || 'all'));
        });
    };
    setupTabs(programFilters, document.querySelectorAll('[data-programs-grid] .program-card'), document.querySelector('[data-programs-empty]'), 'data-category');
    setupTabs(document.querySelectorAll('[data-openings-filter]'), document.querySelectorAll('[data-openings-grid] .opening-card'), document.querySelector('[data-openings-empty]'), 'data-engagement');

    document.querySelectorAll('[data-apply-role]').forEach((link) => {
        link.addEventListener('click', () => {
            const role = link.getAttribute('data-apply-role') || '';
            const target = document.querySelector('[data-target-role]');
            if (target) target.value = role;
        });
    });

    const galCards = Array.from(document.querySelectorAll('[data-gal-card]'));
    if (galCards.length) {
        const pills = Array.from(document.querySelectorAll('[data-gal-filter]'));
        const search = document.querySelector('[data-gal-search]');
        const count = document.querySelector('[data-gal-count]');
        const empty = document.querySelector('[data-gal-empty]');
        const grid = document.querySelector('[data-gal-grid]');
        const viewBtns = Array.from(document.querySelectorAll('[data-gal-view]'));
        const light = document.querySelector('[data-gal-light]');
        const data = Array.isArray(window.KYEDI_GALLERY) ? window.KYEDI_GALLERY : [];
        let activeCat = 'all';
        let query = '';
        let order = galCards.map((c) => Number(c.getAttribute('data-idx') || 0));
        const applyGal = () => {
            let visible = 0;
            order = [];
            galCards.forEach((card) => {
                const cat = card.getAttribute('data-cat') || '';
                const hay = card.getAttribute('data-hay') || '';
                const ok = (activeCat === 'all' || cat === activeCat) && (query === '' || hay.includes(query));
                card.classList.toggle('is-hidden', !ok);
                if (ok) { visible += 1; order.push(Number(card.getAttribute('data-idx') || 0)); }
            });
            if (empty) empty.hidden = visible !== 0;
            if (count) count.textContent = 'Showing ' + visible + ' of ' + galCards.length + ' media records';
        };
        pills.forEach((p) => p.addEventListener('click', () => {
            activeCat = p.getAttribute('data-gal-filter') || 'all';
            pills.forEach((x) => { const on = x === p; x.classList.toggle('is-active', on); x.setAttribute('aria-selected', String(on)); });
            applyGal();
        }));
        if (search) search.addEventListener('input', () => { query = search.value.trim().toLowerCase(); applyGal(); });
        viewBtns.forEach((b) => b.addEventListener('click', () => {
            viewBtns.forEach((x) => { const on = x === b; x.classList.toggle('is-active', on); x.setAttribute('aria-pressed', String(on)); });
            if (grid) grid.classList.toggle('is-list', b.getAttribute('data-gal-view') === 'list');
        }));
        let cur = 0;
        const show = (idx) => {
            const rec = data[idx];
            if (!rec || !light) return;
            cur = idx;
            const set = (sel, val) => { const el = light.querySelector(sel); if (el) el.textContent = val; };
            set('[data-gal-lcat]', (rec.label || '').toUpperCase());
            set('[data-gal-lpos]', (order.indexOf(idx) + 1 || 1) + ' of ' + order.length);
            set('[data-gal-ltitle]', rec.title || '');
            set('[data-gal-ldate]', rec.date || '');
            set('[data-gal-lloc]', rec.loc || '');
            set('[data-gal-ldesc]', rec.desc || '');
            set('[data-gal-ldetail]', rec.detail || '');
            set('[data-gal-limpact]', rec.impact || '');
            set('[data-gal-lmembers]', rec.members || '');
            const im = light.querySelector('[data-gal-limg]');
            if (im) { im.onerror = () => { im.onerror = null; im.src = rec.fallback || ''; }; im.src = rec.image || ''; im.alt = rec.title || 'Field photo'; }
            light.hidden = false;
            document.body.style.overflow = 'hidden';
        };
        const hide = () => { if (light) light.hidden = true; document.body.style.overflow = ''; };
        const step = (dir) => {
            if (!order.length) return;
            let pos = order.indexOf(cur);
            pos = (pos + dir + order.length) % order.length;
            show(order[pos]);
        };
        document.querySelectorAll('[data-gal-open]').forEach((b) => b.addEventListener('click', () => show(Number(b.getAttribute('data-gal-open') || 0))));
        light?.querySelectorAll('[data-gal-close]').forEach((b) => b.addEventListener('click', hide));
        light?.querySelector('[data-gal-prev]')?.addEventListener('click', () => step(-1));
        light?.querySelector('[data-gal-next]')?.addEventListener('click', () => step(1));
        light?.addEventListener('click', (e) => { if (e.target === light) hide(); });
        document.addEventListener('keydown', (e) => {
            if (!light || light.hidden) return;
            if (e.key === 'Escape') hide();
            if (e.key === 'ArrowLeft') step(-1);
            if (e.key === 'ArrowRight') step(1);
        });
        applyGal();
    }

    // Essential-cookie notice. No tracking is set; this only stores the dismissal.
    const cookieNotice = document.querySelector('[data-cookie-notice]');
    const cookieAccept = document.querySelector('[data-cookie-accept]');
    if (cookieNotice && cookieAccept) {
        let acknowledged = false;
        try { acknowledged = localStorage.getItem('kyedi_cookie_notice') === '1'; } catch (error) { acknowledged = false; }
        if (!acknowledged) cookieNotice.hidden = false;
        cookieAccept.addEventListener('click', () => {
            cookieNotice.hidden = true;
            try { localStorage.setItem('kyedi_cookie_notice', '1'); } catch (error) { /* storage unavailable */ }
        });
    }
});
