// Adding members in the form of a research group (views/researchgroups/edit.php): authors are found with
// search/suggest, and the chosen ones are posted as a list of ids.
(function () {
  'use strict';

  function init() {
    var box = document.getElementById('add_members_box');
    if (!box) {
      return;
    }
    var input = document.getElementById('member_search');
    var list = document.getElementById('member_suggestions');
    var chosen = document.getElementById('members_to_add');
    var field = document.getElementById('add_members');
    var ids = [];
    var timer = null;
    var asked = 0;

    function add(author) {
      if (ids.indexOf(author.id) >= 0) {
        return;
      }
      ids.push(author.id);
      field.value = ids.join(',');
      var li = document.createElement('li');
      li.textContent = author.name + ' ';
      var remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'link';
      remove.textContent = '\u00d7';
      remove.setAttribute('aria-label', 'Remove ' + author.name);
      remove.addEventListener('click', function () {
        ids.splice(ids.indexOf(author.id), 1);
        field.value = ids.join(',');
        li.remove();
      });
      li.appendChild(remove);
      chosen.appendChild(li);
    }

    function search() {
      var q = input.value.trim();
      if (q.length < 2) {
        list.hidden = true;
        return;
      }
      var mine = ++asked;
      var data = new URLSearchParams();
      data.set('q', q);
      fetch(box.dataset.url, { method: 'POST', body: data, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (result) {
          if (mine !== asked) {
            return;
          }
          list.innerHTML = '';
          result.authors.forEach(function (author) {
            var li = document.createElement('li');
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = author.name;
            var info = document.createElement('span');
            info.className = 'muted';
            info.textContent = ' ' + author.info;
            b.appendChild(info);
            b.addEventListener('click', function () {
              add(author);
              input.value = '';
              list.hidden = true;
              input.focus();
            });
            li.appendChild(b);
            list.appendChild(li);
          });
          list.hidden = result.authors.length === 0;
        });
    }

    input.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(search, 150);
    });
    input.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter') {
        ev.preventDefault();
        var first = list.querySelector('button');
        if (first && !list.hidden) {
          first.click();
        }
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
