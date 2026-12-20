// Suggestions under the search box of the header (views/header.php): while typing, the first matching
// authors, publications and topics (search/suggest), grouped. Arrow keys move through them, Enter opens
// one, Escape closes the list. Enter without a chosen suggestion runs the full search as before.
(function () {
  'use strict';

  function init() {
    var form = document.querySelector('#quicksearch form');
    if (!form || !form.dataset.suggest) {
      return;
    }
    var input = form.querySelector('input[name=searchstring]');
    var box = document.createElement('div');
    box.id = 'quicksearch_results';
    box.setAttribute('role', 'listbox');
    box.hidden = true;
    form.appendChild(box);
    input.setAttribute('aria-controls', box.id);
    input.setAttribute('aria-expanded', 'false');
    var text = JSON.parse(form.dataset.text || '{}');
    var timer = null;
    var last = '';
    var active = -1;

    function links() {
      return Array.prototype.slice.call(box.querySelectorAll('a'));
    }

    function close() {
      box.hidden = true;
      input.setAttribute('aria-expanded', 'false');
      active = -1;
    }

    function highlight(i) {
      var all = links();
      all.forEach(function (a, k) {
        a.classList.toggle('active', k === i);
        a.setAttribute('aria-selected', k === i ? 'true' : 'false');
      });
      active = i;
      if (i >= 0 && all[i]) {
        all[i].scrollIntoView({block: 'nearest'});
      }
    }

    function item(href, main, detail) {
      var a = document.createElement('a');
      a.href = href;
      a.setAttribute('role', 'option');
      var m = document.createElement('span');
      m.className = 'qs_main';
      m.textContent = main;
      a.appendChild(m);
      if (detail) {
        var d = document.createElement('span');
        d.className = 'qs_detail';
        d.textContent = detail;
        a.appendChild(d);
      }
      return a;
    }

    function group(title, items) {
      if (items.length === 0) {
        return;
      }
      var h = document.createElement('div');
      h.className = 'qs_group';
      h.textContent = title;
      box.appendChild(h);
      items.forEach(function (a) { box.appendChild(a); });
    }

    function show(query, data) {
      box.textContent = '';
      var base = form.dataset.base;
      group(text.authors, data.authors.map(function (r) {
        return item(base + 'authors/show/' + r.id, r.name, r.info);
      }));
      group(text.publications, data.publications.map(function (r) {
        return item(base + 'publications/show/' + r.id, r.title, [r.authors, r.year].filter(Boolean).join(' \u00b7 '));
      }));
      group(text.topics, data.topics.map(function (r) {
        return item(base + 'topics/single/' + r.id, r.name, '');
      }));
      if (box.childNodes.length === 0) {
        var none = document.createElement('div');
        none.className = 'qs_none';
        none.textContent = text.none;
        box.appendChild(none);
      }
      var all = document.createElement('button');
      all.type = 'submit';
      all.className = 'qs_all';
      all.textContent = text.all.replace('%s', query);
      box.appendChild(all);
      box.hidden = false;
      input.setAttribute('aria-expanded', 'true');
      active = -1;
    }

    function fetchNow() {
      var query = input.value.trim();
      if (query.length < 2) {
        last = query;
        close();
        return;
      }
      if (query === last && !box.hidden) {
        return;
      }
      last = query;
      var body = new URLSearchParams();
      body.append('q', query);
      fetch(form.dataset.suggest, {method: 'POST', body: body, credentials: 'same-origin'})
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (data && input.value.trim() === query) {
            show(query, data);
          }
        })
        .catch(function () { /* the full search still works */ });
    }

    input.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(fetchNow, 180);
    });
    input.addEventListener('focus', function () {
      if (box.childNodes.length > 0 && input.value.trim() === last && last.length >= 2) {
        box.hidden = false;
        input.setAttribute('aria-expanded', 'true');
      }
    });
    input.addEventListener('keydown', function (e) {
      var all = links();
      if (e.key === 'ArrowDown' && !box.hidden) {
        e.preventDefault();
        highlight(Math.min(active + 1, all.length - 1));
      } else if (e.key === 'ArrowUp' && !box.hidden) {
        e.preventDefault();
        highlight(Math.max(active - 1, -1));
      } else if (e.key === 'Enter' && active >= 0 && all[active]) {
        e.preventDefault();
        window.location = all[active].href;
      } else if (e.key === 'Escape') {
        close();
      }
    });
    document.addEventListener('click', function (e) {
      if (!form.contains(e.target)) {
        close();
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
