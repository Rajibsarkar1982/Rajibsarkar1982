/* Attendance Management — front-end JS */
(function () {
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  const toastEl = $('#toast');
  const toast = toastEl ? new bootstrap.Toast(toastEl, { delay: 3000 }) : null;
  function notify(msg, ok = true) {
    if (!toast) { alert(msg); return; }
    $('#toast-body').textContent = msg;
    toastEl.className = 'toast align-items-center text-bg-' + (ok ? 'success' : 'danger') + ' border-0';
    toast.show();
  }

  /* ---------- Geolocation (auto) ---------- */
  function fetchLocation() {
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        const lat = pos.coords.latitude.toFixed(6);
        const lng = pos.coords.longitude.toFixed(6);
        $$('.lat').forEach(i => i.value = lat);
        $$('.lng').forEach(i => i.value = lng);
        $$('.loc-display').forEach(i => i.value = lat + ', ' + lng);
      },
      () => $$('.loc-display').forEach(i => i.value = 'Unavailable'),
      { timeout: 7000 }
    );
  }
  fetchLocation();

  /* ---------- Photo preview ---------- */
  $$('.photo-input').forEach(input => {
    input.addEventListener('change', e => {
      const file = e.target.files[0];
      const wrap = input.closest('.col-md-6') || input.closest('form');
      const preview = wrap.querySelector('.photo-preview');
      if (!file) { preview.classList.add('d-none'); return; }
      const url = URL.createObjectURL(file);
      preview.src = url;
      preview.classList.remove('d-none');
    });
  });

  /* ---------- Datalist (worker names) ---------- */
  fetch('api/user_suggest.php')
    .then(r => r.json())
    .then(d => {
      if (!d.ok) return;
      const dl = $('#user-names');
      if (!dl) return;
      dl.innerHTML = d.names.map(n => `<option value="${n}">`).join('');
    });

  /* ---------- Form submit helper ---------- */
  function submitForm(formSel, endpoint, onSuccess) {
    const form = $(formSel);
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('button[type=submit], button:not([type])');
      const original = btn ? btn.innerHTML : '';
      if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...'; }
      try {
        const res = await fetch(endpoint, { method: 'POST', body: new FormData(form) });
        const data = await res.json();
        if (data.ok) {
          notify(data.message || 'Saved', true);
          form.reset();
          const preview = form.querySelector('.photo-preview');
          if (preview) preview.classList.add('d-none');
          fetchLocation();
          if (onSuccess) onSuccess(data);
        } else {
          notify(data.error || 'Error', false);
        }
      } catch (err) {
        notify('Network error: ' + err.message, false);
      } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = original; }
      }
    });
  }
  submitForm('#form-in',     'api/save_attendance.php');
  submitForm('#form-out',    'api/save_attendance.php');
  submitForm('#form-manual', 'api/manual_out.php');

  /* ---------- Search & Report ---------- */
  const searchForm = $('#form-search');
  const tbody      = $('#search-tbody');
  const totalEl    = $('#total-hazri');
  const btnExcel   = $('#btn-excel');
  const btnPdf     = $('#btn-pdf');

  function currentQuery() {
    if (!searchForm) return '';
    return new URLSearchParams(new FormData(searchForm)).toString();
  }

  async function runSearch() {
    const qs = currentQuery();
    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">Loading…</td></tr>';
    try {
      const res = await fetch('api/search.php?' + qs);
      const data = await res.json();
      if (!data.ok) { notify(data.error || 'Search failed', false); return; }
      if (!data.rows.length) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted">No records</td></tr>';
      } else {
        tbody.innerHTML = data.rows.map((r, i) => `
          <tr>
            <td>${i + 1}</td>
            <td>${r.date}</td>
            <td>${escapeHtml(r.name)}</td>
            <td><span class="badge bg-secondary">${r.role}</span></td>
            <td>${r.in_time  || '—'}</td>
            <td>${r.out_time || '—'} ${r.is_manual == 1 ? '<span class="badge bg-warning text-dark ms-1">M</span>' : ''}</td>
            <td><strong>${r.hazri}</strong></td>
            <td>${r.in_photo  ? `<a href="${r.in_photo}"  target="_blank"><img class="thumb" src="${r.in_photo}"></a>`  : '—'}</td>
            <td>${r.out_photo ? `<a href="${r.out_photo}" target="_blank"><img class="thumb" src="${r.out_photo}"></a>` : '—'}</td>
          </tr>
        `).join('');
      }
      totalEl.textContent = data.total_hazri;
      btnExcel.disabled = false;
      btnPdf.disabled   = false;
    } catch (err) {
      notify('Search error: ' + err.message, false);
    }
  }

  if (searchForm) {
    searchForm.addEventListener('submit', (e) => { e.preventDefault(); runSearch(); });
  }
  if (btnExcel) btnExcel.addEventListener('click', () => window.open('export_excel.php?' + currentQuery(), '_blank'));
  if (btnPdf)   btnPdf.addEventListener('click',   () => window.open('export_pdf.php?'   + currentQuery(), '_blank'));

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }
})();
