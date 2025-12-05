<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';
// Inisialisasi badge notifikasi admin
$notif_admin_unread = 0;
$result_notif = $conn->query("SELECT COUNT(*) FROM notifications_admin WHERE is_read = 0");
if ($result_notif) {
    $notif_admin_unread = $result_notif->fetch_row()[0];
}
// Handle Create User
$createError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $new_username = trim($_POST['new_username']);
    $new_password = $_POST['new_password'];
    $new_role = $_POST['new_role'];
    if ($new_username && $new_password && $new_role) {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt->bind_param('sss', $new_username, $hashed, $new_role);
        if (!$stmt->execute()) {
            $createError = 'Gagal menambah user: ' . $stmt->error;
        }
        $stmt->close();
        header('Location: manage_all_users.php');
        exit;
    } else {
        $createError = 'Semua field harus diisi!';
    }
}

// Handle Delete User
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    if ($del_id !== $_SESSION['user_id']) { // Prevent self-delete
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param('i', $del_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: manage_all_users.php');
    exit;
}

// Handle Update User
$editError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $edit_id = intval($_POST['edit_id']);
    $edit_username = trim($_POST['edit_username']);
    $edit_role = $_POST['edit_role'];
    $edit_password = $_POST['edit_password'];
    if ($edit_username && $edit_role) {
        if ($edit_password) {
            $hashed = password_hash($edit_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET username=?, password=?, role=? WHERE id=?");
            $stmt->bind_param('sssi', $edit_username, $hashed, $edit_role, $edit_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username=?, role=? WHERE id=?");
            $stmt->bind_param('ssi', $edit_username, $edit_role, $edit_id);
        }
        if (!$stmt->execute()) {
            $editError = 'Gagal update user: ' . $stmt->error;
        }
        $stmt->close();
        header('Location: manage_all_users.php');
        exit;
    } else {
        $editError = 'Username dan role harus diisi!';
    }
}

$sql = "SELECT id, username, role FROM users ORDER BY role, username";
$result = $conn->query($sql);

// Untuk modal edit
$editUser = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE id = ?");
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $editUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manajemen Semua Pengguna</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #fff 30%, #d32f2f 100%); min-height: 100vh; }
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
        .table thead { background: #d32f2f; color: #fff; }
        .badge-admin { background: #1976d2; }
        .badge-provider { background: #388e3c; }
        .badge-user { background: #d32f2f; }
    </style>
</head>
<body>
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
                        <a class="nav-link active" href="manage_all_users.php"><i class="bi bi-people me-1"></i>Data Pengguna</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_services.php"><i class="bi bi-briefcase me-1"></i>Kelola Layanan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="edit_admin_profile.php"><i class="bi bi-pencil-square me-1"></i>Edit Profil</a>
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
<div class="container py-5">
    <h2 class="mb-4 text-center">Daftar Semua Pengguna</h2>

    <!-- Form Tambah User -->
    <div class="card mb-4 mx-auto" style="max-width:500px;">
        <div class="card-body">
            <h5 class="card-title mb-3">Tambah Pengguna Baru</h5>
            <?php if ($createError): ?>
                <div class="alert alert-danger py-2"><?= $createError ?></div>
            <?php endif; ?>
            <form method="post" class="row g-2">
                <div class="col-12">
                    <input type="text" name="new_username" class="form-control" placeholder="Username" required>
                </div>
                <div class="col-12">
                    <input type="password" name="new_password" class="form-control" placeholder="Password" required>
                </div>
                <div class="col-12">
                    <select name="new_role" class="form-select" required>
                        <option value="">Pilih Role</option>
                        <option value="admin">Admin</option>
                        <option value="provider">Provider</option>
                        <option value="user">User</option>
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button type="submit" name="add_user" class="btn btn-success"><i class="bi bi-plus-circle"></i> Tambah</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel User -->
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td>
                            <?php if ($row['role'] === 'admin'): ?>
                                <span class="badge badge-admin">Admin</span>
                            <?php elseif ($row['role'] === 'provider'): ?>
                                <span class="badge badge-provider">Provider</span>
                            <?php else: ?>
                                <span class="badge badge-user">User</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?edit=<?= $row['id'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i> Edit</a>
                            <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                <a href="?delete=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus user ini?')"><i class="bi bi-trash"></i> Hapus</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Edit User (inline, tampil jika ada ?edit=) -->
    <?php if ($editUser): ?>
        <div class="modal fade show" style="display:block;background:rgba(0,0,0,0.5);" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Pengguna</h5>
                            <a href="manage_all_users.php" class="btn-close"></a>
                        </div>
                        <div class="modal-body">
                            <?php if ($editError): ?>
                                <div class="alert alert-danger py-2"><?= $editError ?></div>
                            <?php endif; ?>
                            <input type="hidden" name="edit_id" value="<?= $editUser['id'] ?>">
                            <div class="mb-2">
                                <label class="form-label">Username</label>
                                <input type="text" name="edit_username" class="form-control" value="<?= htmlspecialchars($editUser['username']) ?>" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Role</label>
                                <select name="edit_role" class="form-select" required>
                                    <option value="admin" <?= $editUser['role']==='admin'?'selected':'' ?>>Admin</option>
                                    <option value="provider" <?= $editUser['role']==='provider'?'selected':'' ?>>Provider</option>
                                    <option value="user" <?= $editUser['role']==='user'?'selected':'' ?>>User</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Password Baru (kosongkan jika tidak ganti)</label>
                                <input type="password" name="edit_password" class="form-control" placeholder="Password baru">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" name="edit_user" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                            <a href="manage_all_users.php" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>document.body.style.overflow='hidden';</script>
    <?php endif; ?>
</div>
</body>
</html>
