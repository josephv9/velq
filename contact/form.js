(() => {
  const form = document.getElementById('contact-form');
  if (!form || !window.fetch || !window.URLSearchParams) return;
  const button = form.querySelector('button[type=submit]');
  const status = document.getElementById('contact-status');
  let pending = false;
  function show(message, state) {
    status.hidden = false;
    status.dataset.state = state;
    status.textContent = message;
    status.focus();
  }
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (pending || !form.reportValidity()) return;
    pending = true;
    button.disabled = true;
    button.textContent = 'Sending…';
    form.setAttribute('aria-busy', 'true');
    status.hidden = true;
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
        body: new URLSearchParams(new FormData(form))
      });
      const data = await response.json();
      if (response.ok && data.ok === true) {
        form.reset();
        show(data.message, 'success');
      } else {
        show(data.message || 'Your message could not be sent. Please try again.', 'error');
      }
    } catch {
      show('We could not send your message. Please try again or email hello@velqnutrition.com directly.', 'error');
    } finally {
      pending = false;
      button.disabled = false;
      button.textContent = 'Send message';
      form.removeAttribute('aria-busy');
    }
  });
})();
