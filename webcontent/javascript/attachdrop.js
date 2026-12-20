// Drop zone of the attachments of a publication (views/attachments/dropzone.php): uploads the dropped or chosen
// file to attachments/commit with a progress bar, then reloads the page to show the new attachment.
(function () {
  'use strict';

  function init() {
    var form = document.getElementById('attachdrop');
    if (!form) {
      return;
    }
    var text = JSON.parse(form.dataset.text);
    var max = parseInt(form.dataset.max, 10) || 0;
    var input = form.querySelector('input[type=file]');
    var progress = form.querySelector('.dropzone_progress');
    var bar = form.querySelector('.dropzone_bar');
    var status = form.querySelector('.dropzone_status');

    function refuse(message) {
      progress.hidden = false;
      bar.style.width = '0';
      status.textContent = message;
    }

    function upload(file) {
      var allowed = form.dataset.allowed ? form.dataset.allowed.split(' ') : [];
      var dot = file.name.lastIndexOf('.');
      var ext = dot >= 0 ? file.name.substring(dot).toLowerCase() : '';
      if (allowed.length > 0 && allowed.indexOf(ext) < 0) {
        refuse(text.type.replace('%s', ext || file.name) + ' ' + allowed.join(', '));
        return;
      }
      if (max > 0 && file.size > max) {
        refuse(text.large.replace('%s', (max / 1048576).toFixed(1) + ' MB'));
        return;
      }
      var data = new FormData(form);
      data.set('upload', file, file.name);
      var xhr = new XMLHttpRequest();
      // form.action would be the hidden field named action
      xhr.open('POST', form.getAttribute('action'));
      progress.hidden = false;
      status.textContent = text.uploading.replace('%s', file.name);
      xhr.upload.addEventListener('progress', function (ev) {
        if (ev.lengthComputable) {
          bar.style.width = Math.round(100 * ev.loaded / ev.total) + '%';
        }
      });
      // The answer is the publication page; its error message, if any, is shown here, as a reload would not show it
      xhr.addEventListener('load', function () {
        var page = new DOMParser().parseFromString(xhr.responseText, 'text/html');
        var error = page.querySelector('.errormessage');
        var close = error && error.querySelector('.message_close');
        if (close) {
          close.parentNode.removeChild(close);
        }
        if (xhr.status !== 200 || error) {
          // Its first line says what went wrong
          var first = document.createElement('div');
          first.innerHTML = error ? error.innerHTML.split(/<br\s*\/?>/i)[0] : '';
          refuse(first.textContent.trim() || text.failed);
        } else {
          location.reload();
        }
      });
      xhr.addEventListener('error', function () { status.textContent = text.failed; });
      xhr.send(data);
    }

    input.removeAttribute('onchange');
    input.addEventListener('change', function () {
      if (input.files.length > 0) {
        upload(input.files[0]);
      }
    });
    ['dragenter', 'dragover'].forEach(function (name) {
      form.addEventListener(name, function (ev) {
        ev.preventDefault();
        form.classList.add('dragging');
      });
    });
    ['dragleave', 'drop'].forEach(function (name) {
      form.addEventListener(name, function (ev) {
        ev.preventDefault();
        form.classList.remove('dragging');
      });
    });
    form.addEventListener('drop', function (ev) {
      if (ev.dataTransfer.files.length > 0) {
        upload(ev.dataTransfer.files[0]);
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
