<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$dataFile = dirname(__DIR__) . '/data/artikel.json';
$allowedMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

function response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function readArticles(string $dataFile): array
{
    if (!is_file($dataFile)) {
        return [];
    }
    $data = json_decode(file_get_contents($dataFile), true);
    return is_array($data) ? $data : [];
}

function writeArticles(string $dataFile, array $articles): void
{
    $directory = dirname($dataFile);
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
    if (file_put_contents($dataFile, json_encode($articles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
        response(500, ['success' => false, 'message' => 'Gagal menyimpan artikel']);
    }
}

function requireLogin(): void
{
    if (!isset($_SESSION['user'])) {
        response(401, ['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    }
}

function requireCsrf(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $token = $_SESSION['csrf_token'] ?? '';
    if ($token === '' || !hash_equals($token, $sent)) {
        response(403, ['success' => false, 'message' => 'Token CSRF tidak valid']);
    }
}

function readJson(): array
{
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function articleId(): int
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        response(400, ['success' => false, 'message' => 'ID tidak valid']);
    }
    return $id;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, $allowedMethods, true)) {
    header('Allow: ' . implode(', ', $allowedMethods));
    response(405, ['success' => false, 'message' => 'Method tidak diizinkan']);
}

try {
    $articles = readArticles($dataFile);

    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $id = articleId();
            foreach ($articles as $article) {
                if ((int) $article['id'] === $id) {
                    response(200, ['success' => true, 'data' => $article]);
                }
            }
            response(404, ['success' => false, 'message' => 'Artikel tidak ditemukan']);
        }
        response(200, ['success' => true, 'data' => array_reverse($articles)]);
    }

    requireLogin();
    requireCsrf();

    if ($method === 'POST') {
        $input = readJson();
        $judul = trim((string) ($input['judul'] ?? ''));
        $isi = trim((string) ($input['isi'] ?? ''));
        if ($judul === '' || $isi === '') {
            response(400, ['success' => false, 'message' => 'Judul dan isi wajib diisi']);
        }
        $maxId = 0;
        foreach ($articles as $article) {
            $maxId = max($maxId, (int) $article['id']);
        }
        $articles[] = ['id' => $maxId + 1, 'judul' => $judul, 'isi' => $isi];
        writeArticles($dataFile, $articles);
        response(201, ['success' => true, 'message' => 'Artikel berhasil ditambahkan', 'id' => $maxId + 1]);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $id = articleId();
        $input = readJson();
        $found = false;
        foreach ($articles as &$article) {
            if ((int) $article['id'] !== $id) {
                continue;
            }
            $found = true;
            if ($method === 'PUT') {
                $judul = trim((string) ($input['judul'] ?? ''));
                $isi = trim((string) ($input['isi'] ?? ''));
            } else {
                $judul = array_key_exists('judul', $input) ? trim((string) $input['judul']) : $article['judul'];
                $isi = array_key_exists('isi', $input) ? trim((string) $input['isi']) : $article['isi'];
            }
            if ($judul === '' || $isi === '') {
                response(400, ['success' => false, 'message' => 'Judul dan isi wajib diisi']);
            }
            $article['judul'] = $judul;
            $article['isi'] = $isi;
        }
        unset($article);
        if (!$found) {
            response(404, ['success' => false, 'message' => 'Artikel tidak ditemukan']);
        }
        writeArticles($dataFile, $articles);
        response(200, ['success' => true, 'message' => 'Artikel berhasil diperbarui']);
    }

    if ($method === 'DELETE') {
        $id = articleId();
        $before = count($articles);
        $articles = array_values(array_filter($articles, fn($article) => (int) $article['id'] !== $id));
        if (count($articles) === $before) {
            response(404, ['success' => false, 'message' => 'Artikel tidak ditemukan']);
        }
        writeArticles($dataFile, $articles);
        response(200, ['success' => true, 'message' => 'Artikel berhasil dihapus']);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    response(500, ['success' => false, 'message' => 'Terjadi kesalahan pada server']);
}
