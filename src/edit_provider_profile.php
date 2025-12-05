<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'provider') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';
$provider_id = $_SESSION['user_id'];
$profile = $conn->query("SELECT username, email, phone, bio, portfolio FROM users WHERE id = $provider_id")->fetch_assoc();
// Cek kolom foto_profil
$col_check = $conn->query("SHOW COLUMNS FROM users LIKE 'foto_profil'");
if ($col_check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN foto_profil VARCHAR(255)");
}
$profile = $conn->query("SELECT username, email, phone, bio, portfolio, foto_profil FROM users WHERE id = $provider_id")->fetch_assoc();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_profile'])) {
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $phone = $conn->real_escape_string($_POST['phone'] ?? '');
    $bio = $conn->real_escape_string($_POST['bio'] ?? '');
    $portfolio = $conn->real_escape_string($_POST['portfolio'] ?? '');
    $foto_profil = $profile['foto_profil'] ?? '';
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
        $target_dir = '../public/uploads/';
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $ext = pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION);
        $filename = 'provider_' . $provider_id . '_' . time() . '.' . $ext;
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_file)) {
            $foto_profil = 'public/uploads/' . $filename;
        }
    }
    $conn->query("UPDATE users SET email='$email', phone='$phone', bio='$bio', portfolio='$portfolio', foto_profil='$foto_profil' WHERE id = $provider_id");
    header('Location: provider_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Profil & Portofolio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background: linear-gradient(135deg, #fff 30%, #d32f2f 100%); min-height:100vh;">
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
    <div class="container d-flex justify-content-center align-items-center" style="min-height:100vh;">
        <div class="card p-5 w-100 shadow-lg" style="max-width:500px; border-radius:24px;">
            <h3 class="mb-4 text-danger"><i class="bi bi-person-lines-fill me-2"></i>Edit Profil & Portofolio</h3>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="edit_profile" value="1">
                <div class="mb-3 text-center">
                    <?php if (!empty($profile['foto_profil'])): ?>
                        <img src="../<?= $profile['foto_profil'] ?>" alt="Foto Profil" class="rounded-circle mb-2" style="width:100px;height:100px;object-fit:cover;border:2px solid #d32f2f;">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($profile['username']) ?>&background=d32f2f&color=fff&size=100" alt="Foto Profil" class="rounded-circle mb-2" style="width:100px;height:100px;object-fit:cover;border:2px solid #d32f2f;">
                    <?php endif; ?>
                    <div class="mt-2">
                        <input type="file" name="foto_profil" accept="image/*" class="form-control">
                        <small class="text-muted">Format: JPG, PNG. Maks 2MB.</small>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($profile['email'] ?? '') ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">No. Telepon</label>
                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label">Bio / Deskripsi Singkat</label>
                    <textarea name="bio" class="form-control" rows="2"><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">Portofolio (link, sertifikat, dsb)</label>
                    <textarea name="portfolio" class="form-control" rows="2"><?= htmlspecialchars($profile['portfolio'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-danger px-4">Simpan Profil</button>
                <a href="provider_dashboard.php" class="btn btn-secondary ms-2">Kembali</a>
            </form>
        </div>
    </div>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
