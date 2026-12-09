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
    dz.addEventListener('submit', () => { const b = $('#uploadBtn'); b.textContent = 'Uploading…'; });
    ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.remove('over'); }));
    dz.addEventListener('drop', e => { input.files = e.dataTransfer.files; show(); });
  }

  /*
   * Photo uploads: resized in the browser (max 2000px + a small preview version) and sent one
   * photo per request. Phone photos of 5–10 MB become ~0.5 MB, uploads are faster, and the
   * server never receives a file that is too big (Vercel accepts at most 4.5 MB per request).
   */
  const canResize = 'createImageBitmap' in window && 'fetch' in window;
  const toJpeg = async (bmp, max, quality) => {
    const s = Math.min(1, max / Math.max(bmp.width, bmp.height));
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
    const ctx = c.getContext('2d');
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(bmp, 0, 0, c.width, c.height);
    return new Promise((res, rej) => c.toBlob(b => b ? res(b) : rej(new Error('resize')), 'image/jpeg', quality));
  };
  $$('form[data-upload]').forEach(form => {
    form.addEventListener('submit', async e => {
      const submitter = e.submitter;
      if (submitter && submitter.name === 'action' && submitter.value !== form.querySelector('[name=action]')?.value) return; // e.g. “Remove”
      const input = form.querySelector('input[type=file]');
      if (!canResize || !input || !input.files.length) return;
      e.preventDefault();
      const files = [...input.files];
      const btn = form.querySelector('button:not([name=action])') || form.querySelector('button');
      const label = btn ? btn.textContent : '';
      const max = +(form.dataset.max || 2000);
      let errors = 0;
      if (btn) btn.disabled = true;
      for (let i = 0; i < files.length; i++) {
        if (btn) btn.textContent = files.length > 1 ? `Uploading ${i + 1} of ${files.length}…` : 'Uploading…';
        const fd = new FormData(form);
        fd.delete(input.name);
        fd.set('ajax', '1');
        const name = files[i].name.replace(/\.[^.]+$/, '') + '.jpg';
        try {
          const bmp = await createImageBitmap(files[i], { imageOrientation: 'from-image' });
          fd.append(form.dataset.upload, await toJpeg(bmp, max, 0.86), name);
          if (form.dataset.thumb) fd.append(form.dataset.thumb, await toJpeg(bmp, 700, 0.8), name);
          bmp.close && bmp.close();
        } catch (err) {
          fd.append(form.dataset.upload, files[i]); // let the server try the original
        }
        try {
          const r = await fetch(form.getAttribute('action') || location.href, { method: 'POST', body: fd, credentials: 'same-origin' });
          if (!r.ok) errors++;
        } catch (err) { errors++; }
      }
      if (errors) alert(errors === files.length ? 'The upload did not work. Check your internet connection and try again.' : `${errors} photo(s) could not be uploaded.`);
      if (btn) { btn.textContent = label; btn.disabled = false; }
      const to = form.dataset.done || location.pathname;
      const [path, hash] = to.split('#');
      if (location.pathname.endsWith('/' + path) && hash) { location.hash = hash; location.reload(); }
      else location.href = to;
    });
  });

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
