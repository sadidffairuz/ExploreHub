<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
session_start();

$platformName = 'ExploreHub';
$whatsappNumber = '6281359473372';
$apiUrl = 'http://127.0.0.1:8000/api/bookings';

if (empty($_SESSION['eh_csrf'])) {
    $_SESSION['eh_csrf'] = bin2hex(random_bytes(32));
}

function eh_escape(mixed $value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function eh_normalize_phone(string $phone): string
{
    return preg_replace('/[^0-9+]/', '', trim($phone)) ?? '';
}

function eh_api_request(string $url, array $payload): array
{
    $json = json_encode($payload);

    if ($json === false) {
        return ['success' => false, 'message' => 'Data tidak dapat diproses.'];
    }

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        return [
            'success' => false,
            'message' => 'Tidak dapat menghubungi server booking: ' . $curlError,
        ];
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        return [
            'success' => false,
            'message' => 'Respons server tidak valid.',
        ];
    }

    if ($httpCode !== 201 || empty($data['success'])) {
        $message = $data['message'] ?? 'Booking gagal disimpan.';

        if (!empty($data['errors']) && is_array($data['errors'])) {
            $details = [];

            foreach ($data['errors'] as $messages) {
                foreach ((array) $messages as $item) {
                    $details[] = $item;
                }
            }

            if ($details) {
                $message .= ' ' . implode(' ', $details);
            }
        }

        return [
            'success' => false,
            'message' => $message,
        ];
    }

    return [
        'success' => true,
        'data' => $data['data'] ?? [],
    ];
}

$activities = [
    'Rafting',
    'Camping',
    'Offroad',
    'Trekking',
    'Diving & Snorkeling',
    'Paralayang',
    'Outbound',
    'Wisata Alam',
    'Air & Laut',
    'Gunung & Alam',
    'Adrenalin',
    'Budaya & Tradisi'
];

$activity = trim((string) ($_POST['activity'] ?? $_GET['activity'] ?? ''));
$destination = trim((string) ($_POST['destination'] ?? $_GET['destination'] ?? ''));
$date = trim((string) ($_POST['date'] ?? ''));
$people = trim((string) ($_POST['people'] ?? '2'));
$name = trim((string) ($_POST['name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$notes = trim((string) ($_POST['notes'] ?? ''));

$errors = [];
$savedBooking = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(
        (string) $_SESSION['eh_csrf'],
        (string) ($_POST['_token'] ?? '')
    )) {
        $errors[] = 'Sesi formulir berakhir. Muat ulang halaman dan coba kembali.';
    }

    if ($activity === '' || strlen($activity) > 100) {
        $errors[] = 'Pilih pengalaman yang ingin direncanakan.';
    }

    if ($destination === '' || strlen($destination) > 160) {
        $errors[] = 'Masukkan destinasi yang ingin dikunjungi.';
    }

    $dateObject = DateTime::createFromFormat('Y-m-d', $date);

    if (
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $date ||
        $date < date('Y-m-d')
    ) {
        $errors[] = 'Pilih tanggal perjalanan yang valid dan tidak berada di masa lalu.';
    }

    if (
        filter_var($people, FILTER_VALIDATE_INT) === false ||
        (int) $people < 1 ||
        (int) $people > 100
    ) {
        $errors[] = 'Jumlah peserta harus antara 1 sampai 100 orang.';
    }

    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Nama pemesan wajib diisi (maksimal 100 karakter).';
    }

    $normalizedPhone = eh_normalize_phone($phone);

    if (!preg_match('/^(\+?62|0)8[1-9][0-9]{6,11}$/', $normalizedPhone)) {
        $errors[] = 'Masukkan nomor WhatsApp Indonesia yang valid.';
    }

    if (strlen($notes) > 1000) {
        $errors[] = 'Catatan maksimal 1.000 karakter.';
    }

    if (!$errors) {
        $payload = [
            'destination_name' => $destination,
            'activity' => $activity,
            'travel_date' => $date,
            'participant_count' => (int) $people,
            'customer_name' => $name,
            'customer_phone' => $normalizedPhone,
            'notes' => $notes,
        ];

        $result = eh_api_request($apiUrl, $payload);

        if ($result['success']) {
            $bookingData = $result['data'];

            $savedBooking = [
                'id' => $bookingData['reference_code'] ?? '',
                'activity' => $activity,
                'destination' => $destination,
                'date' => $date,
                'people' => (int) $people,
                'name' => $name,
                'phone' => $normalizedPhone,
                'notes' => $notes,
                'status' => $bookingData['status'] ?? 'pending',
            ];
        } else {
            $errors[] = $result['message'];
        }
    }
}

$waMessage = '';

if ($savedBooking) {
    $waMessage =
        "Halo ExploreHub, saya {$savedBooking['name']} ingin menanyakan reservasi.\n\n" .
        "Kode: {$savedBooking['id']}\n" .
        "Pengalaman: {$savedBooking['activity']}\n" .
        "Destinasi: {$savedBooking['destination']}\n" .
        "Tanggal: {$savedBooking['date']}\n" .
        "Peserta: {$savedBooking['people']} orang\n" .
        "Nomor saya: {$savedBooking['phone']}\n" .
        "Catatan: " . ($savedBooking['notes'] ?: '-') .
        "\n\nMohon informasi ketersediaan dan detail selanjutnya. Terima kasih.";
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Rencanakan Perjalanan | ExploreHub</title>
  <meta name="description" content="Rencanakan pengalaman perjalanan di Indonesia bersama ExploreHub. Kirim permintaan reservasi dan lanjutkan konfirmasi melalui WhatsApp.">
  <link rel="canonical" href="booking.php">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="booking-page">
  <header class="booking-nav">
    <a class="brand light-brand" href="index.php">
      <span class="brand-mark">EH</span>
      <span>Explore<span>Hub</span></span>
    </a>
    <nav>
      <a href="index.php">Beranda</a>
      <a href="maps.html">Peta</a>
      <a href="index.php#pengalaman">Pengalaman</a>
    </nav>
    <a class="whatsapp-top" href="https://wa.me/<?= eh_escape($whatsappNumber) ?>" target="_blank" rel="noopener noreferrer">WhatsApp ExploreHub</a>
  </header>

  <main class="booking-main">
    <section class="booking-intro">
      <p class="eyebrow">MULAI PERJALANANMU</p>
      <h1>Rencanakan perjalanan<br><em>tanpa ribet.</em></h1>
      <p>Ceritakan rencana perjalananmu. Kami akan membantu menghubungkanmu dengan informasi pengalaman dan langkah konfirmasi berikutnya.</p>
      <div class="booking-trust">
        <span>01 Pilih pengalaman</span>
        <span>02 Kirim permintaan</span>
        <span>03 Konfirmasi</span>
      </div>
    </section>

    <section class="booking-card">
      <div class="booking-card-top">
        <div>
          <small>EXPLOREHUB JOURNEY PLANNER</small>
          <h2><?= $savedBooking ? 'Permintaan tersimpan' : 'Mulai rencanakan' ?></h2>
        </div>
        <span class="status-pill">● <?= $savedBooking ? 'Tersimpan' : 'Form aktif' ?></span>
      </div>

      <?php if ($errors): ?>
        <div class="php-alert" role="alert">
          <strong>Periksa kembali:</strong>
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?= eh_escape($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($savedBooking): ?>
        <div class="booking-success">
          <span class="success-icon">✓</span>
          <div>
            <small>KODE PERMINTAAN <?= eh_escape($savedBooking['id']) ?></small>
            <h3>Terima kasih, <?= eh_escape($savedBooking['name']) ?>.</h3>
            <p>Permintaan perjalananmu sudah tersimpan. Ini belum merupakan tiket atau konfirmasi ketersediaan. Hubungi ExploreHub melalui WhatsApp untuk melanjutkan.</p>
            <p>
              <strong><?= eh_escape($savedBooking['activity']) ?></strong>
              · <?= eh_escape($savedBooking['destination']) ?><br>
              <?= eh_escape($savedBooking['date']) ?>
              · <?= eh_escape($savedBooking['people']) ?> peserta
            </p>
            <a class="button button-green"
               href="https://wa.me/<?= eh_escape($whatsappNumber) ?>?text=<?= rawurlencode($waMessage) ?>"
               target="_blank" rel="noopener noreferrer">
              Lanjutkan ke WhatsApp →
            </a>
            <p><a href="booking.php">Buat permintaan lain</a></p>
          </div>
        </div>
      <?php else: ?>
        <form id="bookingForm" method="post" action="booking.php">
          <input type="hidden" name="_token" value="<?= eh_escape($_SESSION['eh_csrf']) ?>">

          <div class="form-group full">
            <label for="activity">Pengalaman</label>
            <select id="activity" name="activity" required>
              <option value="">Pilih pengalaman</option>
              <?php foreach ($activities as $item): ?>
                <option value="<?= eh_escape($item) ?>" <?= $activity === $item ? 'selected' : '' ?>>
                  <?= eh_escape($item) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label for="destination">Destinasi</label>
              <input id="destination" name="destination" type="text" maxlength="160" placeholder="Kota / daerah" value="<?= eh_escape($destination) ?>" required>
            </div>

            <div class="form-group">
              <label for="date">Tanggal perjalanan</label>
              <input id="date" name="date" type="date" min="<?= date('Y-m-d') ?>" value="<?= eh_escape($date) ?>" required>
            </div>

            <div class="form-group">
              <label for="people">Jumlah peserta</label>
              <input id="people" name="people" type="number" min="1" max="100" value="<?= eh_escape($people) ?>" required>
            </div>

            <div class="form-group">
              <label for="name">Nama pemesan</label>
              <input id="name" name="name" type="text" maxlength="100" placeholder="Nama lengkap" value="<?= eh_escape($name) ?>" required>
            </div>

            <div class="form-group">
              <label for="phone">Nomor WhatsApp</label>
              <input id="phone" name="phone" type="tel" inputmode="tel" placeholder="08xxxxxxxxxx" value="<?= eh_escape($phone) ?>" required>
            </div>

            <div class="form-group">
              <label for="notes">Catatan <span>(opsional)</span></label>
              <input id="notes" name="notes" type="text" maxlength="1000" placeholder="Contoh: kebutuhan khusus" value="<?= eh_escape($notes) ?>">
            </div>
          </div>

          <button class="submit-booking" type="submit">
            Kirim permintaan perjalanan →
          </button>
          <p class="form-note">
            Permintaan akan disimpan ke database ExploreHub. Ketersediaan, harga akhir, dan detail perjalanan dikonfirmasi terpisah melalui WhatsApp.
          </p>
        </form>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
