<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: ../views/login.php');
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #fff 60%, #d32f2f 100%);
            min-height: 100vh;
        }
        .welcome-card {
            border-radius: 1.5rem;
            box-shadow: 0 2px 12px rgba(211,47,47,0.10);
            background: #fff;
            margin-bottom: 2rem;
            padding: 2rem 2.5rem;
            text-align: center;
        }
        .welcome-title {
            color: #d32f2f;
            font-size: 2.2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .welcome-desc {
            color: #333;
            font-size: 1.15rem;
            margin-bottom: 0.5rem;
        }
        .dashboard-section {
            margin-top: 2rem;
        }
        .card-history {
            border-radius:1.5rem;
            box-shadow:0 2px 12px rgba(211,47,47,0.10);
            background:#fff;
            padding:2rem 2.5rem;
        }
        .table th, .table td {
            vertical-align: middle !important;
        }
        @media (max-width: 991px) {
            .welcome-card, .card-history { padding: 1rem; }
            .welcome-title { font-size: 1.5rem; }
        }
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
        <?php
        require_once '../config/db.php';
        $user_id = $_SESSION['user_id'];
        $orders = [];
        $sql = "SELECT o.*, s.nama_layanan, s.deskripsi, s.harga, u.username as provider_name FROM orders o JOIN services s ON o.service_id = s.id LEFT JOIN users u ON s.provider_id = u.id WHERE o.user_id = ? ORDER BY o.id DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
                $orders[] = $row;
        }
        $stmt->close();
        ?>
                <div class="container dashboard-section" style="max-width:1000px;">
                    <div class="welcome-card">
                        <div class="welcome-title"><i class="bi bi-person-circle me-2"></i>Selamat datang, <?php echo $_SESSION['username']; ?>!</div>
                        <div class="welcome-desc">Akses fitur layanan, cek riwayat order, dan kelola profil Anda dengan mudah.</div>
                    </div>
                    <div class="card-history mb-5">
                        <h3 class="mb-4 text-danger fw-bold text-center"><i class="bi bi-clock-history me-2"></i>Riwayat Order Layanan Anda</h3>
                        <?php if (empty($orders)): ?>
                            <div class="alert alert-warning text-center">Belum ada order layanan.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Layanan</th>
                                            <th>Status</th>
                                            <th>Tanggal Order</th>
                                            <th>Harga</th>
                                            <th>Tanggal Perbaikan</th>
                                            <th>Penyedia</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orders as $i => $order): ?>
                                            <tr>
                                                <td><?php echo $i+1; ?></td>
                                                <td><?php echo htmlspecialchars($order['nama_layanan']); ?></td>
                                                <td>
                                                    <?php if ($order['status'] === 'pending'): ?>
                                                        <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending</span>
                                                    <?php elseif ($order['status'] === 'completed'): ?>
                                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Completed</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary"><i class="bi bi-info-circle me-1"></i><?php echo htmlspecialchars($order['status']); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><i class="bi bi-calendar-event me-1"></i><?php echo htmlspecialchars($order['created_at'] ?? $order['jadwal']); ?></td>
                                                <td>
                                                    <?php 
                                                        if ($order['status'] === 'completed' && isset($order['harga']) && $order['harga'] > 0) {
                                                            echo 'Rp ' . number_format($order['harga'],0,',','.');
                                                        } else {
                                                            echo '-';
                                                        }
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                        if ($order['status'] === 'completed' && !empty($order['tanggal_perbaikan'])) {
                                                            echo date('d-m-Y H:i', strtotime($order['tanggal_perbaikan']));
                                                        } else {
                                                            echo '-';
                                                        }
                                                    ?>
                                                </td>
                                                <td><i class="bi bi-person-badge me-1"></i><?php echo htmlspecialchars($order['provider_name']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
