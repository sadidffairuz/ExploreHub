<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
$allowedOrigins = array_filter(array_map('trim', explode(',', getenv('EXPLOREHUB_ALLOWED_ORIGINS') ?: 'http://localhost:8000,http://127.0.0.1:8000,http://localhost:8080,http://127.0.0.1:8080')));
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$root = dirname(__DIR__, 2);
$storage = $root . '/storage';
if (!is_dir($storage)) mkdir($storage, 0755, true);
$destinationFile = $storage . '/destinations.json';
$bookingFile = $storage . '/bookings.json';
if (!is_file($destinationFile)) {
    copy(__DIR__ . '/../data/destinations.json', $destinationFile);
}

function respond(int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function body_json(): array {
    $data = json_decode(file_get_contents('php://input') ?: '{}', true);
    return is_array($data) ? $data : [];
}
function read_json_file(string $file): array {
    if (!is_file($file)) return [];
    $data = json_decode(file_get_contents($file) ?: '[]', true);
    return is_array($data) ? $data : [];
}
function write_json_file(string $file, array $data): bool {
    return file_put_contents($file, json_encode(array_values($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
}
function b64url_encode(string $value): string { return rtrim(strtr(base64_encode($value), '+/', '-_'), '='); }
function create_token(string $subject, string $secret): string {
    $header = b64url_encode(json_encode(['typ'=>'JWT','alg'=>'HS256']));
    $payload = b64url_encode(json_encode(['sub'=>$subject,'iat'=>time(),'exp'=>time()+3600,'iss'=>'ExploreHub']));
    $signature = b64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
    return "$header.$payload.$signature";
}
function authenticated_user(): ?string {
    $secret = getenv('EXPLOREHUB_JWT_SECRET') ?: '';
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($secret === '' || !preg_match('/^Bearer\s+(.+)$/i', $header, $m)) return null;
    $parts = explode('.', $m[1]);
    if (count($parts) !== 3) return null;
    [$h,$p,$s] = $parts;
    $expected = b64url_encode(hash_hmac('sha256', "$h.$p", $secret, true));
    if (!hash_equals($expected, $s)) return null;
    $payload = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
    if (!is_array($payload) || (int)($payload['exp'] ?? 0) < time()) return null;
    return (string)($payload['sub'] ?? '');
}
function require_auth(): string {
    $user = authenticated_user();
    if (!$user) respond(401, ['message'=>'Token tidak valid atau sesi telah berakhir.']);
    return $user;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = trim((string)($_GET['path'] ?? ''), '/');
$segments = $path === '' ? [] : explode('/', $path);

if (($segments[0] ?? '') === 'auth' && ($segments[1] ?? '') === 'login' && $method === 'POST') {
    $data = body_json();
    $adminEmail = getenv('EXPLOREHUB_ADMIN_EMAIL') ?: '';
    $adminPassword = getenv('EXPLOREHUB_ADMIN_PASSWORD') ?: '';
    $secret = getenv('EXPLOREHUB_JWT_SECRET') ?: '';
    if ($adminEmail === '' || $adminPassword === '' || $secret === '') respond(503, ['message'=>'Kredensial admin dan secret JWT belum dikonfigurasi di environment server.']);
    if (!hash_equals($adminEmail, (string)($data['email'] ?? '')) || !hash_equals($adminPassword, (string)($data['password'] ?? ''))) respond(401, ['message'=>'Email atau password tidak sesuai.']);
    respond(200, ['token'=>create_token($adminEmail, $secret), 'token_type'=>'Bearer', 'expires_in'=>3600]);
}

if (($segments[0] ?? '') === 'destinations') {
    $items = read_json_file($destinationFile);
    $id = $segments[1] ?? null;
    if ($method === 'GET' && $id === null) respond(200, ['data'=>$items, 'total'=>count($items)]);
    if ($method === 'GET' && $id !== null) {
        foreach ($items as $item) if ((string)($item['id'] ?? '') === $id) respond(200, ['data'=>$item]);
        respond(404, ['message'=>'Destinasi tidak ditemukan.']);
    }
    $user = require_auth();
    if ($method === 'POST' && $id === null) {
        $data = body_json();
        foreach (['title','category','location','description'] as $required) if (trim((string)($data[$required] ?? '')) === '') respond(422, ['message'=>"Field {$required} wajib diisi."]);
        $new = [
            'id'=>'exp-' . bin2hex(random_bytes(4)), 'title'=>trim($data['title']),
            'category'=>trim($data['category']), 'categoryLabel'=>trim((string)($data['categoryLabel'] ?? $data['category'])),
            'location'=>trim($data['location']), 'region'=>trim((string)($data['region'] ?? 'Indonesia')),
            'price'=>max(0,(int)($data['price'] ?? 0)), 'priceDisplay'=>'Rp ' . number_format(max(0,(int)($data['price'] ?? 0)),0,',','.'),
            'rating'=>0, 'reviewsCount'=>0, 'duration'=>trim((string)($data['duration'] ?? '')), 'difficulty'=>trim((string)($data['difficulty'] ?? '')), 
            'image'=>trim((string)($data['image'] ?? '')), 'description'=>trim($data['description']), 'facilities'=>array_values((array)($data['facilities'] ?? [])),
            'createdBy'=>$user
        ];
        $items[] = $new;
        if (!write_json_file($destinationFile,$items)) respond(500,['message'=>'Gagal menyimpan destinasi.']);
        respond(201,['message'=>'Destinasi berhasil ditambahkan.','data'=>$new]);
    }
    if ($id !== null && in_array($method,['PUT','PATCH'],true)) {
        $data = body_json(); $found = false;
        foreach ($items as &$item) if ((string)($item['id'] ?? '') === $id) {
            $found = true;
            foreach (['title','category','categoryLabel','location','region','duration','difficulty','image','description','facilities'] as $key) if (array_key_exists($key,$data)) $item[$key]=$data[$key];
            if (array_key_exists('price',$data)) { $item['price']=max(0,(int)$data['price']); $item['priceDisplay']='Rp '.number_format($item['price'],0,',','.'); }
            break;
        }
        unset($item);
        if (!$found) respond(404,['message'=>'Destinasi tidak ditemukan.']);
        if (!write_json_file($destinationFile,$items)) respond(500,['message'=>'Gagal memperbarui destinasi.']);
        respond(200,['message'=>'Destinasi berhasil diperbarui.']);
    }
    if ($id !== null && $method === 'DELETE') {
        $filtered = array_values(array_filter($items, fn($item)=>(string)($item['id'] ?? '') !== $id));
        if (count($filtered) === count($items)) respond(404,['message'=>'Destinasi tidak ditemukan.']);
        if (!write_json_file($destinationFile,$filtered)) respond(500,['message'=>'Gagal menghapus destinasi.']);
        respond(200,['message'=>'Destinasi berhasil dihapus.']);
    }
    if ($id !== null && ($segments[2] ?? '') === 'image' && $method === 'POST') {
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) respond(422,['message'=>'Pilih file gambar yang valid.']);
        $file = $_FILES['image'];
        if ($file['size'] > 3 * 1024 * 1024) respond(422,['message'=>'Ukuran gambar maksimal 3 MB.']);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if (!isset($extensions[$mime]) || @getimagesize($file['tmp_name']) === false) respond(422,['message'=>'Format yang didukung: JPG, PNG, atau WebP.']);
        $filename = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
        $uploadDir = $root . '/public/uploads/destinations'; if (!is_dir($uploadDir)) mkdir($uploadDir,0755,true);
        if (!move_uploaded_file($file['tmp_name'],$uploadDir.'/'.$filename)) respond(500,['message'=>'Gagal menyimpan file.']);
        $found = false;
        foreach ($items as &$item) if ((string)($item['id'] ?? '') === $id) { $item['image']='uploads/destinations/'.$filename; $found=true; break; }
        unset($item);
        if (!$found) { unlink($uploadDir.'/'.$filename); respond(404,['message'=>'Destinasi tidak ditemukan.']); }
        write_json_file($destinationFile,$items);
        respond(201,['message'=>'Gambar berhasil diunggah.','path'=>'uploads/destinations/'.$filename]);
    }
}

if (($segments[0] ?? '') === 'bookings') {
    if ($method === 'POST') {
        $data = body_json();
        foreach (['activity','destination','date','name','phone'] as $required) if (trim((string)($data[$required] ?? '')) === '') respond(422,['message'=>"Field {$required} wajib diisi."]);
        $records = read_json_file($bookingFile);
        $record = ['id'=>'EH-'.strtoupper(bin2hex(random_bytes(4))),'activity'=>trim($data['activity']),'destination'=>trim($data['destination']),'date'=>trim($data['date']),'people'=>max(1,(int)($data['people'] ?? 1)),'name'=>trim($data['name']),'phone'=>trim($data['phone']),'notes'=>trim((string)($data['notes'] ?? '')),'status'=>'menunggu-konfirmasi','created_at'=>date(DATE_ATOM)];
        $records[]=$record;
        if (!write_json_file($bookingFile,$records)) respond(500,['message'=>'Gagal menyimpan permintaan.']);
        respond(201,['message'=>'Permintaan perjalanan berhasil disimpan.','data'=>$record]);
    }
    require_auth();
    if ($method === 'GET') respond(200,['data'=>read_json_file($bookingFile)]);
}

respond(404, ['message'=>'Endpoint tidak ditemukan.','available'=>['GET /api/destinations','GET /api/destinations/{id}','POST /api/auth/login','POST /api/destinations','PUT /api/destinations/{id}','DELETE /api/destinations/{id}','POST /api/destinations/{id}/image','POST /api/bookings','GET /api/bookings']]);
