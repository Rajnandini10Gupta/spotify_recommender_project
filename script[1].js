// assets/js/script.js

const apiBase = './api/api.php';

// Utility to create elements
function el(tag, cls = '', html = '') {
  const e = document.createElement(tag);
  if (cls) e.className = cls;
  if (html) e.innerHTML = html;
  return e;
}

// Render song cards in a container
function renderCards(containerId, items) {
  const container = document.getElementById(containerId);
  container.innerHTML = '';

  if (!items || items.length === 0) {
    container.appendChild(el('div', 'col-12', '<div class="alert alert-info">No results</div>'));
    return;
  }

  items.forEach(it => {
    const col = el('div', 'col-sm-6 col-md-4 col-lg-3');
    const card = el('div', 'card list-card p-3');

    const body = el('div', 'card-body d-flex flex-column align-items-start');

    // Album art
    const artDiv = el('div', 'demo-art mb-2', it.AlbumArt ? `<img src="${it.AlbumArt}" class="img-fluid rounded">` : '<i class="bi bi-music-note-beamed fs-2"></i>');
    body.appendChild(artDiv);

    // Track title and artist
    const title = el('h6', 'mb-1', `<strong>${escapeHtml(it.Track || it.track || '')}</strong>`);
    const sub = el('div', 'track-meta mb-2', escapeHtml(it.Artist || it.artist || ''));
    body.appendChild(title);
    body.appendChild(sub);

    // Stats
    const stats = el('div', 'stats mb-2');
    if (it.Danceability != null) stats.appendChild(el('div', 'stat-pill', `Dance: ${num(it.Danceability)}`));
    if (it.Energy != null) stats.appendChild(el('div', 'stat-pill', `Energy: ${num(it.Energy)}`));
    if (it.Valence != null) stats.appendChild(el('div', 'stat-pill', `Valence: ${num(it.Valence)}`));
    if (it.Tempo != null) stats.appendChild(el('div', 'stat-pill', `Tempo: ${Math.round(it.Tempo)}`));
    body.appendChild(stats);

    // Views & Likes
    const views = el('div', 'small-muted mb-2', `Views: ${formatNumber(it.Views || 0)} | Likes: ${formatNumber(it.Likes || 0)}`);
    body.appendChild(views);

    // Details button
    const btnRow = el('div', 'mt-auto w-100 d-flex justify-content-between align-items-center');
    const detailsBtn = el('button', 'btn btn-sm btn-outline-primary w-100', 'Details');
    detailsBtn.addEventListener('click', () => showDetails(it));
    btnRow.appendChild(detailsBtn);

    body.appendChild(btnRow);
    card.appendChild(body);
    col.appendChild(card);
    container.appendChild(col);
  });
}

// Show modal with track details
function showDetails(it) {
  const modalTitle = document.getElementById('modalTitle');
  const modalBody = document.getElementById('modalBody');
  modalTitle.textContent = `${it.Track} — ${it.Artist}`;
  modalBody.innerHTML = `
    <div class="row">
      <div class="col-md-8">
        <p><strong>Track:</strong> ${escapeHtml(it.Track)}</p>
        <p><strong>Artist:</strong> ${escapeHtml(it.Artist)}</p>
        <p><strong>Album:</strong> ${escapeHtml(it.Album || '')}</p>
        <p class="small-muted">Danceability: ${num(it.Danceability)} | Energy: ${num(it.Energy)} | Valence: ${num(it.Valence)} | Tempo: ${num(it.Tempo)}</p>
      </div>
      <div class="col-md-4 text-end">
        <p><strong>Views:</strong> ${formatNumber(it.Views || 0)}</p>
        <p><strong>Likes:</strong> ${formatNumber(it.Likes || 0)}</p>
      </div>
    </div>
  `;
  const modalEl = new bootstrap.Modal(document.getElementById('trackModal'));
  modalEl.show();
}

// Utility functions
function num(v) { return (v === undefined || v === null) ? '-' : (Math.round(v * 100) / 100); }
function formatNumber(n) { return n ? n.toLocaleString() : '0'; }
function escapeHtml(s) { if (!s) return ''; return String(s).replace(/[&<>"']/g, (m) => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":"&#039;" })[m]); }

// Fetch top tracks
async function getTop() {
  const res = await fetch(`${apiBase}?action=top_tracks&limit=12`);
  const json = await res.json();
  renderCards('resultsGrid', json);
}

// Search tracks/artists
async function search(q) {
  if (!q) return;
  const res = await fetch(`${apiBase}?action=search&q=${encodeURIComponent(q)}`);
  const json = await res.json();
  renderCards('resultsGrid', json);
}

// Load mood-based tracks
async function mood(type) {
  const res = await fetch(`${apiBase}?action=mood&type=${type}&limit=24`);
  const json = await res.json();
  renderCards('resultsGrid', json);
}

/* Event Listeners */
document.addEventListener('DOMContentLoaded', () => {
  let debounceTimer = null;
  const searchBox = document.getElementById('searchBox');

  searchBox.addEventListener('input', (e) => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      const v = e.target.value.trim();
      if (v.length >= 2) search(v);
    }, 450);
  });

  document.getElementById('searchBtn').addEventListener('click', () => {
    const v = searchBox.value.trim();
    if (v) search(v);
  });

  document.getElementById('topBtn').addEventListener('click', () => getTop());
  document.querySelectorAll('.mood-btn').forEach(b => b.addEventListener('click', () => mood(b.dataset.type)));

  // Load top tracks on page load
  getTop();
});
