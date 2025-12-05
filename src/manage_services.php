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
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM services WHERE id = $id");
    header('Location: manage_services.php');
    exit;
}
$sql = "SELECT s.*, u.username as provider FROM services s JOIN users u ON s.provider_id = u.id";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>

<head>
    <title>Kelola Layanan</title>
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
            box-shadow: 0 2px 8px rgba(211, 47, 47, 0.08);
        }

        .btn-red:hover {
            background: #b71c1c;
            color: #fff;
        }

        .table {
            box-shadow: 0 4px 16px rgba(211, 47, 47, 0.08);
        }

        .table-striped>tbody>tr:nth-of-type(odd) {
            --bs-table-accent-bg: #fff7f7;
        }

        .table-bordered {
            border: 2px solid #d32f2f;
        }

        .table-hover tbody tr:hover {
            background: #fff0f0;
        }

        td,
        th {
            vertical-align: middle !important;
        }

        @media (max-width: 767px) {
            .table {
                font-size: 0.95rem;
            }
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
                        <a class="nav-link" href="admin_dashboard.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_all_users.php"><i class="bi bi-people me-1"></i>Data Pengguna</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="manage_services.php"><i class="bi bi-briefcase me-1"></i>Kelola Layanan</a>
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
        <h2 class="mb-4 text-center"><i class="bi bi-briefcase-fill me-2"></i>Kelola Layanan</h2>
        <table class="table table-bordered table-striped table-hover bg-white">
            <thead class="table-danger">
                <tr>
                    <th><i class="bi bi-hash"></i> ID</th>
                    <th><i class="bi bi-card-text"></i> Nama Layanan</th>
                    <th><i class="bi bi-person-badge"></i> Penyedia</th>
                    <th><i class="bi bi-gear"></i> Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <form method="POST" action="">
                            <td><input type="hidden" name="id" value="<?php echo $row['id']; ?>"><?php echo $row['id']; ?>
                            </td>
                            <td><input type="text" name="nama_layanan"
                                    value="<?php echo htmlspecialchars($row['nama_layanan']); ?>" class="form-control"
                                    required></td>
                            <td>
                                <select name="provider" class="form-select" required>
                                    <?php
                                    $providers = $conn->query("SELECT id, username FROM users WHERE role='provider' ORDER BY username");
                                    while ($p = $providers->fetch_assoc()): ?>
                                        <option value="<?php echo $p['id']; ?>" <?php if ($p['id'] == $row['provider_id'])
                                               echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($p['username']) . ' (ID: ' . $p['id'] . ')'; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </td>
                            <td>
                                <button type="submit" name="edit" class="btn btn-warning btn-sm"><i
                                        class="bi bi-pencil-square"></i> Edit</button>
                                <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-red btn-sm"
                                    onclick="return confirm('Hapus layanan ini?')"><i class="bi bi-trash"></i> Hapus</a>
                            </td>
                        </form>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <a href="admin_dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>
    <?php
    // Proses edit layanan
    if (isset($_POST['edit'])) {
        $id = $_POST['id'];
        $nama = $_POST['nama_layanan'];
        $provider = $_POST['provider'];
        } else {
            $sqlEdit = "UPDATE services SET nama_layanan=?, provider_id=? WHERE id=?";
            $stmtEdit = $conn->prepare($sqlEdit);
            $stmtEdit->bind_param('sid', $nama, $provider, $id);
            if ($stmtEdit->execute()) {
                echo '<div class="alert alert-success mt-2 text-center">Layanan berhasil diupdate!</div>';
            } else {
                echo '<div class="alert alert-danger mt-2">Gagal update layanan: ' . $conn->error . '</div>';
            }
            $stmtEdit->close();
        }
    if (isset($_GET['success']) && $_GET['success'] === 'edit') {
        echo '<div class="alert alert-success mt-2 text-center">Layanan berhasil diupdate!</div>';
    }
    ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>