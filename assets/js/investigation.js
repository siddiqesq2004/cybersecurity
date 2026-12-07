// Runs the agents one by one and shows each result as it arrives.
(function () {
  const root = document.getElementById('inv');
  if (!root) return;
  const id = root.dataset.id;
  const engine = root.dataset.engine;
  const btn = document.getElementById('run-btn');
  const stepper = document.querySelectorAll('#stepper li');
  let done = parseInt(root.dataset.done, 10);
  let running = false;

  const names = [...stepper].map(li => li.textContent.replace(/^\d+/, '').trim());

  function markStepper(current) {
    stepper.forEach((li, i) => {
      li.classList.toggle('done', i < current - 1);
      li.classList.toggle('now', i === current - 1);
    });
  }

  function thinking(n) {
    const el = document.getElementById('step-' + n);
    el.classList.remove('pending');
    el.innerHTML = `<div class="step-head"><span class="n">${String(n).padStart(2, '0')}</span><h3>${names[n - 1]}</h3><span class="meta">${engine}</span></div>
      <div class="thinking"><span class="spin"></span>Agent is reasoning over the evidence…</div>`;
    el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  async function runFrom(start, reset) {
    if (running) return;
    running = true;
    btn.disabled = true;
    for (let n = start; n <= 6; n++) {
      markStepper(n);
      thinking(n);
      const body = new FormData();
      body.append('id', id);
      body.append('step', n);
      if (reset && n === 1) body.append('reset', '1');
      let data;
      try {
        const res = await fetch('api/step.php', { method: 'POST', body });
        data = await res.json();
      } catch (e) {
        data = { ok: false, error: 'Network error: ' + e.message };
      }
      const el = document.getElementById('step-' + n);
      if (!data.ok) {
        el.innerHTML += `<div class="notice err" style="margin-top:12px">${data.error}</div>`;
        break;
      }
      el.outerHTML = data.html;
      done = n;
    }
    markStepper(done + 1);
    running = false;
    btn.disabled = false;
    btn.innerHTML = done === 6 ? 'Run again' : 'Continue';
    if (done === 6) document.getElementById('step-6').scrollIntoView({ block: 'center', behavior: 'smooth' });
  }

  btn.addEventListener('click', () => {
    if (done === 6) {
      for (let n = 1; n <= 6; n++) {
        const el = document.getElementById('step-' + n);
        el.className = 'card step pending';
        el.innerHTML = `<div class="step-head"><span class="n">${String(n).padStart(2, '0')}</span><h3>${names[n - 1]}</h3><span class="meta">waiting</span></div>`;
      }
      done = 0;
      runFrom(1, true);
    } else {
      runFrom(done + 1, false);
    }
  });

  if (root.dataset.autorun === '1') runFrom(done + 1, false);
})();
