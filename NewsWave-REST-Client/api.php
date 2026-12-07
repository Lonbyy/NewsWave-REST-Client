<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

const ALLOWED_CATEGORIES = [
    'technology',
    'business',
    'science',
    'health',
    'sports',
    'entertainment',
    'general',
];

const MAX_QUERY_LENGTH = 200;
const PAGE_SIZE = 12;

/**
 * Mengirim response JSON dan menghentikan eksekusi script.
 */
function respond(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Membaca API key dari file konfigurasi lokal config.php.
 *
 * @return array{ok: bool, apiKey: string, error: string}
 */
function loadApiKeyFromConfig(): array
{
    $configPath = __DIR__ . '/config.php';
    clearstatcache(true, $configPath);

    if (!is_file($configPath) || !is_readable($configPath)) {
        return [
            'ok' => false,
            'apiKey' => '',
            'error' => 'File konfigurasi config.php tidak ditemukan. Salin config.example.php menjadi config.php lalu masukkan API key Anda.',
        ];
    }

    $config = require $configPath;
    if (!is_array($config)) {
        return [
            'ok' => false,
            'apiKey' => '',
            'error' => 'Format config.php tidak valid. Pastikan file mengembalikan array konfigurasi.',
        ];
    }

    $apiKey = trim((string) ($config['api_key'] ?? ''));
    $placeholders = ['YOUR_NEWSAPI_API_KEY', 'MASUKKAN_API_KEY_KAMU'];

    if ($apiKey === '' || in_array($apiKey, $placeholders, true)) {
        return [
            'ok' => false,
            'apiKey' => '',
            'error' => 'API key pada config.php belum diisi. Silakan masukkan API key NewsAPI Anda.',
        ];
    }

    return [
        'ok' => true,
        'apiKey' => $apiKey,
        'error' => '',
    ];
}

/**
 * Menghapus kemunculan API key dari pesan error agar tidak bocor ke client.
 */
function sanitizeErrorMessage(string $message, string $apiKey): string
{
    if ($apiKey !== '') {
        $message = str_replace($apiKey, '[REDACTED]', $message);
    }

    return trim($message);
}

/**
 * Menjalankan HTTP GET ke NewsAPI menggunakan PHP cURL.
 *
 * @return array{httpCode: int, body: string, curlErrno: int}
 */
function executeCurlGet(string $url): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        return [
            'httpCode' => 0,
            'body' => '',
            'curlErrno' => CURLE_FAILED_INIT,
        ];
    }

    try {
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => 'NewsWave-REST-Client/1.0',
        ]);

        $body = curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        return [
            'httpCode' => $httpCode,
            'body' => is_string($body) ? $body : '',
            'curlErrno' => $curlErrno,
        ];
    } finally {
        curl_close($ch);
    }
}

/**
 * Memetakan kode error NewsAPI menjadi pesan yang aman dan mudah dipahami.
 */
function mapApiErrorMessage(int $httpCode, ?string $apiCode, ?string $apiMessage, string $apiKey): string
{
    return match ($apiCode) {
        'apiKeyInvalid', 'apiKeyMissing', 'apiKeyDisabled', 'apiKeyExhausted' =>
            'API key tidak valid, nonaktif, atau kuota telah habis. Periksa config.php Anda.',
        'rateLimited' =>
            'Batas permintaan (rate limit) NewsAPI tercapai. Silakan coba beberapa saat lagi.',
        'parametersMissing', 'parameterInvalid' =>
            'Parameter permintaan ke NewsAPI tidak valid.',
        default => $apiMessage !== null && $apiMessage !== ''
            ? sanitizeErrorMessage($apiMessage, $apiKey)
            : 'NewsAPI mengembalikan HTTP status ' . $httpCode . '.',
    };
}

// Hanya izinkan metode GET untuk endpoint pembaca berita ini.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    respond(405, [
        'status' => 'error',
        'message' => 'Metode HTTP tidak diizinkan. Gunakan GET.',
    ]);
}

if (!extension_loaded('curl')) {
    respond(500, [
        'status' => 'error',
        'message' => 'Ekstensi PHP cURL belum aktif pada server.',
    ]);
}

$configResult = loadApiKeyFromConfig();
if (!$configResult['ok']) {
    respond(500, [
        'status' => 'error',
        'message' => $configResult['error'],
    ]);
}

$apiKey = $configResult['apiKey'];

// Validasi dan bersihkan parameter pencarian serta kategori.
$rawQuery = (string) ($_GET['q'] ?? '');
$q = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $rawQuery));

if (mb_strlen($q, 'UTF-8') > MAX_QUERY_LENGTH) {
    respond(400, [
        'status' => 'error',
        'message' => 'Kata kunci pencarian terlalu panjang (maksimal ' . MAX_QUERY_LENGTH . ' karakter).',
    ]);
}

$category = strtolower(trim((string) ($_GET['category'] ?? '')));
if ($category !== '' && !in_array($category, ALLOWED_CATEGORIES, true)) {
    respond(400, [
        'status' => 'error',
        'message' => 'Kategori berita tidak valid.',
    ]);
}

// Gunakan endpoint everything untuk pencarian kata kunci, dan top-headlines untuk kategori/beranda.
if ($q !== '') {
    $endpoint = 'https://newsapi.org/v2/everything';
    $params = [
        'q' => $q,
        'language' => 'en',
        'sortBy' => 'publishedAt',
        'pageSize' => PAGE_SIZE,
        'apiKey' => $apiKey,
    ];
} else {
    $endpoint = 'https://newsapi.org/v2/top-headlines';
    $params = [
        'country' => 'us',
        'pageSize' => PAGE_SIZE,
        'apiKey' => $apiKey,
    ];
    if ($category !== '') {
        $params['category'] = $category;
    }
}

$url = $endpoint . '?' . http_build_query($params);
$result = executeCurlGet($url);

if ($result['curlErrno'] !== 0 || $result['body'] === '') {
    $isTimeout = in_array($result['curlErrno'], [CURLE_OPERATION_TIMEDOUT, CURLE_OPERATION_TIMEOUTED], true);
    $message = $isTimeout
        ? 'Koneksi ke NewsAPI melebihi batas waktu (timeout). Silakan coba lagi.'
        : 'Gagal terhubung ke server NewsAPI. Periksa koneksi internet Anda.';

    respond(502, [
        'status' => 'error',
        'message' => $message,
    ]);
}

try {
    $data = json_decode($result['body'], true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    respond(502, [
        'status' => 'error',
        'message' => 'Response dari NewsAPI bukan format JSON yang valid.',
    ]);
}

if (!is_array($data)) {
    respond(502, [
        'status' => 'error',
        'message' => 'Struktur response dari NewsAPI tidak sesuai.',
    ]);
}

$httpCode = $result['httpCode'];
$apiStatus = is_string($data['status'] ?? null) ? $data['status'] : '';

if ($httpCode < 200 || $httpCode >= 300 || $apiStatus !== 'ok') {
    $safeHttpCode = ($httpCode >= 400 && $httpCode <= 599) ? $httpCode : 502;
    $apiCode = is_string($data['code'] ?? null) ? $data['code'] : null;
    $apiMessage = is_string($data['message'] ?? null) ? $data['message'] : null;

    respond($safeHttpCode, [
        'status' => 'error',
        'message' => mapApiErrorMessage($safeHttpCode, $apiCode, $apiMessage, $apiKey),
    ]);
}

$articles = is_array($data['articles'] ?? null) ? $data['articles'] : [];
$totalResults = is_int($data['totalResults'] ?? null) ? $data['totalResults'] : count($articles);

respond(200, [
    'status' => 'ok',
    'totalResults' => $totalResults,
    'articles' => $articles,
]);
