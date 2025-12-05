<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'provider') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';
// Ambil notifikasi terbaru & jumlah belum dibaca untuk provider
$provider_id = $_SESSION['user_id'];
$notif_result = $conn->query("SELECT id, message, created_at, is_read FROM notifications WHERE user_id = $provider_id ORDER BY created_at DESC LIMIT 5");
$notif_unread = $conn->query("SELECT COUNT(*) FROM notifications WHERE user_id = $provider_id AND is_read = 0")->fetch_row()[0];

// Fitur 2: Status Ketersediaan Provider
// Cek apakah kolom is_available sudah ada
$col_check = $conn->query("SHOW COLUMNS FROM users LIKE 'is_available'");
if ($col_check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN is_available TINYINT(1) DEFAULT 1");
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_available'])) {
    $new_status = $_POST['toggle_available'] == '1' ? 0 : 1;
    $conn->query("UPDATE users SET is_available = $new_status WHERE id = $provider_id");
    header('Location: provider_dashboard.php');
    exit;
}
$avail = $conn->query("SELECT is_available FROM users WHERE id = $provider_id")->fetch_assoc()['is_available'];

// Fitur 5: Edit Profil & Portofolio Provider
$profile = $conn->query("SELECT username, email, phone, bio, portfolio FROM users WHERE id = $provider_id")->fetch_assoc();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_profile'])) {
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $phone = $conn->real_escape_string($_POST['phone'] ?? '');
    $bio = $conn->real_escape_string($_POST['bio'] ?? '');
    $portfolio = $conn->real_escape_string($_POST['portfolio'] ?? '');
    $conn->query("UPDATE users SET email='$email', phone='$phone', bio='$bio', portfolio='$portfolio' WHERE id = $provider_id");
    header('Location: provider_dashboard.php');
    exit;
}

// Fitur 3: Statistik Kinerja Provider
$total_accepted = $conn->query("SELECT COUNT(*) FROM orders WHERE assigned_provider_id = $provider_id AND status IN ('accepted','process','completed')")->fetch_row()[0];
$total_completed = $conn->query("SELECT COUNT(*) FROM orders WHERE assigned_provider_id = $provider_id AND status = 'completed'")->fetch_row()[0];
$total_income = $conn->query("SELECT SUM(s.harga) FROM orders o JOIN services s ON o.service_id = s.id WHERE o.assigned_provider_id = $provider_id AND o.status = 'completed'")->fetch_row()[0] ?? 0;

// Fitur 4: Ulasan & Rating Provider
$rating_row = $conn->query("SELECT AVG(rating) as avg_rating, COUNT(*) as total_review FROM reviews WHERE provider_id = $provider_id")->fetch_assoc();
$avg_rating = $rating_row['avg_rating'] ? round($rating_row['avg_rating'],2) : 0;
$total_review = $rating_row['total_review'];
$reviews = $conn->query("SELECT r.rating, r.review, r.created_at, u.username FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.provider_id = $provider_id ORDER BY r.created_at DESC LIMIT 5");

// Tandai sudah dibaca jika ada aksi POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $provider_id AND is_read = 0");
    header('Location: provider_dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Penyedia Jasa Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
			background: linear-gradient(135deg, #fff 30%, #d32f2f 100%);
			min-height: 100vh;
		}
        .card {
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.10);
        }
        .btn-red {
            background: #d32f2f;
            color: #fff;
            font-weight: bold;
        }
        .btn-red:hover {
            background: #b71c1c;
            color: #fff;
        }
        h2 {
            color: #d32f2f;
            font-weight: bold;
            text-align: center;
        }
        ul {
            list-style: none;
            padding: 0;
        }
        li {
            margin-bottom: 18px;
        }
        a {
            text-decoration: none;
        }
    </style>
</head>
<body>
<?php
// Fitur 1: Riwayat notifikasi lengkap
if (isset($_GET['allnotif']) && $_GET['allnotif'] == '1') {
    echo '<div class="container mt-5"><div class="card p-4 mx-auto" style="max-width:600px;">';
    echo '<h3 class="mb-3 text-danger"><i class="bi bi-bell-fill me-2"></i>Riwayat Notifikasi</h3>';
    $all_notif = $conn->query("SELECT message, created_at, is_read FROM notifications WHERE user_id = $provider_id ORDER BY created_at DESC");
    if ($all_notif && $all_notif->num_rows > 0) {
        echo '<ul class="list-group mb-3">';
        while($notif = $all_notif->fetch_assoc()) {
            echo '<li class="list-group-item d-flex justify-content-between align-items-start '.($notif['is_read'] ? '' : 'bg-warning-subtle').'">';
            echo '<div><i class="bi bi-info-circle-fill text-danger me-1"></i> '.htmlspecialchars($notif['message']).'</div>';
            echo '<small class="text-muted ms-2">'.date('d/m/Y H:i', strtotime($notif['created_at'])).'</small>';
            echo '</li>';
        }
        echo '</ul>';
    } else {
        echo '<div class="alert alert-secondary">Belum ada notifikasi.</div>';
    }
    echo '<a href="provider_dashboard.php" class="btn btn-danger"><i class="bi bi-arrow-left"></i> Kembali ke Dashboard</a>';
    echo '</div></div>';
    exit;
}
?>
    <nav class="navbar navbar-expand-lg mb-4" style="background:#d32f2f;box-shadow:0 2px 8px rgba(211,47,47,0.08);">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold text-white" style="font-size:1.5rem;"><i class="bi bi-person-badge me-2"></i>Provider GoService</span>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center gap-2">
                    <li class="nav-item">
                        <a href="provider_dashboard.php" class="btn btn-outline-light fw-bold"><i class="bi bi-house-door me-1"></i>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a href="my_services.php" class="btn btn-outline-light fw-bold"><i class="bi bi-briefcase me-1"></i>Layanan Saya</a>
                    </li>
                    <li class="nav-item">
                        <a href="orders_for_me.php" class="btn btn-outline-light fw-bold"><i class="bi bi-inbox me-1"></i>Pesanan Masuk</a>
                    </li>
                    <li class="nav-item">
                        <a href="provider_chat.php" class="btn btn-outline-light fw-bold"><i class="bi bi-chat-dots me-1"></i>Chat dengan User</a>
                    </li>
                    <li class="nav-item">
                        <a href="edit_provider_profile.php" class="btn btn-outline-light fw-bold"><i class="bi bi-pencil-square me-1"></i>Edit Profil</a>
                    </li>
                    <li class="nav-item">
                        <a href="../views/login.php" class="btn btn-secondary fw-bold"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-lg border-0 mb-4" style="border-radius:2rem;">
                    <div class="card-body p-4">
                        <h2 class="mb-4 fw-bold text-danger text-center" style="font-size:2rem;">Riwayat Pesanan Layanan</h2>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle" style="font-size:1.1rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Nama User</th>
                                        <th>Layanan</th>
                                        <th>Status</th>
                                        <th>Tanggal Pesan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $sql = "SELECT o.*, s.nama_layanan, u.username as user FROM orders o JOIN services s ON o.service_id = s.id JOIN users u ON o.user_id = u.id WHERE s.provider_id = $provider_id ORDER BY o.tanggal_pesan DESC";
                                    $result = $conn->query($sql);
                                    $no = 1;
                                    while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($row['user']) ?></td>
                                        <td><?= htmlspecialchars($row['nama_layanan']) ?></td>
                                        <td>
                                            <?php if ($row['status'] === 'pending'): ?>
                                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                                            <?php elseif ($row['status'] === 'accepted'): ?>
                                                <span class="badge bg-primary"><i class="bi bi-check2 me-1"></i>Accepted</span>
                                            <?php elseif ($row['status'] === 'completed'): ?>
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Completed</span>
                                            <?php elseif ($row['status'] === 'cancelled'): ?>
                                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Cancelled</span>
                                            <?php elseif ($row['status'] === 'process'): ?>
                                                <span class="badge bg-info text-dark"><i class="bi bi-arrow-repeat me-1"></i>Process</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($row['status']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><i class="bi bi-calendar-event me-1"></i><?= htmlspecialchars($row['tanggal_pesan'] ?? $row['jadwal']) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="card border-0 shadow-sm p-4 mb-4" style="border-radius:2rem;">
                    <h4 class="mb-3 text-danger"><i class="bi bi-star-fill me-2"></i>Ulasan & Rating</h4>
                    <div class="mb-2">
                        <span class="fs-4 fw-bold text-warning">
                            <?php for($i=1;$i<=5;$i++): ?>
                                <i class="bi bi-star<?= $i <= round($avg_rating) ? '-fill' : '' ?>"></i>
                            <?php endfor; ?>
                        </span>
                        <span class="ms-2">Rata-rata: <b><?= $avg_rating ?></b> / 5 (<?= $total_review ?> ulasan)</span>
                    </div>
                    <ul class="list-group mt-3">
                        <?php if ($reviews && $reviews->num_rows > 0): ?>
                            <?php while($rev = $reviews->fetch_assoc()): ?>
                                <li class="list-group-item">
                                    <div class="d-flex align-items-center mb-1">
                                        <span class="me-2 text-warning">
                                            <?php for($i=1;$i<=5;$i++): ?>
                                                <i class="bi bi-star<?= $i <= $rev['rating'] ? '-fill' : '' ?>"></i>
                                            <?php endfor; ?>
                                        </span>
                                        <b><?= htmlspecialchars($rev['username']) ?></b>
                                        <span class="ms-auto text-muted" style="font-size:0.9em;">
                                            <?= date('d/m/Y', strtotime($rev['created_at'])) ?>
                                        </span>
                                    </div>
                                    <div><?= htmlspecialchars($rev['review']) ?></div>
                                </li>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <li class="list-group-item text-muted">Belum ada ulasan.</li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
