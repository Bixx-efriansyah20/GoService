<?php
session_start();
require_once '../config/db.php';
// Ambil id layanan jika ada
$service_id = isset($_GET['service_id']) ? intval($_GET['service_id']) : 0;
$service = null;
if ($service_id) {
    $stmt = $conn->prepare("SELECT s.*, u.username as provider_name FROM services s JOIN users u ON s.provider_id = u.id WHERE s.id = ?");
    $stmt->bind_param('i', $service_id);
    $stmt->execute();
    $service = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
// Ambil data profil user jika sudah login
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$profile = null;
if ($user_id) {
    $profile_result = $conn->query("SELECT username, email, phone FROM users WHERE id = $user_id");
    $profile = $profile_result ? $profile_result->fetch_assoc() : null;
}

$showLoginPopup = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$user_id) {
    $showLoginPopup = true;
}
// Proses order
$success = false;
$already_ordered = false;
if ($user_id && $service_id) {
    // Cek apakah user sudah pernah memesan layanan ini
    $cek_order = $conn->prepare("SELECT id FROM orders WHERE user_id = ? AND service_id = ?");
    $cek_order->bind_param('ii', $user_id, $service_id);
    $cek_order->execute();
    $cek_order->store_result();
    if ($cek_order->num_rows > 0) {
        $already_ordered = true;
    }
    $cek_order->close();
}
if (!$already_ordered && $_SERVER['REQUEST_METHOD'] === 'POST' && $service_id && $user_id) {
    $nama_pemesan = $_POST['nama_pemesan'] ?? ($profile['username'] ?? '');
    $email = $_POST['email'] ?? ($profile['email'] ?? '');
    $telepon = $_POST['telepon'] ?? ($profile['phone'] ?? '');
    $jenis_layanan = isset($_POST['jenis_layanan']) ? $_POST['jenis_layanan'] : '';
    $jadwal = $_POST['jadwal'] ?? '';
    $lokasi = $_POST['lokasi'] ?? '';
    $metode_kontak = $_POST['metode_kontak'] ?? '';
    $informasi_tambahan = $_POST['informasi_tambahan'] ?? '';
    $status = 'pending';
    $sql = "INSERT INTO orders (user_id, service_id, nama_pemesan, email, telepon, jenis_layanan, jadwal, lokasi, informasi_tambahan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iissssssss', $user_id, $service_id, $nama_pemesan, $email, $telepon, $jenis_layanan, $jadwal, $lokasi, $informasi_tambahan, $status);
    if ($stmt->execute()) {
        $success = true;
        // Pop up Bootstrap untuk order berhasil (match login popup style)
        echo '<div class="modal fade show" style="display:block;background:rgba(0,0,0,0.3);" tabindex="-1">';
        echo '  <div class="modal-dialog modal-dialog-centered">';
        echo '    <div class="modal-content">';
        echo '      <div class="modal-header">';
        echo '        <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Order Berhasil</h5>';
        echo '      </div>';
        echo '      <div class="modal-body text-center">';
        echo '        <p>Order Anda berhasil dikirim.<br>Anda akan dialihkan ke halaman jasa...</p>';
        echo '      </div>';
        echo '    </div>';
        echo '  </div>';
        echo '</div>';
        echo '<script>document.body.style.overflow="hidden";setTimeout(function(){ window.location.href = "jasa.php"; }, 2000);</script>';
        // Notifikasi admin
        $serviceInfo = $conn->query("SELECT nama_layanan FROM services WHERE id = $service_id")->fetch_assoc();
        $userInfo = $conn->query("SELECT username FROM users WHERE id = $user_id")->fetch_assoc();
        $order_id = $stmt->insert_id;
        $notifMsg = "Pesanan baru: layanan '" . $serviceInfo['nama_layanan'] . "' oleh user '" . $userInfo['username'] . "'.";
        $conn->query("INSERT INTO notifications_admin (message, order_id, user_id) VALUES ('" . $conn->real_escape_string($notifMsg) . "', $order_id, $user_id)");
    } else {
        $error = 'Gagal melakukan order. Silakan coba lagi.';
    }
    $stmt->close();
    // Jangan exit, biarkan HTML utama tetap dirender agar style Bootstrap tetap aktif
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Formulir Order Jasa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body {
			background: linear-gradient(135deg, #fff 30%, #d32f2f 100%);
			min-height: 100vh;
		}
        .order-container {
            max-width: 600px;
            margin: 40px auto;
            background: rgba(255,255,255,0.95);
            border-radius: 1.5rem;
            box-shadow: 0 6px 24px rgba(211,47,47,0.10);
            padding: 2.5rem 2rem 2rem 2rem;
        }
        .order-header {
            color: #d32f2f;
            font-weight: bold;
            text-align: center;
            margin-bottom: 2rem;
            letter-spacing: 1px;
        }
        .order-info {
            background: #e3f2fd;
            border-radius: 0.75rem;
            padding: 1rem 1.2rem;
            margin-bottom: 1.5rem;
            font-size: 1.05rem;
        }
        .form-label {
            font-weight: 500;
        }
        .form-check-label {
            font-weight: 400;
        }
        .btn-order {
            background: #d32f2f;
            color: #fff;
            border-radius: 2rem;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: background 0.2s;
        }
        .btn-order:hover {
            background: #b71c1c;
            color: #fff;
        }
        .form-control, .form-select {
            border-radius: 0.75rem;
        }
    </style>
</head>
<body>
<div class="order-container">
    <?php if ($showLoginPopup): ?>
    <div class="modal fade show" style="display:block;background:rgba(0,0,0,0.3);" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Login Diperlukan</h5>
                </div>
                <div class="modal-body text-center">
                    <p>Anda harus login terlebih dahulu untuk melakukan order layanan.</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <a href="../views/login.php" class="btn btn-danger">Login Sekarang</a>
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='services_list.php'">Batal</button>
                </div>
            </div>
        </div>
    </div>
    <script>document.body.style.overflow='hidden';</script>
    <?php endif; ?>
    <h2 class="order-header"><i class="bi bi-clipboard2-check"></i> Formulir Order Jasa</h2>
    <?php if ($service): ?>
        <div class="order-info d-flex align-items-center gap-3">
            <?php
            $imgSrc = '';
            $namaLayanan = strtolower($service['nama_layanan']);
            if (strpos($namaLayanan, 'ac') !== false) {
                $imgSrc = '../public/service_ac.jpg'; // Gambar teknisi AC
            } elseif (strpos($namaLayanan, 'instalasi kabel') !== false || strpos($namaLayanan, 'listrik') !== false) {
                $imgSrc = '../public/instalasi_listrik.jpg'; // Gambar teknisi listrik
            }
            ?>
            <?php if ($imgSrc): ?>
                    <img src="<?php echo $imgSrc; ?>" alt="Gambar Layanan" style="width:180px;height:180px;object-fit:cover;display:block;border-radius:16px 16px 0 0;box-shadow:0 2px 12px rgba(0,0,0,0.10);">
            <?php endif; ?>
                <div class="ms-3">
                <b>Layanan:</b> <?php echo htmlspecialchars($service['nama_layanan']); ?><br>
            </div>
        </div>
    <?php endif; ?>
    <?php 
    // Tentukan jenis layanan utama dari data layanan
    $jenisUtama = $service ? strtolower($service['nama_layanan']) : '';
    ?>
    <?php if ($already_ordered): ?>
        <div class="alert alert-warning text-center">Anda sudah pernah memesan layanan ini dan tidak dapat memesan kembali.</div>
        <a href="services_list.php" class="btn btn-outline-danger mt-3 w-100">&laquo; Kembali ke Daftar Jasa</a>
    <?php else: ?>
    <form method="POST" action="">
        <div class="mb-3">
            <label class="form-label">Nama Pemesan</label>
            <input type="text" class="form-control" name="nama_pemesan" value="<?php echo htmlspecialchars($profile['username'] ?? ''); ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" required>
            <!-- Input metode kontak dihapus karena tidak dibutuhkan -->
        </div>
        <div class="mb-3">
            <label class="form-label">Jenis Layanan *</label>
            <select class="form-select" name="jenis_layanan" required>
                <option value="">-- Pilih Jenis Layanan --</option>
                <?php if (strpos($jenisUtama, 'instalasi kabel') !== false): ?>
                    <option value="Instalasi Listrik Rumah">Instalasi Listrik Rumah</option>
                    <option value="Instalasi Listrik Gedung">Instalasi Listrik Gedung</option>
                    <option value="Pemasangan Panel Listrik">Pemasangan Panel Listrik</option>
                    <option value="Perbaikan / troubleshooting">Perbaikan / troubleshooting</option>
                    <option value="Lainnya">Lainnya</option>
                <?php else: ?>
                    <option value="Perbaikan AC Rumah">Perbaikan AC Rumah</option>
                    <option value="Perbaikan AC Gedung">Perbaikan AC Gedung</option>
                    <option value="Perbaikan AC Kantor">Perbaikan AC Kantor</option>
                    <option value="Lainnya">Lainnya</option>
                <?php endif; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Jadwal Pengerjaan *</label>
            <input type="datetime-local" class="form-control" name="jadwal" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Lokasi Proyek *</label>
            <input type="text" class="form-control" name="lokasi" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Informasi Tambahan</label>
            <textarea class="form-control" name="informasi_tambahan" rows="3"></textarea>
        </div>
        <button type="submit" class="btn btn-order w-100">Kirim Order</button>
        <a href="services_list.php" class="btn btn-outline-danger mt-3 w-100">&laquo; Kembali ke Daftar Jasa</a>
    </form>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
