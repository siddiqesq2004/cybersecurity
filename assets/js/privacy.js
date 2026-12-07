// Privacy scanner: text scan, image OCR (Tesseract.js in the browser) and breach check.
(function () {
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function renderScan(el, r) {
    if (!r.ok) { el.innerHTML = `<div class="notice err">${esc(r.error)}</div>`; return; }
    const red = esc(r.redacted).replace(/\[REDACTED_[A-Z]+\]/g, (m) => `<mark>${m}</mark>`);
    const rows = r.findings.map((f) => `<div class="kb-row" style="grid-template-columns:1fr auto"><span>${esc(f.label)}</span><span class="mono muted">${esc(f.masked)}</span></div>`).join('');
    const color = r.level === 'High' ? 'neg' : r.level === 'Medium' ? 'hl' : 'sec';
    el.innerHTML = `
      <div class="stack" style="gap:12px">
        <div style="display:flex;gap:24px;align-items:flex-end">
          <div><div class="small muted">Risk score</div><div style="font-size:28px;font-weight:500" class="num">${r.risk.toFixed(2)}</div><div class="small muted">${esc(r.level)} risk</div></div>
          <div><div class="small muted">PII found</div><div style="font-size:28px;font-weight:500" class="num">${r.findings.length}</div><div class="small muted">items redacted</div></div>
          <div style="flex:1"><div class="track"><div class="fill ${color}" style="width:${r.risk}%"></div></div></div>
        </div>
        <div><div class="small muted" style="margin-bottom:8px">Protected output</div><div class="redacted">${red}</div></div>
        ${rows ? `<div><div class="small muted">Detected information</div><div class="kb-list">${rows}</div></div>` : ''}
      </div>`;
  }

  async function scan(text, kind, fileName) {
    const body = new FormData();
    body.append('text', text);
    body.append('kind', kind);
    if (fileName) body.append('file_name', fileName);
    const res = await fetch('api/pii.php', { method: 'POST', body });
    return res.json();
  }

  // Text
  const tBtn = document.getElementById('pii-text-btn');
  tBtn.addEventListener('click', async () => {
    const out = document.getElementById('pii-text-out');
    out.innerHTML = '<div class="thinking"><span class="spin"></span>Scanning…</div>';
    renderScan(out, await scan(document.getElementById('pii-text').value, 'text'));
  });

  // Image
  const img = document.getElementById('pii-img');
  const iBtn = document.getElementById('pii-img-btn');
  const iOut = document.getElementById('pii-img-out');
  img.addEventListener('change', () => {
    iBtn.disabled = !img.files.length;
    if (img.files[0]) iOut.innerHTML = `<img class="preview-img" src="${URL.createObjectURL(img.files[0])}" alt="Uploaded image">`;
  });
  iBtn.addEventListener('click', async () => {
    const file = img.files[0];
    if (!file) return;
    if (!window.Tesseract) {
      iOut.innerHTML = '<div class="notice err">The OCR library could not load. It needs an internet connection the first time.</div>';
      return;
    }
    iBtn.disabled = true;
    iOut.innerHTML = '<div class="thinking"><span class="spin"></span><span id="ocr-p">Running OCR and scanning image…</span></div>';
    try {
      const { data } = await Tesseract.recognize(file, 'eng', {
        logger: (m) => { const p = document.getElementById('ocr-p'); if (p && m.status) p.textContent = `${m.status} ${m.progress ? Math.round(m.progress * 100) + '%' : ''}`; },
      });
      const r = await scan(data.text, 'image', file.name);
      renderScan(iOut, r);
      iOut.insertAdjacentHTML('afterbegin', '<div class="small muted" style="margin-bottom:8px">Image processed · text extracted with OCR</div>');
    } catch (e) {
      iOut.innerHTML = `<div class="notice err">OCR failed: ${esc(e.message || e)}</div>`;
    }
    iBtn.disabled = false;
  });

  // Breach
  document.getElementById('breach-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const out = document.getElementById('breach-out');
    const body = new FormData();
    body.append('email', document.getElementById('breach-email').value);
    const r = await (await fetch('api/breach.php', { method: 'POST', body })).json();
    if (!r.ok) { out.innerHTML = `<div class="notice err">${esc(r.error)}</div>`; return; }
    const list = r.breaches.map((b) => `<div class="kb-row" style="grid-template-columns:1fr auto"><span>${esc(b.name)}<br><span class="small muted">${esc(b.data.join(', '))}</span></span><span class="mono muted">${esc(b.date)}</span></div>`).join('');
    out.innerHTML = `
      <div style="display:flex;gap:32px">
        <div><div class="small muted">Breach count</div><div style="font-size:28px;font-weight:500" class="num">${r.breaches.length}</div></div>
        <div><div class="small muted">Exposure score</div><div style="font-size:28px;font-weight:500" class="num">${r.exposure}</div></div>
      </div>
      ${list ? `<div class="kb-list">${list}</div>` : '<div class="notice ok" style="margin-top:12px">No exposure found for this address</div>'}`;
  });
})();
