<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'provider') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';
$provider_id = $_SESSION['user_id'];
$sql = "SELECT * FROM services WHERE provider_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $provider_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html>

<head>
    <title>Layanan Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
			background: linear-gradient(135deg, #fff 30%, #d32f2f 100%);
			min-height: 100vh;
		}

        h2 {
            color: #d32f2f;
            font-weight: bold;
        }

        .table thead {
            background: #d32f2f;
            color: #fff;
        }

        .table-bordered {
            border: 2px solid #d32f2f;
        }
    </style>
</head>

<body>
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
    <div class="container py-3">
        <h2 class="mb-4">Layanan Saya</h2>
        <!-- Form Tambah Layanan -->
        <div class="card mb-4 p-3" style="max-width:600px;margin:auto;">
            <form method="POST" action="">
                <div class="row g-2 align-items-center">
                        <div class="col-md-3">
                        <input type="text" name="nama_layanan" class="form-control" placeholder="Nama Layanan" required>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="deskripsi" class="form-control" placeholder="Deskripsi" required>
                    </div>
                            <div class="col-md-3">
                                <!-- Harga dihapus -->
                            </div>
                    <div class="col-md-2 d-grid">
                        <button type="submit" name="tambah" class="btn btn-danger btn-block fw-bold" style="border-radius:8px;">
                            <i class="bi bi-plus-circle me-1"></i>Tambah
                        </button>
                    </div>
                </div>
            </form>
            <?php
            // Proses tambah layanan
            if (isset($_POST['tambah'])) {
                $nama = $_POST['nama_layanan'];
                $deskripsi = $_POST['deskripsi'];
                $provider_id = $_SESSION['user_id'];
                    $sqlAdd = "INSERT INTO services (provider_id, nama_layanan, deskripsi) VALUES (?, ?, ?)";
                    $stmtAdd = $conn->prepare($sqlAdd);
                    $stmtAdd->bind_param('iss', $provider_id, $nama, $deskripsi);
                if ($stmtAdd->execute()) {
                    // Redirect agar data tidak berulang
                    header('Location: my_services.php');
                    exit;
                } else {
                    echo '<div class="alert alert-danger mt-2">Gagal tambah layanan: ' . $conn->error . '</div>';
                }
                $stmtAdd->close();
            }
            ?>
        </div>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Layanan</th>
                    <th>Deskripsi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Proses edit layanan
                if (isset($_POST['edit'])) {
                    $id = $_POST['id'];
                    $nama = $_POST['nama_layanan'];
                    $deskripsi = $_POST['deskripsi'];
                        $sqlEdit = "UPDATE services SET nama_layanan=?, deskripsi=? WHERE id=? AND provider_id=?";
                    $stmtEdit = $conn->prepare($sqlEdit);
                        $stmtEdit->bind_param('ssii', $nama, $deskripsi, $id, $provider_id);
                    if ($stmtEdit->execute()) {
                        echo '<div class="alert alert-success mt-2">Layanan berhasil diupdate!</div>';
                        echo '<script>setTimeout(()=>window.location.reload(),1200);</script>';
                    } else {
                        echo '<div class="alert alert-danger mt-2">Gagal update layanan: ' . $conn->error . '</div>';
                    }
                    $stmtEdit->close();
                }
                // Proses hapus layanan
                if (isset($_POST['hapus'])) {
                    $id = $_POST['id'];
                    $sqlDel = "DELETE FROM services WHERE id=? AND provider_id=?";
                    $stmtDel = $conn->prepare($sqlDel);
                    $stmtDel->bind_param('ii', $id, $provider_id);
                    if ($stmtDel->execute()) {
                        echo '<div class="alert alert-success mt-2">Layanan berhasil dihapus!</div>';
                        echo '<script>setTimeout(()=>window.location.reload(),1200);</script>';
                    } else {
                        echo '<div class="alert alert-danger mt-2">Gagal hapus layanan: ' . $conn->error . '</div>';
                    }
                    $stmtDel->close();
                }
                while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <form method="POST" action="">
                            <td><input type="hidden" name="id" value="<?php echo $row['id']; ?>"><?php echo $row['id']; ?>
                            </td>
                            <td><input type="text" name="nama_layanan"
                                    value="<?php echo htmlspecialchars($row['nama_layanan']); ?>" class="form-control"
                                    required></td>
                            <td><input type="text" name="deskripsi"
                                    value="<?php echo htmlspecialchars($row['deskripsi']); ?>" class="form-control"
                                    required></td>
                            <td>
                                <button type="submit" name="edit" class="btn btn-warning btn-sm">Edit</button>
                                <button type="submit" name="hapus" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Hapus layanan ini?')">Hapus</button>
                            </td>
                        </form>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>