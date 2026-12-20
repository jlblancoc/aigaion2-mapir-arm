// Journal ranking in the publication form: shows the quartile and tercile that the rank_* userfields give
// as they are typed, and offers to copy the ranking stored with another article of the same journal
// (publications/rankingfor), of the same year or else the closest one.
(function () {
  'use strict';

  var script = document.currentScript;
  var NAMES = ['rank_indexname', 'rank_pos_in_category', 'rank_num_in_category', 'rank_cat_name', 'impact_factor'];

  function init() {
    var pos = document.getElementById('userfields_rank_pos_in_category');
    var type = document.querySelector('select[name=pub_type]');
    if (!pos || !type) {
      return;
    }
    var text = JSON.parse(script.dataset.text);
    var form = pos.form;
    var field = function (name) { return document.getElementById('userfields_' + name); };
    var box = document.createElement('div');
    box.className = 'rankinghelper';
    box.setAttribute('aria-live', 'polite');
    var live = document.createElement('div');
    live.className = 'ranking_live';
    var offer = document.createElement('div');
    offer.className = 'ranking_offer';
    offer.hidden = true;
    box.appendChild(live);
    box.appendChild(offer);
    var table = pos.closest('table');
    table.parentNode.insertBefore(box, table.nextSibling);

    function showLive() {
      var p = parseInt(field('rank_pos_in_category').value, 10);
      var n = parseInt(field('rank_num_in_category').value, 10);
      live.textContent = '';
      if (!(p >= 1 && n >= 1 && p <= n)) {
        live.textContent = (field('rank_pos_in_category').value + field('rank_num_in_category').value).trim() !== ''
          ? text.invalid : text.none;
        live.classList.toggle('invalid', live.textContent === text.invalid);
        return;
      }
      live.classList.remove('invalid');
      var q = Math.ceil(4 * p / n);
      var t = Math.ceil(3 * p / n);
      var badge = document.createElement('span');
      badge.className = 'rank_badge rank_q' + q;
      badge.textContent = 'Q' + q + ' \u00b7 T' + t;
      live.appendChild(badge);
      live.appendChild(document.createTextNode(' ' + text.position.replace('%d', p).replace('%d', n)
        + (field('rank_cat_name').value.trim() ? ' ' + text.incat.replace('%s', field('rank_cat_name').value.trim()) : '')));
    }

    var asked = '';
    function lookup() {
      var journal = form.elements.journal ? form.elements.journal.value.trim() : '';
      var year = form.elements.year ? form.elements.year.value.trim() : '';
      var question = journal + '|' + year;
      if (journal === '' || question === asked) {
        return;
      }
      asked = question;
      var body = new URLSearchParams();
      body.set('journal', journal);
      body.set('year', year);
      body.set('pub_id', form.elements.pub_id ? form.elements.pub_id.value : '');
      fetch(script.dataset.url, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .catch(function () { return null; })
        .then(function (found) {
          if (question !== asked) {
            return;  // an answer to an older question
          }
          offer.textContent = '';
          offer.hidden = true;
          if (!found) {
            return;
          }
          var same = true;
          for (var i = 0; i < NAMES.length; i++) {
            if (field(NAMES[i]) && field(NAMES[i]).value.trim() !== found.fields[NAMES[i]]) {
              same = false;
            }
          }
          if (same) {
            return;
          }
          var f = found.fields;
          var desc = f.rank_pos_in_category + '/' + f.rank_num_in_category
            + (f.rank_cat_name ? ' ' + text.incat.replace('%s', f.rank_cat_name) : '')
            + (f.impact_factor ? ', IF ' + f.impact_factor : '');
          offer.appendChild(document.createTextNode(
            (String(found.year) === year ? text.found : text.foundother.replace('%s', found.year)) + ' ' + desc + ' '));
          var copy = document.createElement('button');
          copy.type = 'button';
          copy.className = 'secondary';
          copy.textContent = text.copy;
          copy.addEventListener('click', function () {
            for (var i = 0; i < NAMES.length; i++) {
              if (field(NAMES[i])) {
                field(NAMES[i]).value = found.fields[NAMES[i]];
              }
            }
            offer.hidden = true;
            showLive();
          });
          offer.appendChild(copy);
          offer.hidden = false;
        });
    }

    for (var i = 0; i < NAMES.length; i++) {
      if (field(NAMES[i])) {
        field(NAMES[i]).addEventListener('input', showLive);
      }
    }
    var watched = ['journal', 'year'];
    for (var j = 0; j < watched.length; j++) {
      if (form.elements[watched[j]]) {
        form.elements[watched[j]].addEventListener('change', lookup);
      }
    }
    // Only articles have a journal ranking
    function byType() {
      box.hidden = (type.value !== 'Article');
      if (!box.hidden) {
        lookup();
      }
    }
    type.addEventListener('change', byType);
    showLive();
    byType();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
