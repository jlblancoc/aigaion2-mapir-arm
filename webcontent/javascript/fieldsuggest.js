// Suggestions for the fields of the publication form (journal, booktitle, publisher... and keywords) from the
// values already stored (publications/fieldvalues), most used first. When a value is written like a stored
// one but not quite ("The Journal of X (JX)" / "Journal of X"), the most used spelling is offered. Other inputs
// say which field they take values from with data-suggest (the keywords of the import review).
(function () {
  'use strict';

  var script = document.currentScript;
  var FIELDS = ['journal', 'booktitle', 'publisher', 'series', 'school', 'institution', 'location', 'address',
    'organization', 'howpublished', 'keywords'];
  var MAX = 8;
  var cache = {};

  function fold(text) {
    return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  }

  // Two spellings with the same key are the same name: case, accents, punctuation, "&", a leading "The"
  // and an abbreviation in parentheses do not matter
  function key(text) {
    return fold(text).replace(/\([^)]*\)/g, ' ').replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, ' ').trim()
      .replace(/^the /, '');
  }

  function values(field) {
    if (!cache[field]) {
      cache[field] = fetch(script.dataset.url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'field=' + encodeURIComponent(field),
        credentials: 'same-origin'
      }).then(function (r) { return r.ok ? r.json() : []; }).catch(function () { return []; })
        .then(function (list) {
          for (var i = 0; i < list.length; i++) {
            list[i].push(fold(list[i][0]), key(list[i][0]));
          }
          return list;
        });
    }
    return cache[field];
  }

  function attach(input, field, text) {
    var multi = (field === 'keywords');
    var holder = input.parentNode;
    holder.classList.add('fieldsuggest_holder');
    var box = document.createElement('div');
    box.className = 'fieldsuggest';
    box.setAttribute('role', 'listbox');
    box.id = 'fieldsuggest_' + field;
    box.hidden = true;
    holder.appendChild(box);
    var hint = document.createElement('div');
    hint.className = 'fieldsuggest_hint';
    hint.hidden = true;
    holder.appendChild(hint);
    input.setAttribute('aria-controls', box.id);
    input.setAttribute('aria-autocomplete', 'list');
    var active = -1;
    var shown = [];

    function current() {
      if (!multi) {
        return input.value;
      }
      var parts = input.value.split(',');
      return parts[parts.length - 1];
    }

    function choose(value) {
      if (multi) {
        var parts = input.value.split(',');
        parts[parts.length - 1] = (parts.length > 1 ? ' ' : '') + value;
        input.value = parts.join(',') + ', ';
      } else {
        input.value = value;
        input.dispatchEvent(new Event('change', { bubbles: true }));
      }
      close();
      hint.hidden = true;
      input.focus();
    }

    function close() {
      box.hidden = true;
      active = -1;
      input.removeAttribute('aria-activedescendant');
    }

    function highlight(i) {
      var items = box.querySelectorAll('[role=option]');
      for (var j = 0; j < items.length; j++) {
        items[j].classList.toggle('active', j === i);
      }
      active = i;
      if (i >= 0) {
        input.setAttribute('aria-activedescendant', items[i].id);
      }
    }

    function render() {
      var typed = fold(current().trim());
      if (typed.length < 2) {
        close();
        return;
      }
      var words = typed.split(/\s+/);
      values(field).then(function (list) {
        shown = [];
        for (var i = 0; i < list.length && shown.length < MAX; i++) {
          var ok = list[i][2] !== typed;
          for (var w = 0; ok && w < words.length; w++) {
            ok = list[i][2].indexOf(words[w]) >= 0;
          }
          if (ok) {
            shown.push(list[i]);
          }
        }
        box.textContent = '';
        for (var k = 0; k < shown.length; k++) {
          var item = document.createElement('div');
          item.setAttribute('role', 'option');
          item.id = box.id + '_' + k;
          var name = document.createElement('span');
          name.textContent = shown[k][0];
          var n = document.createElement('span');
          n.className = 'fieldsuggest_count';
          n.textContent = shown[k][1];
          item.appendChild(name);
          item.appendChild(n);
          (function (value) {
            item.addEventListener('mousedown', function (ev) {
              ev.preventDefault();
              choose(value);
            });
          })(shown[k][0]);
          box.appendChild(item);
        }
        box.hidden = (shown.length === 0);
        active = -1;
      });
    }

    // After leaving the field: offer the most used spelling of what was written
    function checkSpelling() {
      hint.hidden = true;
      var value = input.value.trim();
      if (multi || value === '') {
        return;
      }
      values(field).then(function (list) {
        var k = key(value);
        for (var i = 0; i < list.length; i++) {
          if (list[i][3] === k) {
            if (list[i][0] !== value) {
              hint.textContent = text.usually + ' ';
              var use = document.createElement('button');
              use.type = 'button';
              use.className = 'link';
              use.textContent = list[i][0];
              use.addEventListener('click', function () { choose(list[i][0]); });
              hint.appendChild(use);
              hint.appendChild(document.createTextNode(' (' + (list[i][1] === 1 ? text.one : text.times.replace('%d', list[i][1])) + ')'));
              hint.hidden = false;
            }
            return;
          }
        }
      });
    }

    var timer = null;
    input.setAttribute('autocomplete', 'off');
    input.addEventListener('focus', function () { values(field); });
    input.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(render, 100);
    });
    input.addEventListener('keydown', function (ev) {
      if (box.hidden) {
        return;
      }
      if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
        ev.preventDefault();
        var n = shown.length;
        highlight(ev.key === 'ArrowDown' ? (active + 1) % n : (active <= 0 ? n - 1 : active - 1));
      } else if (ev.key === 'Enter' && active >= 0) {
        ev.preventDefault();
        choose(shown[active][0]);
      } else if (ev.key === 'Escape') {
        close();
      }
    });
    input.addEventListener('blur', function () {
      close();
      checkSpelling();
    });
  }

  function init() {
    var text = JSON.parse(script.dataset.text);
    for (var i = 0; i < FIELDS.length; i++) {
      var input = document.getElementById(FIELDS[i]);
      if (input && input.tagName === 'INPUT') {
        attach(input, FIELDS[i], text);
      }
    }
    var marked = document.querySelectorAll('input[data-suggest]');
    for (var j = 0; j < marked.length; j++) {
      attach(marked[j], marked[j].dataset.suggest, text);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
