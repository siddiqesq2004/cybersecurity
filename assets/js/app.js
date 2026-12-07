// Shared interactions: exhibit chips, file drop zones.
(function () {
  // Clicking an exhibit chip (EV-xxxx) selects that exhibit in the side timeline.
  document.addEventListener('click', (e) => {
    const chip = e.target.closest('.ev[data-ev]');
    if (chip) {
      const code = chip.dataset.ev;
      document.querySelectorAll('.ex').forEach(x => x.classList.toggle('sel', x.dataset.ex === code));
      document.querySelectorAll('.ev[data-ev]').forEach(x => x.classList.toggle('on', x.dataset.ev === code));
      const target = document.querySelector(`.ex[data-ex="${code}"]`);
      if (target) target.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      return;
    }
    const ex = e.target.closest('.ex[data-ex]');
    if (ex) ex.classList.toggle('sel');
  });

  // File drop zones show the chosen file name.
  document.querySelectorAll('[data-drop]').forEach((zone) => {
    const input = zone.querySelector('input[type=file]');
    const label = zone.querySelector('[data-drop-label]');
    const show = () => { if (input.files[0] && label) label.textContent = input.files[0].name; };
    input.addEventListener('change', show);
    zone.addEventListener('dragover', (e) => { e.preventDefault(); zone.classList.add('over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('over'));
    zone.addEventListener('drop', (e) => {
      e.preventDefault();
      zone.classList.remove('over');
      if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; show(); input.dispatchEvent(new Event('change')); }
    });
  });
})();
