// Puts the answer to a POST to an address of the site in an element (the bookmark and access level icons,
// the live searches), or only posts when no element is given. Scripts in the answer run.
function updateFrom(id, url, params) {
  return fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
    body: new URLSearchParams(params || {}),
  }).then(function (response) {
    return response.text();
  }).then(function (html) {
    var element = id ? document.getElementById(id) : null;
    if (!element) {
      return;
    }
    element.innerHTML = html;
    element.querySelectorAll('script').forEach(function (old) {
      var script = document.createElement('script');
      script.text = old.text;
      old.replaceWith(script);
    });
  });
}
