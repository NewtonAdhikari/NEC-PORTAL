/* NEC PREP - shared UI behaviors */
(function () {
  'use strict';

  // Sidebar drawer (admin/student)
  var toggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });
    document.addEventListener('click', function (e) {
      if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== toggle) {
        sidebar.classList.remove('open');
      }
    });
  }

  // Password show/hide
  document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-password'));
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      btn.textContent = input.type === 'password' ? 'Show' : 'Hide';
    });
  });

  // Confirmation before destructive actions
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('submit', function (e) {
      if (!window.confirm(el.getAttribute('data-confirm'))) e.preventDefault();
    });
    el.addEventListener('click', function (e) {
      if (el.tagName === 'FORM') return;
      if (!window.confirm(el.getAttribute('data-confirm'))) { e.preventDefault(); e.stopPropagation(); }
    });
  });

  // Flash toasts auto-dismiss
  document.querySelectorAll('.flash-toast').forEach(function (t) {
    setTimeout(function () { t.remove(); }, 6000);
  });

  // Client-side table: search + sort (progressive enhancement only)
  document.querySelectorAll('table[data-enhance]').forEach(function (table) {
    var input = table.closest('.table-wrap') && document.querySelector('[data-table-search="' + table.id + '"]');
    if (input) {
      input.addEventListener('input', function () {
        var q = input.value.toLowerCase();
        table.querySelectorAll('tbody tr').forEach(function (tr) {
          tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
        });
      });
    }
    table.querySelectorAll('th[data-sort]').forEach(function (th) {
      th.style.cursor = 'pointer';
      th.addEventListener('click', function () {
        var col = parseInt(th.getAttribute('data-sort'), 10);
        var asc = !(th.getAttribute('data-dir') === 'asc');
        table.querySelectorAll('th').forEach(function (o) { if (o !== th) o.removeAttribute('data-dir'); });
        th.setAttribute('data-dir', asc ? 'asc' : 'desc');
        var tbody = table.querySelector('tbody');
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        rows.sort(function (a, b) {
          var x = a.children[col] ? a.children[col].textContent.trim() : '';
          var y = b.children[col] ? b.children[col].textContent.trim() : '';
          var nx = parseFloat(x), ny = parseFloat(y);
          var cmp = (!isNaN(nx) && !isNaN(ny)) ? nx - ny : x.localeCompare(y);
          return asc ? cmp : -cmp;
        });
        rows.forEach(function (r) { tbody.appendChild(r); });
      });
    });
  });

  // Cascade selects: data-cascade="unitSelectId" reading options from JSON map
  document.querySelectorAll('select[data-cascade]').forEach(function (chapterSel) {
    var targetId = chapterSel.getAttribute('data-cascade');
    var target = document.getElementById(targetId);
    if (!target) return;
    var map = {};
    try { map = JSON.parse(document.getElementById(targetId + '_map').textContent); } catch (e) {}
    chapterSel.addEventListener('change', function () {
      var units = map[chapterSel.value] || [];
      target.innerHTML = '';
      var ph = document.createElement('option');
      ph.value = ''; ph.textContent = target.getAttribute('data-placeholder') || '-- Select --';
      target.appendChild(ph);
      units.forEach(function (u) {
        var opt = document.createElement('option');
        opt.value = u.id; opt.textContent = u.title;
        target.appendChild(opt);
      });
      target.dispatchEvent(new Event('change'));
    });
  });
})();
