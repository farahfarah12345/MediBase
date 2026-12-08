/* MediBase v2 — enhances every data table inside .table-wrap:
   search, optional filter dropdown, pagination, CSV + Excel export (client side).
   Markup hooks (all optional):
     <table data-export-name="patients" data-filter-col="3" data-filter-label="Category" data-page-size="10" data-no-enhance>  */
(function () {
  'use strict';
  var PAGE = 10;

  function cellText(td) { return (td.textContent || '').replace(/\s+/g, ' ').trim(); }

  function enhance(table) {
    if (table.hasAttribute('data-no-enhance') || table.dataset.enhanced) return;
    var tbody = table.tBodies[0], head = table.tHead;
    if (!tbody || !head) return;
    var allRows = Array.prototype.slice.call(tbody.rows);
    // placeholder rows ("No data") are a single cell spanning the table — leave those tables alone
    var dataRows = allRows.filter(function (r) { return !(r.cells.length === 1 && r.cells[0].colSpan > 1); });
    if (!dataRows.length) return;
    table.dataset.enhanced = '1';

    var heads = Array.prototype.slice.call(head.rows[0].cells).map(cellText);
    var skipCols = heads.map(function (h, i) { return /^actions?$/i.test(h) ? i : -1; }).filter(function (i) { return i >= 0; });
    var size = parseInt(table.dataset.pageSize, 10) || PAGE;
    var page = 1, q = '', filterVal = '';

    var bar = document.createElement('div'); bar.className = 'dt-toolbar no-print';
    var left = document.createElement('div'); left.className = 'dt-left';
    var right = document.createElement('div'); right.className = 'dt-right';
    var search = document.createElement('input'); search.type = 'search'; search.placeholder = 'Search…'; search.setAttribute('aria-label', 'Search table');
    left.appendChild(search);

    var fcol = table.dataset.filterCol !== undefined ? parseInt(table.dataset.filterCol, 10) : -1;
    var sel = null;
    if (fcol >= 0) {
      sel = document.createElement('select'); sel.setAttribute('aria-label', 'Filter');
      var vals = {}; dataRows.forEach(function (r) { var v = cellText(r.cells[fcol]); if (v) vals[v] = 1; });
      sel.innerHTML = '<option value="">All ' + (table.dataset.filterLabel || heads[fcol] || 'values') + '</option>';
      Object.keys(vals).sort().forEach(function (v) { var o = document.createElement('option'); o.value = v; o.textContent = v; sel.appendChild(o); });
      left.appendChild(sel);
    }
    var bCsv = btn('⬇ CSV'), bXls = btn('⬇ Excel');
    right.appendChild(bCsv); right.appendChild(bXls);
    bar.appendChild(left); bar.appendChild(right);

    var pager = document.createElement('div'); pager.className = 'dt-pager no-print';
    var wrap = table.closest('.table-wrap') || table.parentNode;
    wrap.parentNode.insertBefore(bar, wrap);
    wrap.parentNode.insertBefore(pager, wrap.nextSibling);

    function btn(t) { var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-outline'; b.textContent = t; return b; }
    function matches() {
      var needle = q.toLowerCase();
      return dataRows.filter(function (r) {
        if (sel && filterVal && cellText(r.cells[fcol]) !== filterVal) return false;
        return !needle || cellText(r).toLowerCase().indexOf(needle) !== -1;
      });
    }
    function render() {
      var m = matches(), pages = Math.max(1, Math.ceil(m.length / size));
      if (page > pages) page = pages;
      var show = {}; m.slice((page - 1) * size, page * size).forEach(function (r) { show[dataRows.indexOf(r)] = 1; });
      dataRows.forEach(function (r, i) { r.style.display = show[i] ? '' : 'none'; });
      pager.innerHTML = '';
      var info = document.createElement('span');
      info.textContent = m.length ? ('Showing ' + ((page - 1) * size + 1) + '–' + Math.min(page * size, m.length) + ' of ' + m.length) : 'No matching rows';
      pager.appendChild(info);
      if (pages > 1) {
        var prev = pbtn('‹', page > 1, function () { page--; render(); }); pager.appendChild(prev);
        for (var p = 1; p <= pages; p++) (function (p) {
          if (pages > 7 && p !== 1 && p !== pages && Math.abs(p - page) > 1) { if (Math.abs(p - page) === 2) pager.appendChild(document.createTextNode('…')); return; }
          var b = pbtn(String(p), true, function () { page = p; render(); }); if (p === page) b.className = 'cur'; pager.appendChild(b);
        })(p);
        pager.appendChild(pbtn('›', page < pages, function () { page++; render(); }));
      }
    }
    function pbtn(t, on, fn) { var b = document.createElement('button'); b.type = 'button'; b.textContent = t; b.disabled = !on; b.onclick = fn; return b; }

    search.addEventListener('input', function () { q = search.value; page = 1; render(); });
    if (sel) sel.addEventListener('change', function () { filterVal = sel.value; page = 1; render(); });

    // export: current search/filter result (all pages), without the Actions column
    function exportRows() {
      var keep = heads.map(function (_, i) { return skipCols.indexOf(i) === -1; });
      var rows = [heads.filter(function (_, i) { return keep[i]; })];
      matches().forEach(function (r) {
        rows.push(Array.prototype.slice.call(r.cells).map(cellText).filter(function (_, i) { return keep[i]; }));
      });
      return rows;
    }
    function fname(ext) { return (table.dataset.exportName || 'table') + '_' + new Date().toISOString().slice(0, 10) + '.' + ext; }
    function download(name, mime, content) {
      var a = document.createElement('a');
      a.href = URL.createObjectURL(new Blob([content], { type: mime }));
      a.download = name; document.body.appendChild(a); a.click();
      setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    }
    function csvCell(v) {
      if (/^[=+\-@\t\r]/.test(v)) v = "'" + v;            // spreadsheet formula injection guard
      return '"' + v.replace(/"/g, '""') + '"';
    }
    bCsv.onclick = function () {
      download(fname('csv'), 'text/csv;charset=utf-8', '﻿' + exportRows().map(function (r) { return r.map(csvCell).join(','); }).join('\r\n'));
    };
    function esc(v) { return v.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    bXls.onclick = function () {   // HTML table with an .xls extension — opens directly in Excel
      var rows = exportRows(), html = '<html><head><meta charset="utf-8"></head><body><table border="1">' +
        rows.map(function (r, i) { var t = i ? 'td' : 'th'; return '<tr>' + r.map(function (c) { return '<' + t + '>' + esc(c) + '</' + t + '>'; }).join('') + '</tr>'; }).join('') +
        '</table></body></html>';
      download(fname('xls'), 'application/vnd.ms-excel;charset=utf-8', html);
    };
    render();
  }

  document.addEventListener('DOMContentLoaded', function () {
    Array.prototype.forEach.call(document.querySelectorAll('.table-wrap table'), enhance);
  });
})();
