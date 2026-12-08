/* MM hair design – admin interactions */
(() => {
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  const csrf = $('meta[name=csrf]')?.content || '';

  /* Confirm destructive actions */
  document.addEventListener('click', e => {
    const el = e.target.closest('[data-confirm]');
    if (el && !confirm(el.dataset.confirm)) { e.preventDefault(); e.stopImmediatePropagation(); }
  }, true);

  /* Dialogs */
  document.addEventListener('click', e => {
    const opener = e.target.closest('[data-open]');
    if (opener) { e.preventDefault(); $(opener.dataset.open)?.showModal(); }
    const closer = e.target.closest('[data-close]');
    if (closer) closer.closest('dialog')?.close();
  });
  $$('dialog').forEach(d => d.addEventListener('click', e => { if (e.target === d) d.close(); }));

  /* Close "More" menus when clicking elsewhere */
  document.addEventListener('click', e => {
    $$('details.menu[open]').forEach(d => { if (!d.contains(e.target)) d.open = false; });
  });

  /* Text areas grow with their content */
  const grow = t => { t.style.height = 'auto'; t.style.height = (t.scrollHeight + 2) + 'px'; };
  $$('textarea').forEach(t => { t.style.overflow = 'hidden'; grow(t); t.addEventListener('input', () => grow(t)); });
  $$('dialog').forEach(d => new MutationObserver(() => d.open && $$('textarea', d).forEach(grow)).observe(d, { attributes: true, attributeFilter: ['open'] }));
  addEventListener('resize', () => $$('textarea').forEach(grow));

  /* Opening hours: grey out closed days */
  $$('[data-toggle-row]').forEach(cb => cb.addEventListener('change', () => cb.closest('.h-row').classList.toggle('is-closed', !cb.checked)));

  /* Warn about unsaved changes */
  $$('form').forEach(f => {
    if (f.method !== 'post' || f.closest('dialog')) return;
    let dirty = false;
    f.addEventListener('input', () => { dirty = true; });
    f.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });

  /* Upload dropzone */
  const dz = $('.dropzone');
  if (dz) {
    const input = $('#photoInput'), list = $('#dzFiles');
    const show = () => {
      const n = input.files.length;
      list.textContent = n ? `${n} photo${n > 1 ? 's' : ''} selected: ` + [...input.files].slice(0, 4).map(f => f.name).join(', ') + (n > 4 ? '…' : '') : '';
      dz.classList.toggle('has-files', n > 0);
    };
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.remove('over'); }));
    dz.addEventListener('drop', e => { input.files = e.dataTransfer.files; show(); });
    dz.addEventListener('submit', () => { const b = $('#uploadBtn'); b.disabled = true; b.textContent = 'Uploading…'; });
  }

  /* Drag-to-reorder (mouse + touch), saved instantly */
  $$('[data-sortable]').forEach(box => {
    const action = box.dataset.sortable;
    let dragging = null, placeholder = null, offsetY = 0, offsetX = 0, startOrder = '';
    const order = () => $$(':scope > [data-id]', box).map(el => el.dataset.id);

    box.addEventListener('pointerdown', e => {
      const handle = e.target.closest('.handle');
      if (!handle || handle.closest('[data-sortable]') !== box) return;
      const item = handle.closest('[data-id]');
      if (!item || item.parentElement !== box) return;
      e.preventDefault();
      startOrder = order().join();
      const r = item.getBoundingClientRect();
      offsetX = e.clientX - r.left; offsetY = e.clientY - r.top;
      placeholder = item.cloneNode(false);
      placeholder.className = item.className + ' sort-ph';
      placeholder.removeAttribute('data-id');
      placeholder.style.height = r.height + 'px';
      placeholder.style.width = r.width + 'px';
      item.after(placeholder);
      dragging = item;
      Object.assign(item.style, { position: 'fixed', width: r.width + 'px', height: r.height + 'px', left: r.left + 'px', top: r.top + 'px', zIndex: 1000, pointerEvents: 'none' });
      item.classList.add('sort-drag');
      handle.setPointerCapture?.(e.pointerId);
    });

    box.addEventListener('pointermove', e => {
      if (!dragging) return;
      dragging.style.left = (e.clientX - offsetX) + 'px';
      dragging.style.top = (e.clientY - offsetY) + 'px';
      let over = document.elementFromPoint(e.clientX, e.clientY);
      while (over && over.parentElement !== box) over = over.parentElement;
      if (over && over !== dragging && over !== placeholder && over.dataset.id) {
        const r = over.getBoundingClientRect();
        const grid = getComputedStyle(box).display === 'grid';
        const after = grid ? (e.clientX > r.left + r.width / 2 || e.clientY > r.bottom - 6) : e.clientY > r.top + r.height / 2;
        after ? over.after(placeholder) : over.before(placeholder);
      }
      if (e.clientY < 60) scrollBy(0, -12); else if (e.clientY > innerHeight - 60) scrollBy(0, 12);
    });

    const end = async () => {
      if (!dragging) return;
      placeholder.replaceWith(dragging);
      dragging.removeAttribute('style');
      dragging.classList.remove('sort-drag');
      dragging = null; placeholder = null;
      if (order().join() === startOrder) return;
      const fd = new FormData();
      fd.append('csrf', csrf); fd.append('action', action); fd.append('ids', JSON.stringify(order()));
      try {
        const r = await fetch(location.pathname, { method: 'POST', body: fd });
        toast(r.ok ? 'Order saved' : 'Could not save the order – reload and try again', !r.ok);
      } catch { toast('Could not save the order – check your connection', true); }
    };
    box.addEventListener('pointerup', end);
    box.addEventListener('pointercancel', end);
  });

  function toast(text, bad) {
    const t = document.createElement('div');
    t.className = 'toast' + (bad ? ' bad' : '');
    t.textContent = text;
    document.body.append(t);
    setTimeout(() => t.classList.add('out'), 1800);
    setTimeout(() => t.remove(), 2300);
  }
})();
