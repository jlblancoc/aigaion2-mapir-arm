// The publication form (views/publications/edit.php): shows the fields of the chosen type without reloading,
// marks the required ones, and checks the title, year, pages and DOI while typing. Every field stays in the
// form, as before, so changing the type loses nothing. Plain loops: the form also loads Prototype 1.5.
(function () {
  'use strict';

  var script = document.currentScript;

  function init() {
    var type = document.getElementById('pub_type');
    if (!type) {
      return;
    }
    var form = type.form;
    var text = JSON.parse(script.dataset.text);
    var showAll = document.getElementById('showallfields');
    var rows = form.querySelectorAll('tr.field_row[data-classes]');
    var KINDS = ['field_required', 'field_optional', 'field_conditional', 'field_hidden', 'field_nonstandard'];

    function hasValue(row) {
      var inputs = row.querySelectorAll('input[type=text], input:not([type]), textarea, select');
      for (var i = 0; i < inputs.length; i++) {
        if (inputs[i].value.trim() !== '') {
          return true;
        }
      }
      return false;
    }

    function apply() {
      for (var i = 0; i < rows.length; i++) {
        var row = rows[i];
        var cls = JSON.parse(row.dataset.classes)[type.value] || 'hidden';
        if (cls === 'hidden' && hasValue(row)) {
          cls = 'nonstandard';
        }
        for (var k = 0; k < KINDS.length; k++) {
          row.classList.remove(KINDS[k]);
        }
        row.classList.add('field_' + cls);
        row.hidden = (cls === 'hidden' && !showAll.checked);
        var inputs = row.querySelectorAll('.field_value > input, .field_value > textarea, .userfields_table input');
        for (var j = 0; j < inputs.length; j++) {
          inputs[j].className = (cls === 'hidden') ? 'nonstandard' : cls;
        }
      }
      // A section without visible fields is hidden too
      var sections = form.querySelectorAll('tbody.form_section');
      for (var s = 0; s < sections.length; s++) {
        var own = sections[s].querySelectorAll('tr.field_row[data-classes]');
        if (own.length === 0) {
          continue;
        }
        var visible = false;
        for (var r = 0; r < own.length; r++) {
          visible = visible || !own[r].hidden;
        }
        sections[s].hidden = !visible;
      }
      validateAll();
    }

    // Checks of single values; each returns a message or ''
    var checks = {
      title: function (v) { return v === '' ? text.title : ''; },
      year: function (v) { return (v !== '' && !/^[0-9]{4}$/.test(v)) ? text.year : ''; },
      pages: function (v) {
        return (v !== '' && !/^[A-Za-z]?[0-9]+[A-Za-z]?(\s*(-{1,2}|\u2013)\s*[A-Za-z]?[0-9]+[A-Za-z]?)?$/.test(v)) ? text.pages : '';
      },
      doi: function (v) { return (v !== '' && !/^10\.[0-9]{4,9}\/\S+$/.test(v)) ? text.doi : ''; }
    };

    function message(input, msg) {
      var cell = input.closest('td');
      var box = cell.querySelector('.field_msg');
      if (!box) {
        box = document.createElement('div');
        box.className = 'field_msg';
        cell.appendChild(box);
      }
      box.textContent = msg;
      box.hidden = (msg === '');
      input.classList.toggle('invalid', msg !== '');
    }

    function validate(name) {
      var input = form.elements[name];
      if (!input || input.disabled) {
        return '';
      }
      // A pasted DOI address becomes the plain DOI
      if (name === 'doi') {
        var plain = input.value.trim().replace(/^(https?:\/\/(dx\.)?doi\.org\/|doi:\s*)/i, '');
        if (plain !== input.value.trim()) {
          input.value = plain;
        }
      }
      var row = input.closest('tr');
      var msg = checks[name](input.value.trim());
      if (msg === '' && row && row.classList.contains('field_required') && input.value.trim() === '' && name !== 'title') {
        msg = text.required;
      }
      message(input, msg);
      return msg;
    }

    function validateAll() {
      for (var name in checks) {
        if (Object.prototype.hasOwnProperty.call(checks, name) && form.elements[name] && form.elements[name].value !== '') {
          validate(name);
        }
      }
    }

    for (var name in checks) {
      if (Object.prototype.hasOwnProperty.call(checks, name) && form.elements[name]) {
        (function (n) {
          form.elements[n].addEventListener('change', function () { validate(n); });
          form.elements[n].addEventListener('input', function () {
            if (form.elements[n].classList.contains('invalid')) {
              validate(n);
            }
          });
        })(name);
      }
    }

    type.addEventListener('change', apply);
    showAll.addEventListener('change', apply);

    // Saving without a title is refused here; the other checks only warn
    var submit = window.submitPublicationForm;
    window.submitPublicationForm = function (formname) {
      if (validate('title') !== '') {
        form.elements.title.focus();
        return;
      }
      submit(formname);
    };
    apply();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
