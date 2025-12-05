<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'provider') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';

// Proses update status pesanan, harga, dan tanggal perbaikan
if (isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['status'];
    $harga = isset($_POST['harga']) ? floatval($_POST['harga']) : null;
    $tanggal_perbaikan = isset($_POST['tanggal_perbaikan']) ? $_POST['tanggal_perbaikan'] : null;
    $allowed = ['pending','accepted','completed','cancelled','process'];
    if (in_array($new_status, $allowed)) {
        if ($new_status === 'completed' && $harga !== null && $harga > 0) {
            // Jika tanggal_perbaikan kosong, isi dengan waktu sekarang
            if (empty($tanggal_perbaikan)) {
                date_default_timezone_set('Asia/Jakarta');
                $tanggal_perbaikan = date('Y-m-d H:i:s');
            }
            $stmtStatus = $conn->prepare("UPDATE orders SET status=?, harga=?, tanggal_perbaikan=? WHERE id=?");
            $stmtStatus->bind_param('sdsi', $new_status, $harga, $tanggal_perbaikan, $order_id);
        } else {
            $stmtStatus = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
            $stmtStatus->bind_param('si', $new_status, $order_id);
        }
        $stmtStatus->execute();
        $stmtStatus->close();
        header('Location: orders_for_me.php?success=1');
        exit;
    }
}

$provider_id = $_SESSION['user_id'];
$sql = "SELECT o.*, s.nama_layanan, u.username as user FROM orders o JOIN services s ON o.service_id = s.id JOIN users u ON o.user_id = u.id WHERE s.provider_id = ? OR o.assigned_provider_id = ? ORDER BY o.tanggal_pesan DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $provider_id, $provider_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Pesanan Masuk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #fff 30%, #d32f2f 100%); min-height: 100vh; }
        h2 { color: #d32f2f; font-weight: bold; }
        .table thead { background: #d32f2f; color: #fff; }
        .table-bordered { border: 2px solid #d32f2f; }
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
<div class="container py-5">
    <h2 class="mb-4">Pesanan Masuk</h2>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>ID Pesanan</th>
                <th>User</th>
                <th>Layanan</th>
                <th>Status</th>
                <th>Harga</th>
                <th>Tanggal Pesan</th>
                <th>Tanggal Perbaikan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['user']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_layanan']); ?></td>
                                <td>
                                    <form method="POST" action="" class="mb-0">
                                        <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                                        <select name="status" class="form-select form-select-sm" style="width:auto;min-width:120px;display:inline-block;">
                                            <option value="pending" <?php if($row['status']==='pending') echo 'selected'; ?>>Pending</option>
                                            <option value="accepted" <?php if($row['status']==='accepted') echo 'selected'; ?>>Accepted</option>
                                            <option value="completed" <?php if($row['status']==='completed') echo 'selected'; ?>>Completed</option>
                                            <option value="cancelled" <?php if($row['status']==='cancelled') echo 'selected'; ?>>Cancelled</option>
                                            <option value="process" <?php if($row['status']==='process') echo 'selected'; ?>>Process</option>
                                        </select>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'completed') {
                                            if (isset($row['harga']) && $row['harga'] > 0) {
                                                    echo 'Rp ' . number_format($row['harga'],0,',','.');
                                            } else {
                                    ?>
                                            <input type="number" name="harga" class="form-control form-control-sm" min="0" placeholder="Masukkan harga" required>
                                    <?php }
                                    } else {
                                            echo isset($row['harga']) && $row['harga'] > 0 ? 'Rp ' . number_format($row['harga'],0,',','.') : '-';
                                    } ?>
                                </td>
                                <td><?php echo $row['tanggal_pesan']; ?></td>
                                <td>
                                    <?php 
                                    if ($row['status'] === 'completed') {
                                        // Tampilkan tanggal perbaikan saja, tidak ada input
                                        echo !empty($row['tanggal_perbaikan']) ? date('d-m-Y H:i', strtotime($row['tanggal_perbaikan'])) : '-';
                                    } else {
                                        // Untuk status lain, tetap tampilkan jika ada
                                        echo !empty($row['tanggal_perbaikan']) ? date('d-m-Y H:i', strtotime($row['tanggal_perbaikan'])) : '-';
                                    }
                                    ?>
                                </td>
                                <td style="min-width:90px;">
                                        <button type="submit" name="update_status" class="btn btn-sm btn-primary">Update</button>
                                    </form>
                                </td>
                        </tr>
                <?php endwhile; ?>
        </tbody>
    </table>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
