<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';
$notif_admin_unread = 0;
$result_notif = $conn->query("SELECT COUNT(*) FROM notifications_admin WHERE is_read = 0");
if ($result_notif) {
    $notif_admin_unread = $result_notif->fetch_row()[0];
}
$admin_id = $_SESSION['user_id'];
// Cek kolom
$col_check = $conn->query("SHOW COLUMNS FROM users LIKE 'email'");
if ($col_check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN email VARCHAR(100), ADD COLUMN phone VARCHAR(30), ADD COLUMN bio TEXT, ADD COLUMN foto_profil VARCHAR(255)");
}
$profile = $conn->query("SELECT username, email, phone, bio, foto_profil FROM users WHERE id = $admin_id")->fetch_assoc();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_profile'])) {
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $phone = $conn->real_escape_string($_POST['phone'] ?? '');
    $bio = $conn->real_escape_string($_POST['bio'] ?? '');
    $foto_profil = $profile['foto_profil'] ?? '';
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
        $target_dir = '../public/uploads/';
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $ext = pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION);
        $filename = 'admin_' . $admin_id . '_' . time() . '.' . $ext;
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES['foto_profil']['tmp_name'], $target_file)) {
            $foto_profil = 'public/uploads/' . $filename;
        }
    }
    $conn->query("UPDATE users SET email='$email', phone='$phone', bio='$bio', foto_profil='$foto_profil' WHERE id = $admin_id");
    header('Location: admin_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Profil Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .navbar {
            background: #d32f2f;
            box-shadow: 0 2px 8px rgba(211, 47, 47, 0.08);
        }
        .navbar-brand,
        .nav-link {
            color: #fff !important;
            font-weight: 500;
        }
        .navbar-brand {
            font-size: 1.6rem;
            letter-spacing: 1px;
        }
        .navbar .nav-link {
            transition: background 0.2s, color 0.2s;
            border-radius: 6px;
            margin-left: 6px;
        }
        .navbar .nav-link:hover,
        .navbar .nav-link.active {
            background: #fff2f2;
            color: #d32f2f !important;
        }
    </style>
</head>
<body style="background: linear-gradient(135deg, #fff 30%, #d32f2f 100%); min-height:100vh;">
    <nav class="navbar navbar-expand-lg mb-4">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-3" href="../src/jasa.php">
                <img src="../public/logo_GoService.png" alt="GoService Logo" style="height:36px;width:auto;object-fit:contain;display:inline-block;vertical-align:middle;margin-right:10px;">
                <span><i class="bi bi-lightning-charge-fill me-2"></i>Admin GoService</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="admin_dashboard.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_all_users.php"><i class="bi bi-people me-1"></i>Data Pengguna</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_services.php"><i class="bi bi-briefcase me-1"></i>Kelola Layanan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="edit_admin_profile.php"><i class="bi bi-pencil-square me-1"></i>Edit Profil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_dashboard.php?readnotif=1"><i class="bi bi-bell me-1"></i>Notifikasi <span class="badge bg-danger align-top ms-1" style="font-size:0.8em;vertical-align:top;"><?= $notif_admin_unread ?></span></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../views/login.php"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container d-flex justify-content-center align-items-center" style="min-height:100vh;">
        <div class="card p-5 w-100 shadow-lg" style="max-width:500px; border-radius:24px;">
            <h3 class="mb-4 text-danger"><i class="bi bi-person-lines-fill me-2"></i>Edit Profil Admin</h3>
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
                <button type="submit" class="btn btn-danger px-4">Simpan Profil</button>
                <a href="admin_dashboard.php" class="btn btn-secondary ms-2">Kembali</a>
            </form>
        </div>
    </div>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
