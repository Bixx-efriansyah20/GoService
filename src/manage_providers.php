<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';
// Handle Create Provider
$createError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_provider'])) {
    $new_username = trim($_POST['new_username']);
    $new_password = $_POST['new_password'];
    $new_email = trim($_POST['new_email']);
    $new_business = trim($_POST['new_business']);
    $new_address = trim($_POST['new_address']);
    if ($new_username && $new_password) {
        $stmt = $conn->prepare("INSERT INTO providers (username, password, email, business_name, address) VALUES (?, ?, ?, ?, ?)");
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt->bind_param('sssss', $new_username, $hashed, $new_email, $new_business, $new_address);
        if (!$stmt->execute()) {
            $createError = 'Gagal menambah provider: ' . $stmt->error;
        } else {
            // Insert juga ke tabel users
            $stmt2 = $conn->prepare("INSERT INTO users (username, password, email, role, business_name, address) VALUES (?, ?, ?, 'provider', ?, ?)");
            $stmt2->bind_param('sssss', $new_username, $hashed, $new_email, $new_business, $new_address);
            $stmt2->execute();
            $stmt2->close();
        }
        $stmt->close();
        header('Location: manage_providers.php');
        exit;
    } else {
        $createError = 'Username dan password harus diisi!';
    }
}

// Handle Delete Provider
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM providers WHERE id = $id");
    header('Location: manage_providers.php');
    exit;
}

// Handle Update Provider
$editError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_provider'])) {
    $edit_id = intval($_POST['edit_id']);
    $edit_username = trim($_POST['edit_username']);
    $edit_email = trim($_POST['edit_email']);
    $edit_business = trim($_POST['edit_business']);
    $edit_address = trim($_POST['edit_address']);
    $edit_password = $_POST['edit_password'];
    if ($edit_username) {
        if ($edit_password) {
            $hashed = password_hash($edit_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE providers SET username=?, password=?, email=?, business_name=?, address=? WHERE id=?");
            $stmt->bind_param('sssssi', $edit_username, $hashed, $edit_email, $edit_business, $edit_address, $edit_id);
        } else {
            $stmt = $conn->prepare("UPDATE providers SET username=?, email=?, business_name=?, address=? WHERE id=?");
            $stmt->bind_param('ssssi', $edit_username, $edit_email, $edit_business, $edit_address, $edit_id);
        }
        if (!$stmt->execute()) {
            $editError = 'Gagal update provider: ' . $stmt->error;
        }
        $stmt->close();
        header('Location: manage_providers.php');
        exit;
    } else {
        $editError = 'Username harus diisi!';
    }
}

$result = $conn->query("SELECT * FROM providers");

// Untuk modal edit
$editProvider = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM providers WHERE id = ?");
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $editProvider = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Kelola Penyedia Jasa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
			background: linear-gradient(135deg, #fff 30%, #d32f2f 100%);
			min-height: 100vh;
		}
        .navbar {
            background: #d32f2f;
            box-shadow: 0 2px 8px rgba(211, 47, 47, 0.08);
        }
        .navbar-brand, .nav-link {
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
        .navbar .nav-link:hover, .navbar .nav-link.active {
            background: #fff2f2;
            color: #d32f2f !important;
        }
        h2 {
            color: #d32f2f;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .btn-red {
            background: #d32f2f;
            color: #fff;
            font-weight: bold;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(211,47,47,0.08);
        }
        .btn-red:hover {
            background: #b71c1c;
            color: #fff;
        }
        .table {
            box-shadow: 0 4px 16px rgba(211,47,47,0.08);
        }
        .table-striped>tbody>tr:nth-of-type(odd) {
            --bs-table-accent-bg: #fff7f7;
        }
        .table-bordered { border: 2px solid #d32f2f; }
        .table-hover tbody tr:hover { background: #fff0f0; }
        td, th { vertical-align: middle !important; }
        @media (max-width: 767px) {
            .table { font-size: 0.95rem; }
        }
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
                        <a class="nav-link" href="admin_dashboard.php"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_users.php"><i class="bi bi-people me-1"></i> Kelola User</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="manage_providers.php"><i class="bi bi-person-badge me-1"></i> Kelola Penyedia Jasa</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_services.php"><i class="bi bi-briefcase me-1"></i> Kelola Layanan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../views/login.php"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container py-5">
        <h2 class="mb-4 text-center"><i class="bi bi-person-badge-fill me-2"></i>Kelola Penyedia Jasa</h2>

        <!-- Form Tambah Provider -->
        <div class="card mb-4 mx-auto" style="max-width:600px;">
            <div class="card-body">
                <h5 class="card-title mb-3">Tambah Provider Baru</h5>
                <?php if ($createError): ?>
                    <div class="alert alert-danger py-2"><?= $createError ?></div>
                <?php endif; ?>
                <form method="post" class="row g-2">
                    <div class="col-12 col-md-6">
                        <input type="text" name="new_username" class="form-control" placeholder="Username" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <input type="email" name="new_email" class="form-control" placeholder="Email">
                    </div>
                    <div class="col-12 col-md-6">
                        <input type="password" name="new_password" class="form-control" placeholder="Password" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <input type="text" name="new_business" class="form-control" placeholder="Nama Usaha">
                    </div>
                    <div class="col-12">
                        <textarea name="new_address" class="form-control" placeholder="Alamat" rows="2"></textarea>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" name="add_provider" class="btn btn-success"><i class="bi bi-plus-circle"></i> Tambah</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabel Provider -->
        <table class="table table-bordered table-striped table-hover bg-white">
            <thead class="table-danger">
                <tr>
                    <th><i class="bi bi-hash"></i> ID</th>
                    <th><i class="bi bi-person"></i> Username</th>
                    <th><i class="bi bi-envelope"></i> Email</th>
                    <th><i class="bi bi-building"></i> Nama Usaha</th>
                    <th><i class="bi bi-geo-alt"></i> Alamat</th>
                    <th><i class="bi bi-gear"></i> Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= htmlspecialchars($row['business_name']) ?></td>
                        <td><?= htmlspecialchars($row['address']) ?></td>
                        <td>
                            <a href="?edit=<?= $row['id'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil-square"></i> Edit</a>
                            <a href="?delete=<?= $row['id'] ?>" class="btn btn-red btn-sm" onclick="return confirm('Hapus penyedia jasa ini?')">
                                <i class="bi bi-trash"></i> Hapus
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <a href="admin_dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>

        <!-- Modal Edit Provider (inline, tampil jika ada ?edit=) -->
        <?php if ($editProvider): ?>
            <div class="modal fade show" style="display:block;background:rgba(0,0,0,0.5);" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="post">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Provider</h5>
                                <a href="manage_providers.php" class="btn-close"></a>
                            </div>
                            <div class="modal-body">
                                <?php if ($editError): ?>
                                    <div class="alert alert-danger py-2"><?= $editError ?></div>
                                <?php endif; ?>
                                <input type="hidden" name="edit_id" value="<?= $editProvider['id'] ?>">
                                <div class="mb-2">
                                    <label class="form-label">Username</label>
                                    <input type="text" name="edit_username" class="form-control" value="<?= htmlspecialchars($editProvider['username']) ?>" required>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="edit_email" class="form-control" value="<?= htmlspecialchars($editProvider['email']) ?>">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Nama Usaha</label>
                                    <input type="text" name="edit_business" class="form-control" value="<?= htmlspecialchars($editProvider['business_name']) ?>">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Alamat</label>
                                    <textarea name="edit_address" class="form-control" rows="2"><?= htmlspecialchars($editProvider['address']) ?></textarea>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label">Password Baru (kosongkan jika tidak ganti)</label>
                                    <input type="password" name="edit_password" class="form-control" placeholder="Password baru">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="edit_provider" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                                <a href="manage_providers.php" class="btn btn-secondary">Batal</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <script>document.body.style.overflow='hidden';</script>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>