'use strict';

const grid = document.querySelector('#newsGrid');
const loader = document.querySelector('#loader');
const statusBox = document.querySelector('#status');
const emptyBox = document.querySelector('#empty');
const sectionTitle = document.querySelector('#sectionTitle');
const searchForm = document.querySelector('#searchForm');
const keywordInput = document.querySelector('#keyword');
const categoryButtons = document.querySelectorAll('.chip');
const refreshButton = document.querySelector('#refresh');

const CATEGORY_LABELS = {
  technology: 'Teknologi',
  business: 'Bisnis',
  science: 'Sains',
  health: 'Kesehatan',
  sports: 'Olahraga',
  entertainment: 'Hiburan',
  general: 'Umum',
};

let currentCategory = '';
let currentQuery = '';
let activeController = null;

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  }[char]));
}

/**
 * Hanya izinkan URL http/https untuk mencegah celah XSS seperti javascript: atau data:.
 */
function sanitizeUrl(rawUrl) {
  if (typeof rawUrl !== 'string' || rawUrl.trim() === '') {
    return null;
  }

  try {
    const parsed = new URL(rawUrl, window.location.origin);
    if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
      return parsed.href;
    }
  } catch {
    return null;
  }

  return null;
}

function formatDate(isoString) {
  if (!isoString) {
    return '';
  }

  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) {
    return '';
  }

  return date.toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
}

function showStatus(message) {
  statusBox.textContent = message;
  statusBox.classList.remove('d-none');
}

function updateSectionHeading() {
  if (currentQuery) {
    sectionTitle.textContent = `Hasil pencarian: ${currentQuery}`;
    return;
  }

  if (currentCategory) {
    const label = CATEGORY_LABELS[currentCategory] || currentCategory;
    sectionTitle.textContent = `Berita ${label}`;
    return;
  }

  sectionTitle.textContent = 'Berita utama';
}

function createImageFallbackNode() {
  const fallback = document.createElement('div');
  fallback.className = 'no-image';
  fallback.textContent = 'NEWS';
  return fallback;
}

function renderArticles(articles) {
  grid.innerHTML = articles.map((article) => {
    const title = escapeHtml(article.title);
    const sourceName = escapeHtml(article.source?.name || 'Sumber berita');
    const publishedDate = formatDate(article.publishedAt);
    const metaText = publishedDate ? `${sourceName} · ${publishedDate}` : sourceName;
    const description = escapeHtml(article.description || 'Deskripsi artikel tidak tersedia.');
    const safeImageUrl = sanitizeUrl(article.urlToImage);
    const safeArticleUrl = sanitizeUrl(article.url);

    const thumbHtml = safeImageUrl
      ? `<img src="${escapeHtml(safeImageUrl)}" alt="Ilustrasi: ${title}" loading="lazy">`
      : '<div class="no-image">NEWS</div>';

    const linkHtml = safeArticleUrl
      ? `<a class="read-link mt-auto" href="${escapeHtml(safeArticleUrl)}" target="_blank" rel="noopener noreferrer">Baca selengkapnya ↗</a>`
      : '<span class="text-secondary small mt-auto">Tautan artikel tidak tersedia</span>';

    return `
      <div class="col-md-6 col-lg-4">
        <article class="news-card h-100">
          <div class="thumb">${thumbHtml}</div>
          <div class="card-content p-4 d-flex flex-column">
            <div class="meta">${metaText}</div>
            <h3>${title}</h3>
            <p class="summary">${description}</p>
            ${linkHtml}
          </div>
        </article>
      </div>
    `;
  }).join('');

  // Pasang fallback gambar secara terprogram tanpa inline event handler di HTML.
  grid.querySelectorAll('.thumb img').forEach((img) => {
    img.addEventListener('error', () => {
      const thumb = img.parentElement;
      if (thumb) {
        thumb.replaceChildren(createImageFallbackNode());
      }
    }, { once: true });
  });
}

async function loadNews() {
  if (activeController) {
    activeController.abort();
  }
  activeController = new AbortController();

  grid.innerHTML = '';
  emptyBox.classList.add('d-none');
  statusBox.classList.add('d-none');
  loader.classList.remove('d-none');
  refreshButton.disabled = true;

  updateSectionHeading();

  try {
    const params = new URLSearchParams();
    if (currentQuery) {
      params.set('q', currentQuery);
    } else if (currentCategory) {
      params.set('category', currentCategory);
    }

    const queryString = params.toString();
    const requestUrl = queryString ? `api.php?${queryString}` : 'api.php';
    const response = await fetch(requestUrl, { signal: activeController.signal });

    const rawBody = await response.text();
    let data = null;
    try {
      data = JSON.parse(rawBody);
    } catch {
      throw new Error('Server mengembalikan respons yang tidak valid.');
    }

    if (!response.ok || !data || data.status !== 'ok') {
      throw new Error(data?.message || `Gagal mengambil data (HTTP ${response.status})`);
    }

    const rawArticles = Array.isArray(data.articles) ? data.articles : [];
    const articles = rawArticles.filter(
      (article) => article && typeof article === 'object' && article.title && article.title !== '[Removed]'
    );

    if (articles.length === 0) {
      emptyBox.classList.remove('d-none');
      return;
    }

    renderArticles(articles);
  } catch (error) {
    if (error.name === 'AbortError') {
      return;
    }
    showStatus(`Terjadi kendala: ${error.message}`);
  } finally {
    loader.classList.add('d-none');
    refreshButton.disabled = false;
  }
}

searchForm.addEventListener('submit', (event) => {
  event.preventDefault();
  currentQuery = keywordInput.value.trim();
  loadNews();
});

categoryButtons.forEach((button) => {
  button.addEventListener('click', () => {
    categoryButtons.forEach((chip) => {
      chip.classList.remove('active');
      chip.setAttribute('aria-pressed', 'false');
    });

    button.classList.add('active');
    button.setAttribute('aria-pressed', 'true');

    currentCategory = button.dataset.category || '';
    currentQuery = '';
    keywordInput.value = '';
    loadNews();
  });
});

refreshButton.addEventListener('click', loadNews);

loadNews();
