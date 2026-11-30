(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var meta = $('meta[name="server-now"]');
  var offset = meta ? (+meta.content * 1000 - Date.now()) : 0;   // use server time, not the visitor's clock
  var pad = function (n) { return String(n).padStart(2, '0'); };
  function span(ms) { var s = Math.floor(Math.abs(ms) / 1000); return pad(Math.floor(s / 3600)) + 'h ' + pad(Math.floor(s / 60) % 60) + 'm ' + pad(s % 60) + 's'; }

  function tick() {
    var now = Date.now() + offset;
    $$('.due[data-due]').forEach(function (el) {
      var d = +el.dataset.due * 1000 - now, late = d < 0;
      el.classList.toggle('late', late);
      el.innerHTML = (late ? 'OVERDUE · LATE BY' : 'TIME LEFT') + '<b>' + span(d) + '</b>';
      var qi = el.closest('.qi'); if (qi) { qi.classList.toggle('late', late); qi.dataset.state = late ? 'overdue' : 'ontime'; }
    });
    applyQueueFilter();
  }

  var qState = 'all';
  function applyQueueFilter() {
    var q = ($('#qf') || { value: '' }).value.toLowerCase();
    var shown = 0;
    $$('.qi').forEach(function (el) {
      var ok = el.dataset.q.indexOf(q) > -1 && (qState === 'all' || el.dataset.state === qState);
      el.hidden = !ok; if (ok) shown++;
    });
    var none = $('#qnone'); if (none) none.hidden = shown > 0;
  }
  if ($('#qf')) $('#qf').addEventListener('input', applyQueueFilter);
  $$('[data-qs]').forEach(function (b) { b.addEventListener('click', function () {
    qState = b.dataset.qs; $$('[data-qs]').forEach(function (x) { x.classList.toggle('on', x === b); }); applyQueueFilter();
  }); });

  var cat = '';
  function applyCatalog() {
    var q = ($('#cs') || { value: '' }).value.toLowerCase(), n = 0;
    $$('.bike').forEach(function (el) {
      var ok = el.dataset.q.indexOf(q) > -1 && (!cat || el.dataset.cat === cat); el.hidden = !ok; if (ok) n++;
    });
    var none = $('#cnone'); if (none) none.hidden = n > 0;
  }
  if ($('#cs')) $('#cs').addEventListener('input', applyCatalog);
  $$('[data-cat]').forEach(function (b) { b.addEventListener('click', function () {
    cat = b.dataset.cat; $$('[data-cat]').forEach(function (x) { x.classList.toggle('on', x === b); }); applyCatalog();
  }); });

  // dialogs
  $$('[data-open]').forEach(function (b) { b.addEventListener('click', function () {
    var d = document.getElementById(b.dataset.open), f = $('form', d);
    if (f) f.reset();
    if (b.dataset.json) {                       // edit buttons carry the row as JSON
      var o = JSON.parse(b.dataset.json);
      Object.keys(o).forEach(function (k) { if (f && f.elements[k]) f.elements[k].value = o[k]; });
    }
    var pv = $('img[data-prev]', d);              // picture preview in the bike form
    if (pv) { var o2 = b.dataset.json ? JSON.parse(b.dataset.json) : {}; pv.style.display = o2._img ? 'block' : 'none'; if (o2._img) pv.src = o2._img; }
    if (b.dataset.title && $('h2', d)) $('h2', d).textContent = b.dataset.title;
    if (d.id === 'settleDlg') syncSettle();
    if (b.dataset.bike) {                       // rent dialog
      f.elements.bike_id.value = b.dataset.bike; f.dataset.rate = b.dataset.rate;
      $('#rentName').textContent = b.dataset.model; calc();
    }
    d.showModal();
  }); });
  // bike specs dialog (rider catalog)
  var specBtn = null;
  $$('[data-specs]').forEach(function (b) { b.addEventListener('click', function () {
    var o = JSON.parse(b.dataset.specs), d = $('#specsDlg');
    $$('[data-f]', d).forEach(function (el) { el.textContent = o[el.dataset.f] || '—'; });
    $('#specImg').src = o.img; $('#specImg').alt = o.model;
    specBtn = b.closest('.bike').querySelector('[data-bike]'); d.showModal();
  }); });
  if ($('#specRent')) $('#specRent').addEventListener('click', function () { $('#specsDlg').close(); if (specBtn) specBtn.click(); });
  // settle dialog: GCash reference / damage fee only when relevant
  function syncSettle() {
    var t = $('#payType'), c = $('#retCond'); if (!t) return;
    $('#payRef').disabled = t.value !== 'gcash'; $('#payRef').required = t.value === 'gcash';
    $('#dmgFee').disabled = c.value === 'good';
  }
  if ($('#payType')) { $('#payType').addEventListener('change', syncSettle); $('#retCond').addEventListener('change', syncSettle); }
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });
  function calc() {
    var f = $('#rentForm'); if (!f) return;
    $('#rentTotal').textContent = '₱' + (f.elements.hours.value * f.dataset.rate).toLocaleString(undefined, { minimumFractionDigits: 2 });
  }
  if ($('#rentForm')) $('#rentForm').elements.hours.addEventListener('change', calc);
  $$('form[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });

  var t = $('.toast'); if (t) setTimeout(function () { t.remove(); }, 4500);
  tick(); setInterval(tick, 1000);
})();
