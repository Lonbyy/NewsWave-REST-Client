<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>NewsWave | REST Client</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark border-bottom border-secondary-subtle">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.php">
        <span class="brand-dot" aria-hidden="true">●</span> NewsWave
      </a>
      <span class="navbar-text small">PHP cURL · NewsAPI REST Client</span>
    </div>
  </nav>

  <header class="hero py-5">
    <div class="container">
      <p class="eyebrow">REST API PRACTICE PROJECT</p>
      <h1>Berita terkini,<br><span>langsung dalam satu tempat.</span></h1>
      <p class="lead text-secondary">
        Aplikasi client sederhana yang mengambil data berita dari NewsAPI menggunakan PHP cURL.
      </p>

      <form id="searchForm" class="searchbar mt-4" role="search">
        <label for="keyword" class="visually-hidden">Cari berita berdasarkan kata kunci</label>
        <input
          id="keyword"
          class="form-control"
          type="search"
          maxlength="200"
          autocomplete="off"
          placeholder="Cari berita, misalnya teknologi..."
          aria-label="Kata kunci berita"
        >
        <button class="btn btn-primary px-4" type="submit">Cari</button>
      </form>

      <div class="d-flex flex-wrap gap-2 mt-3" id="categories" role="group" aria-label="Filter kategori berita">
        <button type="button" class="chip active" data-category="" aria-pressed="true">Semua</button>
        <button type="button" class="chip" data-category="technology" aria-pressed="false">Teknologi</button>
        <button type="button" class="chip" data-category="business" aria-pressed="false">Bisnis</button>
        <button type="button" class="chip" data-category="science" aria-pressed="false">Sains</button>
        <button type="button" class="chip" data-category="health" aria-pressed="false">Kesehatan</button>
        <button type="button" class="chip" data-category="sports" aria-pressed="false">Olahraga</button>
        <button type="button" class="chip" data-category="entertainment" aria-pressed="false">Hiburan</button>
      </div>
    </div>
  </header>

  <main class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4 gap-3">
      <div>
        <p class="eyebrow mb-1">NEWS FEED</p>
        <h2 id="sectionTitle" class="h3 mb-0">Berita utama</h2>
      </div>
      <button id="refresh" type="button" class="btn btn-outline-light btn-sm">↻ Muat ulang</button>
    </div>

    <div id="status" class="alert alert-danger d-none" role="alert" aria-live="polite"></div>

    <div id="loader" class="text-center py-5 d-none" role="status" aria-live="polite">
      <div class="spinner-border text-primary" aria-hidden="true"></div>
      <p class="text-secondary mt-3 mb-0">Mengambil berita dari API...</p>
    </div>

    <div id="newsGrid" class="row g-4" aria-live="polite"></div>

    <div id="empty" class="text-center text-secondary py-5 d-none" role="status">
      Tidak ada artikel yang ditemukan.
    </div>
  </main>

  <footer class="py-4 border-top border-secondary-subtle">
    <div class="container small text-secondary">
      NewsWave REST Client · PHP cURL &amp; NewsAPI.org
    </div>
  </footer>

  <script src="app.js" defer></script>
</body>
</html>
