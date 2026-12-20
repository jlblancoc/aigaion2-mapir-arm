// Export menu of the publication lists (views/publications/listexport.php): when the filter bar hides
// rows, only the rows shown are exported, in their order.
(function () {
  function init() {
    Array.prototype.forEach.call(document.querySelectorAll('form.listexport_form'), function (form) {
      var all = form.elements.pub_ids.value;
      form.addEventListener('submit', function () {
        var rows = Array.prototype.slice.call(document.querySelectorAll('.publication_summary'));
        var ids = [];
        rows.forEach(function (row) {
          if (!row.hidden) {
            ids.push(row.id.replace(/\D+/g, ''));
          }
        });
        form.elements.pub_ids.value = (ids.length < rows.length) ? ids.join(',') : all;
      });
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
