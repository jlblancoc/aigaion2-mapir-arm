// "Embed this list" (views/publications/embedbuilder.php): builds the export URL from the choices, with the
// HTML of an iframe, copy buttons and a preview. The URL segments are those of the export controller:
//   byauthor_tabbed|bytopic_tabbed|bygroup_tabbed/<id>/<withlinks>/<css>/<filtertype>/<list_type>/<maxyearsfromnow>[/year]
//   (the order chooses the tab shown first; 'type' is the default and is left out of the URL)
//   byauthor|bytopic|bygroup/<id>/<withlinks>/<css>/<filtertype>/<view>/<orderby>/<maxyearsfromnow>
//   summary/author|topic|group/<id>/<parts>/<maxyearsfromnow>/<accent>
(function () {
  'use strict';

  function init() {
    var box = document.getElementById('embedbuilder');
    if (!box) {
      return;
    }
    var field = function (name) { return box.querySelector('[name=' + name + ']'); };
    var url = document.getElementById('embed_url');
    var html = document.getElementById('embed_html');
    var open = document.getElementById('embed_open');
    var preview = box.querySelector('.embed_preview');
    var frame = preview.querySelector('iframe');

    var listFields = ['embed_layout', 'embed_order', 'embed_type', 'embed_css', 'embed_links'];
    var defaultAccent = field('embed_accent').defaultValue;

    function build() {
      var what = field('embed_what').value;
      var summary = (what !== 'list');
      listFields.forEach(function (name) { field(name).disabled = summary; });
      field('embed_accent').disabled = !summary;
      if (summary) {
        var accent = field('embed_accent').value.toLowerCase();
        return box.dataset.base + 'summary/' + box.dataset.kind + '/' + box.dataset.id + '/' + what + '/'
          + field('embed_years').value + '/' + (accent === defaultAccent ? 'default' : accent.replace('#', ''));
      }
      var layout = field('embed_layout').value;
      var links = field('embed_links').checked ? '1' : '0';
      var css = field('embed_css').value;
      var type = field('embed_type').value;
      var years = field('embed_years').value;
      var order = field('embed_order').value;
      if (layout === 'tabbed') {
        return box.dataset.base + 'by' + box.dataset.kind + '_tabbed/' + box.dataset.id + '/' + links + '/' + css + '/' + type
          + '/mapir_formatted_image_list/' + (years === 'none' ? '50' : years) + (order === 'year' ? '/year' : '');
      }
      return box.dataset.base + 'by' + box.dataset.kind + '/' + box.dataset.id + '/' + links + '/' + css + '/' + type
        + '/' + layout + '/' + order + '/' + years;
    }

    function update() {
      var u = build();
      var height = {list: 900, all: 430, years: 230, ranking: 210}[field('embed_what').value];
      url.value = u;
      open.href = u;
      html.value = '<iframe src="' + u + '" style="width:100%;height:' + height + 'px;border:0" loading="lazy"></iframe>';
      frame.style.height = height + 'px';
      if (preview.open && frame.getAttribute('src') !== u) {
        frame.setAttribute('src', u);
      }
    }

    box.addEventListener('change', update);
    preview.addEventListener('toggle', update);
    box.querySelectorAll('[data-copy]').forEach(function (button) {
      button.addEventListener('click', function () {
        var input = document.getElementById(button.dataset.copy);
        var done = function () {
          var text = button.textContent;
          button.textContent = '\u2713';
          setTimeout(function () { button.textContent = text; }, 1200);
        };
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(input.value).then(done);
        } else {
          input.select();
          document.execCommand('copy');
          done();
        }
      });
    });
    update();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
