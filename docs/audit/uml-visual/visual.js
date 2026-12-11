async function loadState() {
  const response = await fetch('/api/state');
  if (!response.ok) throw new Error('Gagal memuat visual.');
  const data = await response.json();
  setView(data.view);
}

function setView(view) {
  document.querySelectorAll('.view').forEach((element) => {
    element.classList.toggle('active', element.id === view);
  });
  document.querySelectorAll('[data-view]').forEach((button) => {
    const active = button.dataset.view === view;
    button.classList.toggle('active', active);
    button.setAttribute('aria-current', active ? 'page' : 'false');
  });
}

document.querySelectorAll('[data-view]').forEach((button) => {
  button.addEventListener('click', async () => {
    const view = button.dataset.view;
    const response = await fetch('/api/view', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ view }),
    });
    if (response.ok) {
      const data = await response.json();
      setView(data.view);
    }
  });
});

loadState().catch(() => setView('use-case'));
