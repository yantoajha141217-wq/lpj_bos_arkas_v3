<?php
declare(strict_types=1);

define('APP_API_REQUEST', true);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'secure' => $secure,
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();
require_once __DIR__ . '/db.php';

function respond(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function request_data(): array
{
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'application/json') {
        respond(['error' => 'Format permintaan tidak didukung.'], 415);
    }
    $raw = file_get_contents('php://input');
    if ($raw === false || strlen($raw) > 8_000_000) {
        respond(['error' => 'Ukuran permintaan melebihi batas.'], 413);
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        respond(['error' => 'Data permintaan tidak valid.'], 400);
    }
    return $data;
}

function require_user(): int
{
    $userId = (int)($_SESSION['cloud_user_id'] ?? 0);
    if ($userId < 1) {
        respond(['error' => 'Silakan masuk kembali.'], 401);
    }
    return $userId;
}

function account_data(array $user, ?array $state = null): array
{
    return [
        'user' => [
            'username' => $user['username'],
            'name' => $user['display_name'],
            'email' => $user['email'],
        ],
        'state' => $state,
    ];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET' && ($_GET['action'] ?? '') === 'session') {
    $userId = (int)($_SESSION['cloud_user_id'] ?? 0);
    if ($userId < 1) {
        respond(['user' => null, 'state' => null]);
    }
    $userStatement = $db->prepare('SELECT username, display_name, email FROM cloud_users WHERE id = ?');
    $userStatement->bind_param('i', $userId);
    $userStatement->execute();
    $user = $userStatement->get_result()->fetch_assoc();
    if (!$user) {
        session_destroy();
        respond(['user' => null, 'state' => null]);
    }
    $dataStatement = $db->prepare('SELECT state_json FROM cloud_user_data WHERE user_id = ?');
    $dataStatement->bind_param('i', $userId);
    $dataStatement->execute();
    $row = $dataStatement->get_result()->fetch_assoc();
    $state = $row ? json_decode($row['state_json'], true) : null;
    respond(account_data($user, is_array($state) ? $state : null));
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    respond(['error' => 'Metode tidak didukung.'], 405);
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = strtolower($_SERVER['HTTP_HOST'] ?? '');
if ($origin !== '') {
    $originHost = strtolower((string)parse_url($origin, PHP_URL_HOST));
    if ($originHost === '' || $originHost !== strtolower((string)parse_url('http://' . $host, PHP_URL_HOST))) {
        respond(['error' => 'Asal permintaan tidak diizinkan.'], 403);
    }
}

$input = request_data();
$action = (string)($input['action'] ?? '');

if ($action === 'register') {
    $username = strtolower(trim((string)($input['username'] ?? '')));
    $name = trim((string)($input['name'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $password = (string)($input['password'] ?? '');
    if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
        respond(['error' => 'Username minimal 3 karakter; gunakan huruf, angka, titik, garis bawah, atau tanda hubung.'], 400);
    }
    if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        respond(['error' => 'Nama dan email yang valid wajib diisi.'], 400);
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        respond(['error' => 'Password harus berisi minimal 8 karakter dan maksimal 72 byte.'], 400);
    }
    $statement = $db->prepare('INSERT INTO cloud_users (username, email, display_name, password_hash) VALUES (?, ?, ?, ?)');
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $statement->bind_param('ssss', $username, $email, $name, $hash);
    if (!$statement->execute()) {
        if ($statement->errno === 1062) {
            respond(['error' => 'Username atau email tersebut sudah digunakan.'], 409);
        }
        respond(['error' => 'Akun gagal dibuat. Periksa konfigurasi database.'], 500);
    }
    $userId = (int)$db->insert_id;
    session_regenerate_id(true);
    $_SESSION['cloud_user_id'] = $userId;
    respond(['user' => ['username' => $username, 'name' => $name, 'email' => $email], 'state' => null], 201);
}

if ($action === 'login') {
    $identity = strtolower(trim((string)($input['identity'] ?? '')));
    $password = (string)($input['password'] ?? '');
    $statement = $db->prepare('SELECT id, username, email, display_name, password_hash FROM cloud_users WHERE username = ? OR email = ? LIMIT 1');
    $statement->bind_param('ss', $identity, $identity);
    $statement->execute();
    $user = $statement->get_result()->fetch_assoc();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        respond(['error' => 'Username/email atau password salah.'], 401);
    }
    session_regenerate_id(true);
    $_SESSION['cloud_user_id'] = (int)$user['id'];
    $dataStatement = $db->prepare('SELECT state_json FROM cloud_user_data WHERE user_id = ?');
    $dataStatement->bind_param('i', $user['id']);
    $dataStatement->execute();
    $row = $dataStatement->get_result()->fetch_assoc();
    $state = $row ? json_decode($row['state_json'], true) : null;
    respond(account_data($user, is_array($state) ? $state : null));
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
    respond(['ok' => true]);
}

$userId = require_user();

if ($action === 'save') {
    $state = $input['state'] ?? null;
    if (!is_array($state) || !isset($state['settings'], $state['budgets'], $state['transactions'], $state['documents'])
        || !is_array($state['settings']) || !is_array($state['budgets'])
        || !is_array($state['transactions']) || !is_array($state['documents'])) {
        respond(['error' => 'Struktur data aplikasi tidak valid.'], 400);
    }
    $encoded = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($encoded === false || strlen($encoded) > 7_500_000) {
        respond(['error' => 'Data terlalu besar untuk disimpan. Kurangi jumlah atau ukuran foto dokumen.'], 413);
    }
    $statement = $db->prepare('INSERT INTO cloud_user_data (user_id, state_json) VALUES (?, ?) ON DUPLICATE KEY UPDATE state_json = VALUES(state_json)');
    $statement->bind_param('is', $userId, $encoded);
    if (!$statement->execute()) {
        respond(['error' => 'Data gagal disimpan ke database.'], 500);
    }
    respond(['ok' => true]);
}

if ($action === 'profile') {
    $name = trim((string)($input['name'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $currentPassword = (string)($input['current_password'] ?? '');
    $newPassword = (string)($input['new_password'] ?? '');
    if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        respond(['error' => 'Nama dan email yang valid wajib diisi.'], 400);
    }
    $statement = $db->prepare('SELECT username, email, display_name, password_hash FROM cloud_users WHERE id = ?');
    $statement->bind_param('i', $userId);
    $statement->execute();
    $user = $statement->get_result()->fetch_assoc();
    if (!$user) {
        respond(['error' => 'Akun tidak ditemukan.'], 404);
    }
    if ($newPassword !== '') {
        if (!password_verify($currentPassword, $user['password_hash'])) {
            respond(['error' => 'Password saat ini tidak cocok.'], 401);
        }
        if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
            respond(['error' => 'Password baru harus berisi minimal 8 karakter dan maksimal 72 byte.'], 400);
        }
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = $db->prepare('UPDATE cloud_users SET display_name = ?, email = ?, password_hash = ? WHERE id = ?');
        $update->bind_param('sssi', $name, $email, $newHash, $userId);
    } else {
        $update = $db->prepare('UPDATE cloud_users SET display_name = ?, email = ? WHERE id = ?');
        $update->bind_param('ssi', $name, $email, $userId);
    }
    if (!$update->execute()) {
        if ($update->errno === 1062) {
            respond(['error' => 'Email tersebut sudah digunakan akun lain.'], 409);
        }
        respond(['error' => 'Profil gagal diperbarui.'], 500);
    }
    $user['display_name'] = $name;
    $user['email'] = $email;
    respond(['user' => ['username' => $user['username'], 'name' => $name, 'email' => $email]]);
}

respond(['error' => 'Aksi tidak dikenal.'], 400);
