// Newsletter forms: submit without leaving the page, show a friendly message.
document.querySelectorAll('form.js-subscribe').forEach(function (form) {
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var msg = form.querySelector('.form-msg');
    var button = form.querySelector('button[type="submit"]');
    var show = function (text, ok) {
      if (!msg) return;
      msg.textContent = text;
      msg.className = 'form-msg ' + (ok ? 'ok' : 'err');
    };
    button.disabled = true;
    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' },
      credentials: 'same-origin'
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        show(data.message, data.ok);
        if (data.ok) form.reset();
      })
      .catch(function () {
        show('Sorry, something went wrong. Please try again in a moment.', false);
      })
      .finally(function () { button.disabled = false; });
  });
});
