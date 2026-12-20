// Filter bar of the publication lists (views/publications/listfilter.php). It hides the rows of the page
// that do not match, and the section headers left empty. The filter is kept in the address (#q=...&type=...),
// so that it survives going back and can be shared; compact rows are remembered by the browser.
(function () {
  'use strict';

  function fold(text) {
    return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  }

  function init() {
    var form = document.getElementById('listfilter');
    if (!form) {
      return;
    }
    var list = form.closest('.publication_list') || document;
    var rows = Array.prototype.slice.call(list.querySelectorAll('.publication_summary'));
    var texts = rows.map(function (row) { return fold(row.textContent.replace(/\s+/g, ' ')); });
    var headers = Array.prototype.slice.call(list.querySelectorAll('.publication_list > .header')).slice(1);
    var text = JSON.parse(form.dataset.text);
    var count = form.querySelector('.listfilter_count');
    var clear = form.elements.clear;
    var paged = !!list.querySelector('.aligncenter a');
    var fields = ['q', 'type', 'from', 'to', 'att', 'doi'];

    function value(name) {
      var f = form.elements[name];
      return f.type === 'checkbox' ? (f.checked ? '1' : '') : f.value.trim();
    }

    function apply() {
      var words = fold(value('q')).split(/\s+/).filter(Boolean);
      var type = value('type');
      var from = parseInt(value('from'), 10) || 0;
      var to = parseInt(value('to'), 10) || 9999;
      var att = value('att');
      var doi = value('doi');
      var shown = 0;
      rows.forEach(function (row, i) {
        var year = parseInt(row.dataset.year, 10) || 0;
        var ok = (!type || row.dataset.type === type)
          && (year >= from && year <= to || (!from && to === 9999))
          && (!att || row.dataset.att === '1')
          && (!doi || row.dataset.doi === '1')
          && words.every(function (w) { return texts[i].indexOf(w) >= 0; });
        row.hidden = !ok;
        if (ok) {
          row.classList.toggle('even', shown % 2 === 1);
          row.classList.toggle('odd', shown % 2 === 0);
          shown++;
        }
      });
      // A section header stays when a row up to the next header of its level (or above) is shown
      headers.forEach(function (header) {
        var visible = false;
        var sub = header.classList.contains('sub');
        for (var n = header.nextElementSibling;
          n && !(n.classList.contains('header') && (sub || !n.classList.contains('sub'))); n = n.nextElementSibling) {
          if (n.classList.contains('publication_summary') && !n.hidden) {
            visible = true;
            break;
          }
        }
        header.hidden = !visible;
      });
      var active = fields.some(function (name) { return value(name) !== ''; });
      count.textContent = (active ? text.some.replace('%d', shown).replace('%d', rows.length)
        : text.count.replace('%d', rows.length)) + (paged ? ' ' + text.page : '');
      clear.hidden = !active;
      var state = new URLSearchParams();
      fields.forEach(function (name) {
        if (value(name) !== '') {
          state.set(name, value(name));
        }
      });
      var hash = state.toString();
      if (location.hash.slice(1) !== hash) {
        history.replaceState(null, '', hash ? '#' + hash : location.pathname + location.search);
      }
    }

    function compact() {
      list.classList.toggle('compact', form.elements.compact.checked);
      try {
        localStorage.setItem('aigaion.compactList', form.elements.compact.checked ? '1' : '');
      } catch (e) { /* storage may be disabled */ }
    }

    // Restore the filter from the address
    if (location.hash.length > 1 && location.hash.indexOf('=') > 0) {
      var state = new URLSearchParams(location.hash.slice(1));
      fields.forEach(function (name) {
        var f = form.elements[name];
        if (state.has(name)) {
          if (f.type === 'checkbox') {
            f.checked = true;
          } else {
            f.value = state.get(name);
          }
        }
      });
    }
    try {
      form.elements.compact.checked = localStorage.getItem('aigaion.compactList') === '1';
    } catch (e) { /* storage may be disabled */ }

    var timer = null;
    form.elements.q.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(apply, 120);
    });
    form.addEventListener('change', function (ev) {
      if (ev.target.name === 'order') {
        location.href = ev.target.dataset.prefix + '/' + ev.target.value + location.hash;
      } else if (ev.target.name === 'compact') {
        compact();
      } else if (ev.target.name !== 'q') {
        apply();
      }
    });
    clear.addEventListener('click', function () {
      fields.forEach(function (name) {
        var f = form.elements[name];
        if (f.type === 'checkbox') {
          f.checked = false;
        } else {
          f.value = '';
        }
      });
      apply();
      form.elements.q.focus();
    });
    compact();
    apply();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
