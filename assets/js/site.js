/* MM hair design – website interactions */
(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const cfg = window.MMHD || {};

  /* ---------- Cookie-free statistics (no cookies, no personal data; respects "Do Not Track") ---------- */
  const trackOn = document.body.dataset.track === '1';
  const track = ev => {
    if (!trackOn || navigator.doNotTrack === '1' || !navigator.sendBeacon) return;
    const fd = new FormData();
    fd.append('e', ev);
    fd.append('l', document.documentElement.lang);
    try { navigator.sendBeacon('track.php', fd); } catch {}
  };
  track('view');
  document.addEventListener('click', e => {
    const el = e.target.closest('a, button');
    if (!el) return;
    const h = el.getAttribute('href') || '';
    const ev = el.dataset.track
      || (h.startsWith('https://wa.me') && 'whatsapp')
      || (h.startsWith('tel:') && 'call')
      || (h.startsWith('mailto:') && 'email')
      || (h.includes('instagram.com') && 'instagram')
      || (h.includes('facebook.com') && 'facebook')
      || (h.includes('google.com/maps/dir') && 'route')
      || (el.id === 'loadMap' && 'map');
    if (ev) track(ev);
  }, true);

  /* ---------- Header: transparent over the photo, solid after scrolling ---------- */
  const header = $('.site-header');
  const sticky = $('.sticky-book');
  const contact = $('#contact'), cta = $('#book');
  let contactVisible = false;
  const onScroll = () => {
    header.classList.toggle('scrolled', scrollY > 40);
    sticky?.classList.toggle('show', scrollY > 500 && !contactVisible);
  };
  addEventListener('scroll', onScroll, { passive: true });
  if ('IntersectionObserver' in window) {
    const seen = new Set();
    const io = new IntersectionObserver(es => {
      es.forEach(en => en.isIntersecting ? seen.add(en.target) : seen.delete(en.target));
      contactVisible = seen.size > 0; onScroll();
    });
    [contact, cta].forEach(el => el && io.observe(el));
  }
  onScroll();

  /* ---------- Mobile menu ---------- */
  const toggle = $('.menu-toggle');
  const setMenu = open => {
    toggle.setAttribute('aria-expanded', open);
    header.classList.toggle('open', open);
    document.body.classList.toggle('menu-open', open);
  };
  toggle?.addEventListener('click', () => setMenu(toggle.getAttribute('aria-expanded') !== 'true'));
  $$('.mobile-menu a').forEach(a => a.addEventListener('click', () => setMenu(false)));
  addEventListener('keydown', e => { if (e.key === 'Escape' && header.classList.contains('open')) { setMenu(false); toggle.focus(); } });

  /* ---------- Reveal on scroll (staggered via --d) ---------- */
  const reveals = $$('.rv');
  if ('IntersectionObserver' in window && !reduce) {
    const io = new IntersectionObserver(es => es.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
    }), { rootMargin: '0px 0px -60px 0px' });
    reveals.forEach(el => io.observe(el));
  } else reveals.forEach(el => el.classList.add('in'));

  /* ---------- Service categories (tabs with arrow keys) ---------- */
  const tabs = $$('.cat-card');
  const select = (tab, scroll) => {
    tabs.forEach(t => {
      const on = t === tab;
      t.setAttribute('aria-selected', on);
      t.tabIndex = on ? 0 : -1;
      $('#' + t.getAttribute('aria-controls')).hidden = !on;
    });
    tab.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
    if (scroll) $('#' + tab.getAttribute('aria-controls')).scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' });
  };
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => select(t, matchMedia('(max-width: 640px)').matches));
    t.addEventListener('keydown', e => {
      const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
      if (!d) return;
      e.preventDefault();
      const n = tabs[(i + d + tabs.length) % tabs.length];
      n.focus(); select(n);
    });
  });
  $$('[data-cat]').forEach(a => a.addEventListener('click', () => { const t = $('#tab-' + a.dataset.cat); if (t) select(t); }));

  /* ---------- Portfolio strip: slow auto-scroll, swipe/drag by hand, pauses on interaction ---------- */
  const strip = $('#strip');
  const items = $$('.strip-item');
  if (strip && items.length) {
    const track = $('.strip-track', strip);
    let loopWidth = 0, paused = false, resumeAt = 0, visible = true, pos = 0;
    if (!reduce && items.length > 2) {
      items.forEach(it => { const c = it.cloneNode(true); c.setAttribute('aria-hidden', 'true'); c.tabIndex = -1; track.append(c); });
      const measure = () => { loopWidth = track.children[items.length].offsetLeft - items[0].offsetLeft; };
      measure(); addEventListener('resize', measure);
      new IntersectionObserver(([en]) => { visible = en.isIntersecting; }).observe(strip);
      const hold = () => { paused = true; };
      const release = (ms = 2500) => { paused = false; resumeAt = performance.now() + ms; };
      strip.addEventListener('mouseenter', hold); strip.addEventListener('mouseleave', () => release(300));
      strip.addEventListener('touchstart', hold, { passive: true }); strip.addEventListener('touchend', () => release());
      strip.addEventListener('focusin', hold); strip.addEventListener('focusout', () => release(300));
      strip.addEventListener('wheel', () => { pos = strip.scrollLeft; release(); }, { passive: true });
      let last = performance.now();
      const tick = now => {
        const dt = Math.min(64, now - last); last = now;
        if (!paused && visible && now > resumeAt && loopWidth) {
          pos += dt * 0.035;                              // ≈ 35 px per second
          if (pos >= loopWidth) pos -= loopWidth;
          strip.scrollLeft = pos;
        } else pos = strip.scrollLeft;
        if (strip.scrollLeft >= loopWidth && loopWidth) { pos = strip.scrollLeft - loopWidth; strip.scrollLeft = pos; }
        requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    }
    // mouse drag to scroll on desktop
    let dragX = null, startLeft = 0, moved = false;
    strip.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse') return; dragX = e.clientX; startLeft = strip.scrollLeft; moved = false; });
    addEventListener('pointermove', e => { if (dragX === null) return; const dx = e.clientX - dragX; if (Math.abs(dx) > 5) moved = true; strip.scrollLeft = startLeft - dx; });
    addEventListener('pointerup', () => { dragX = null; });
    strip.addEventListener('click', e => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
  }

  /* ---------- Lightbox ---------- */
  const lb = $('#lightbox');
  let idx = 0, lastFocus = null, galleryTracked = false;
  const show = i => {
    idx = (i + items.length) % items.length;
    const img = $('img', lb);
    img.src = items[idx].href;
    img.alt = $('img', items[idx]).alt;
    $('.lb-count', lb).textContent = `${idx + 1} / ${items.length}`;
  };
  const openLb = i => {
    if (!galleryTracked) { galleryTracked = true; track('gallery'); }
    lastFocus = document.activeElement; show(i); lb.hidden = false; document.body.style.overflow = 'hidden'; $('.lb-close', lb).focus();
  };
  const closeLb = () => { lb.hidden = true; document.body.style.overflow = ''; lastFocus?.focus(); };
  document.addEventListener('click', e => {
    const a = e.target.closest('.strip-item');
    if (!a) return;
    e.preventDefault(); openLb(+a.dataset.index);
  });
  if (lb) {
    $('.lb-close', lb).onclick = closeLb;
    $('.lb-prev', lb).onclick = () => show(idx - 1);
    $('.lb-next', lb).onclick = () => show(idx + 1);
    lb.addEventListener('click', e => { if (e.target === lb) closeLb(); });
    addEventListener('keydown', e => {
      if (lb.hidden) return;
      if (e.key === 'Escape') closeLb();
      if (e.key === 'ArrowLeft') show(idx - 1);
      if (e.key === 'ArrowRight') show(idx + 1);
      if (e.key === 'Tab') {
        const f = $$('button', lb); const first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
    let x0 = null;
    lb.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', e => {
      if (x0 === null) return;
      const dx = e.changedTouches[0].clientX - x0;
      if (Math.abs(dx) > 40) show(idx + (dx < 0 ? 1 : -1));
      x0 = null;
    });
  }

  /* ---------- Before / after slider ---------- */
  $$('.ba').forEach(ba => {
    const range = $('.ba-range', ba);
    const set = v => ba.style.setProperty('--p', v + '%');
    range.addEventListener('input', () => set(range.value));
    // follow the mouse without clicking (desktop)
    ba.addEventListener('pointermove', e => {
      if (e.pointerType !== 'mouse') return;
      const r = ba.getBoundingClientRect();
      const v = Math.max(2, Math.min(98, (e.clientX - r.left) / r.width * 100));
      range.value = v; set(v);
    });
  });

  /* ---------- Click-to-load map (no Google cookies until the visitor asks) ---------- */
  $('#loadMap')?.addEventListener('click', () => {
    const m = $('#map');
    const f = document.createElement('iframe');
    f.src = m.dataset.src; f.loading = 'lazy'; f.title = 'Google Maps'; f.referrerPolicy = 'no-referrer-when-downgrade';
    m.replaceChildren(f);
  });

  /* ---------- Live "open now" badge + today's row (always current, even on a cached page) ---------- */
  const od = cfg.open;
  if (od) {
    const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB', {
      timeZone: 'Europe/Amsterdam', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
    }).formatToParts(new Date()).map(p => [p.type, p.value]));
    const base = Date.UTC(+parts.year, +parts.month - 1, +parts.day);
    const nowMin = +parts.hour * 60 + +parts.minute;
    const toMin = s => { const [h, m] = s.split(':'); return +h * 60 + +m; };
    const fill = (tpl, v) => tpl.replace(/\{(\w+)\}/g, (_, k) => v[k] ?? '');
    const dayInfo = i => {
      const d = new Date(base + i * 864e5);
      const ymd = d.toISOString().slice(0, 10);
      const dow = ((d.getUTCDay() + 6) % 7) + 1;
      return { d, ymd, dow };
    };
    const closed = ({ ymd, dow }) => {
      const h = od.hours[dow];
      return !h || h.x === 1 || od.closures.some(([a, b]) => ymd >= a && ymd <= b);
    };
    let res = null;
    for (let i = 0; i <= 14 && !res; i++) {
      const info = dayInfo(i);
      if (closed(info)) continue;
      const h = od.hours[info.dow];
      if (i === 0) {
        if (nowMin >= toMin(h.o) && nowMin < toMin(h.c)) res = { open: true, text: fill(od.t.now, { time: h.c }) };
        else if (nowMin < toMin(h.o)) res = { open: false, text: fill(od.t.later, { time: h.o }) };
        continue;
      }
      if (i === 1) { res = { open: false, text: fill(od.t.tomorrow, { time: h.o }) }; break; }
      let day = od.days[info.dow];
      if (i >= 7) day += ' ' + info.d.getUTCDate() + ' ' + (od.months[info.d.getUTCMonth()] || '');
      if (od.lang !== 'en') day = day.toLowerCase();
      res = { open: false, text: fill(od.t.day, { day, time: h.o }) };
    }
    $$('[data-open-badge]').forEach(b => {
      if (!res) { b.hidden = true; return; }
      b.hidden = false;
      b.classList.toggle('is-open', res.open);
      $('.txt', b).textContent = res.text;
    });
    const today = dayInfo(0).dow;
    $$('.hours tr[data-day]').forEach(tr => tr.classList.toggle('today', +tr.dataset.day === today));
  }
})();
