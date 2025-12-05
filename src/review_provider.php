<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';

if (!isset($_GET['order_id'])) {
    header('Location: my_orders.php');
    exit;
}
$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Cek apakah order milik user dan status selesai
$sql = "SELECT o.*, s.provider_id FROM orders o JOIN services s ON o.service_id = s.id WHERE o.id = ? AND o.user_id = ? AND o.status = 'completed'";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    header('Location: my_orders.php');
    exit;
}
// Ambil provider_id dan service_id dari order
$order = $result->fetch_assoc();
$provider_id = $order['provider_id'];
$service_id = $order['service_id'];

// Jika sudah pernah review, redirect
$sql = "SELECT * FROM reviews WHERE order_id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $order_id, $user_id);
$stmt->execute();
$reviewed = $stmt->get_result()->num_rows > 0;
if ($reviewed) {
    header('Location: my_orders.php?success=reviewed');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating']);
    $review = trim($_POST['review']);
    $sql = "INSERT INTO reviews (provider_id, user_id, order_id, service_id, rating, review, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iiiiss', $provider_id, $user_id, $order_id, $service_id, $rating, $review);
    if ($stmt->execute()) {
        header('Location: my_orders.php?success=reviewed');
        exit;
    } else {
        $error = "Gagal menyimpan review.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Beri Rating Provider</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #fff 30%, #d32f2f 100%); min-height: 100vh; }
        .star-rating .bi-star { font-size: 2rem; color: #ffc107; cursor: pointer; }
        .star-rating .bi-star-fill { color: #ffc107; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg mb-4" style="background:#d32f2f;box-shadow:0 2px 8px rgba(211,47,47,0.08);">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold text-white" style="font-size:1.5rem;"><i class="bi bi-person-circle me-2"></i>User GoService</span>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center gap-2">
                    <li class="nav-item">
                        <a href="user_dashboard.php" class="btn btn-outline-light fw-bold"><i class="bi bi-house-door me-1"></i>Dashboard</a>
                    </li>  
                    <li class="nav-item">
                        <a href="services_list.php" class="btn btn-outline-light fw-bold"><i class="bi bi-search me-1"></i>Cari Layanan</a>
                    </li>   
                    <li class="nav-item">
                        <a href="my_orders.php" class="btn btn-outline-light fw-bold"><i class="bi bi-list-check me-1"></i>Pesanan Saya</a>
                    </li>
                    <li class="nav-item">
                        <a href="user_chat.php" class="btn btn-outline-light fw-bold"><i class="bi bi-chat-dots me-1"></i>Chat dengan Provider</a>
                    </li>
                    <li class="nav-item">
                        <a href="edit_user_profile.php" class="btn btn-outline-light fw-bold"><i class="bi bi-pencil-square me-1"></i>Edit Profil</a>
                    </li>
                    <li class="nav-item">
                        <a href="../views/login.php" class="btn btn-secondary fw-bold"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container py-5" style="max-width:900px;">
        <div class="card p-4 shadow-lg" style="border-radius:1.5rem;">
            <h2 class="mb-4 text-center">Beri Rating Provider</h2>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="mb-3 star-rating">
                    <label class="form-label">Rating (1-5)</label><br>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" style="display:none;">
                        <label for="star<?= $i ?>">
                            <i class="bi bi-star" id="star-icon-<?= $i ?>"></i>
                        </label>
                    <?php endfor; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label">Review</label>
                    <textarea name="review" class="form-control" rows="4" required></textarea>
                </div>
                <button type="submit" class="btn btn-danger">Kirim Review</button>
                <a href="my_orders.php" class="btn btn-secondary ms-2">Batal</a>
            </form>
        </div>
    </div>
<!-- Bootstrap Icons sudah diimpor via CSS di atas -->
<script>
    // Star rating interaktif
    document.querySelectorAll('.star-rating label').forEach(function(label, idx) {
        label.addEventListener('click', function() {
            document.querySelectorAll('.star-rating i').forEach(function(star, i) {
                star.className = i <= idx ? 'bi bi-star-fill' : 'bi bi-star';
            });
        });
    });
</script>
</body>
</html>
