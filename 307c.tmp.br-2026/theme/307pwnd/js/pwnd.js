// 307pwnd: tiny bits of DOS flavour. No tracking, no network calls.
(function () {
  var clock = document.getElementById('relogio');
  if (clock) {
    var tick = function () {
      var d = new Date();
      clock.textContent = d.toTimeString().slice(0, 8);
    };
    tick();
    setInterval(tick, 1000);
  }

  // Show the "100% seguro" dialog once per browser session.
  var dlg = document.getElementById('aviso');
  try {
    if (dlg && typeof dlg.showModal === 'function' && !sessionStorage.getItem('pwnd-aviso')) {
      dlg.showModal();
      dlg.addEventListener('close', function () { sessionStorage.setItem('pwnd-aviso', '1'); });
    }
  } catch (e) { /* storage blocked: skip the dialog */ }

  // F1 opens the dialog again, like the old IDE help key.
  document.addEventListener('keydown', function (e) {
    if (e.key === 'F1' && dlg && !dlg.open) { e.preventDefault(); dlg.showModal(); }
  });
})();
