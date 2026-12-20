// Filter bar of the publication lists (views/publications/listfilter.php). It hides the rows of the page
// that do not match, and the section headers left empty, and redraws the charts of the page (publications per
// year and type, quartiles) for the rows shown. The filter is kept in the address (#q=...&type=...), so that it
// survives going back and can be shared; compact rows are remembered by the browser. A list split in pages
// holds only the rows of its page: there, a filter goes to the page with the whole list (data-all).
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
    var allUrl = form.dataset.all || '';
    var paged = allUrl !== '';
    var fields = ['q', 'type', 'last', 'from', 'to', 'att', 'doi'];
    var thisYear = new Date().getFullYear();

    function value(name) {
      var f = form.elements[name];
      return f.type === 'checkbox' ? (f.checked ? '1' : '') : f.value.trim();
    }

    function state() {
      var s = new URLSearchParams();
      fields.forEach(function (name) {
        if (value(name) !== '') {
          s.set(name, value(name));
        }
      });
      return s.toString();
    }

    function apply() {
      var hash = state();
      if (paged && hash !== '') {
        if (document.activeElement === form.elements.q) {
          try {
            sessionStorage.setItem('aigaion.filterFocus', '1');
          } catch (e) { /* storage may be disabled */ }
        }
        location.href = allUrl + '#' + hash;
        return;
      }
      var words = fold(value('q')).split(/\s+/).filter(Boolean);
      var type = value('type');
      var last = parseInt(value('last'), 10) || 0;
      var from = last ? thisYear - last + 1 : (parseInt(value('from'), 10) || 0);
      var to = last ? 9999 : (parseInt(value('to'), 10) || 9999);
      var att = value('att');
      var doi = value('doi');
      var shown = 0;
      var shownRows = [];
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
          shownRows.push(row);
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
      if (!paged) {
        charts(shownRows);
      }
      var active = hash !== '';
      count.textContent = (active ? text.some.replace('%d', shown).replace('%d', rows.length)
        : text.count.replace('%d', rows.length)) + (paged ? ' ' + text.page : '');
      clear.hidden = !active;
      if (location.hash.slice(1) !== hash) {
        history.replaceState(null, '', hash ? '#' + hash : location.pathname + location.search);
      }
    }

    // The charts above the list (views/publications/yearstats.php and rankingstats.php)
    function charts(shown) {
      var years = document.querySelector('.card.yearstats');
      if (years) {
        var byYear = {};
        var byType = {};
        shown.forEach(function (row) {
          var y = parseInt(row.dataset.year, 10) || 0;
          if (y > 0) {
            byYear[y] = (byYear[y] || 0) + 1;
          }
          byType[row.dataset.type] = (byType[row.dataset.type] || 0) + 1;
        });
        var list = Object.keys(byYear).map(Number);
        var columns = years.querySelector('.year_columns');
        var axis = years.querySelector('.year_axis');
        var chips = years.querySelector('.type_counts');
        columns.textContent = '';
        axis.textContent = '';
        chips.textContent = '';
        if (list.length > 0) {
          var first = Math.min.apply(null, list);
          var lastYear = Math.max.apply(null, list);
          var max = Math.max.apply(null, list.map(function (y) { return byYear[y]; }));
          for (var y = first; y <= lastYear; y++) {
            var col = document.createElement('div');
            col.className = 'year_col';
            col.title = y + ': ' + (byYear[y] || 0);
            var bar = document.createElement('span');
            bar.className = 'year_bar';
            bar.style.height = Math.round(100 * (byYear[y] || 0) / max) + '%';
            col.appendChild(bar);
            columns.appendChild(col);
          }
          [first, lastYear].forEach(function (y) {
            var span = document.createElement('span');
            span.textContent = y;
            axis.appendChild(span);
          });
        }
        var names = JSON.parse(years.dataset.names || '{}');
        Object.keys(byType).sort(function (a, b) { return byType[b] - byType[a]; }).forEach(function (type) {
          var chip = document.createElement('span');
          chip.className = 'chip';
          chip.textContent = (names[type] || type) + ' ';
          var n = document.createElement('b');
          n.textContent = byType[type];
          chip.appendChild(n);
          chips.appendChild(chip);
        });
      }
      var ranking = document.querySelector('.card.rankingstats');
      if (ranking) {
        var articles = 0;
        var counts = { q: [0, 0, 0, 0], t: [0, 0, 0] };
        shown.forEach(function (row) {
          if (row.dataset.type === 'Article') {
            articles++;
            if (row.dataset.q) {
              counts.q[row.dataset.q - 1]++;
              counts.t[row.dataset.t - 1]++;
            }
          }
        });
        ranking.querySelector('.card_hint').textContent = ranking.dataset.hint.replace('%d', articles);
        var groups = ranking.querySelectorAll('.rank_group');
        ['q', 't'].forEach(function (letter, g) {
          // A plain sum: Prototype 1.5, loaded by some pages, replaces Array.prototype.reduce
          var known = 0;
          counts[letter].forEach(function (n) { known += n; });
          var values = counts[letter].concat([articles - known]);
          var max = Math.max.apply(null, values);
          var rowsOf = groups[g].querySelectorAll('.rank_row');
          for (var i = 0; i < rowsOf.length; i++) {
            var pct = articles > 0 ? Math.round(100 * values[i] / articles) : 0;
            // The longest bar of the group fills its track; the text gives the share of the articles
            rowsOf[i].querySelector('.rank_fill').style.width = (max > 0 ? Math.round(100 * values[i] / max) : 0) + '%';
            rowsOf[i].querySelector('.rank_n').textContent = values[i];
            rowsOf[i].querySelector('.rank_pct').textContent = pct + '%';
            rowsOf[i].title = rowsOf[i].querySelector('.rank_label').textContent + ': ' + values[i] + ' (' + pct + '%)';
          }
        });
      }
    }

    function compact() {
      list.classList.toggle('compact', form.elements.compact.checked);
      try {
        localStorage.setItem('aigaion.compactList', form.elements.compact.checked ? '1' : '');
      } catch (e) { /* storage may be disabled */ }
    }

    // The filter comes from the address, and not from the values the browser restores when going back
    function restore() {
      var saved = new URLSearchParams(location.hash.indexOf('=') > 0 ? location.hash.slice(1) : '');
      fields.forEach(function (name) {
        var f = form.elements[name];
        if (f.type === 'checkbox') {
          f.checked = saved.has(name);
        } else {
          f.value = saved.has(name) ? saved.get(name) : '';
        }
      });
    }
    restore();
    window.addEventListener('pageshow', function (ev) {
      if (ev.persisted) {
        restore();
        apply();
      }
    });
    try {
      if (sessionStorage.getItem('aigaion.filterFocus')) {
        sessionStorage.removeItem('aigaion.filterFocus');
        form.elements.q.focus();
        form.elements.q.setSelectionRange(form.elements.q.value.length, form.elements.q.value.length);
      }
    } catch (e) { /* storage may be disabled */ }
    try {
      form.elements.compact.checked = localStorage.getItem('aigaion.compactList') === '1';
    } catch (e) { /* storage may be disabled */ }

    var timer = null;
    form.elements.q.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(apply, paged ? 700 : 120);
    });
    form.addEventListener('change', function (ev) {
      if (ev.target.name === 'order') {
        location.href = ev.target.dataset.prefix + '/' + ev.target.value + (form.dataset.page ? '/' + form.dataset.page : '')
          + location.hash;
      } else if (ev.target.name === 'compact') {
        compact();
      } else if (ev.target.name !== 'q') {
        // The last years and a range of years exclude each other
        if (ev.target.name === 'last') {
          form.elements.from.value = '';
          form.elements.to.value = '';
        } else if (ev.target.name === 'from' || ev.target.name === 'to') {
          form.elements.last.value = '';
        }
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
