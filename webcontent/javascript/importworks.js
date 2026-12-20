// The list of works to import from OpenAlex (views/import/works.php): quick selections and the count.
(function () {
  function setup() {
    var form = document.getElementById('works_form');
    if (!form) {
      return;
    }
    var boxes = Array.prototype.slice.call(form.querySelectorAll("input[name='work[]']"));
    var counter = form.querySelector('.works_count');
    var submit = form.querySelector("button[type='submit']");
    function update() {
      var n = 0;
      boxes.forEach(function (box) {
        if (box.checked) {
          n++;
        }
      });
      counter.textContent = n + ' / ' + boxes.length;
      submit.disabled = (n == 0);
    }
    Array.prototype.forEach.call(form.querySelectorAll('[data-select]'), function (button) {
      button.addEventListener('click', function () {
        var what = button.getAttribute('data-select');
        boxes.forEach(function (box) {
          box.checked = (what == 'all') || (what == 'new' && box.closest('tr').getAttribute('data-status') == 'new');
        });
        update();
      });
    });
    form.addEventListener('change', update);
    update();
  }
  if (document.readyState == 'loading') {
    document.addEventListener('DOMContentLoaded', setup);
  } else {
    setup();
  }
})();
