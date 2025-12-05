<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';

$format = isset($_GET['format']) ? $_GET['format'] : 'csv';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$provider = isset($_GET['provider']) ? intval($_GET['provider']) : 0;
$from = isset($_GET['from']) ? $_GET['from'] : '';
$to = isset($_GET['to']) ? $_GET['to'] : '';

$where = [];
if ($status) $where[] = "o.status = '" . $conn->real_escape_string($status) . "'";
if ($provider) $where[] = "o.assigned_provider_id = " . intval($provider);
if ($from) $where[] = "o.tanggal_pesan >= '" . $conn->real_escape_string($from . " 00:00:00") . "'";
if ($to) $where[] = "o.tanggal_pesan <= '" . $conn->real_escape_string($to . " 23:59:59") . "'";
$whereSql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Dapatkan daftar kolom di tabel orders agar aman jika kolom belum dibuat
$orderCols = [];
$colRes = $conn->query("SHOW COLUMNS FROM orders");
if ($colRes) {
    while ($c = $colRes->fetch_assoc()) {
        $orderCols[] = $c['Field'];
    }
}

// Ambil notifikasi admin dan jumlah unread (sama seperti admin_dashboard)
$conn->query("CREATE TABLE IF NOT EXISTS notifications_admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    order_id INT DEFAULT NULL,
    user_id INT DEFAULT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
)");
$notif_admin = [];
$result_notif = $conn->query("SELECT * FROM notifications_admin ORDER BY created_at DESC LIMIT 10");
while ($row = $result_notif->fetch_assoc()) {
    $notif_admin[] = $row;
}
$notif_admin_unread = $conn->query("SELECT COUNT(*) FROM notifications_admin WHERE is_read = 0")->fetch_row()[0];

// Kolom dasar yang selalu kita ingin tampilkan
$selectFields = [
    "o.id",
    "o.tanggal_pesan",
    "o.status",
    "u.username AS pemesan",
    "s.nama_layanan",
    "p.username AS provider",
];

// Tambahan opsional jika ada di DB
$optional = ['nama_pemesan','email','telepon','jenis_layanan','kebutuhan_daya','jadwal','lokasi','payment_method'];
foreach ($optional as $opt) {
    if (in_array($opt, $orderCols)) {
        $selectFields[] = "o." . $opt;
    }
}

$sql = "SELECT " . implode(", ", $selectFields) . " FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN services s ON o.service_id = s.id
        LEFT JOIN users p ON o.assigned_provider_id = p.id
        $whereSql
        ORDER BY o.tanggal_pesan DESC";

$result = $conn->query($sql);
$rows = [];
while ($r = $result->fetch_assoc()) $rows[] = $r;

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=orders_export_' . date('Ymd_His') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, array_keys($rows[0] ?? ['id','tanggal_pesan','status']));
    foreach ($rows as $row) fputcsv($out, $row);
    fclose($out);
    exit;
}

// print format -> reuse admin dashboard layout
?>
<!DOCTYPE html>
<html>
<head>
    <title>Export Orders - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
                            th.id-col { min-width: 50px !important; width: 60px !important; }
                        @media print {
                            @page { size: landscape; }
                            body { background: #fff !important; }
                            .container-fluid, .container { max-width: 100% !important; padding: 0 !important; }
                            table { width: 100% !important; font-size: 0.85em; table-layout: auto !important; }
                            th, td { word-break: break-word; }
                        }
                @media print {
                    body { background: #fff !important; }
                    .container-fluid, .container { max-width: 100% !important; padding: 0 !important; }
                    table { width: 100% !important; font-size: 0.85em; table-layout: auto !important; }
                    th, td { word-break: break-word; }
                }
        body { background: linear-gradient(135deg, #fff 30%, #d32f2f 100%); min-height:100vh; }
        .navbar { background: #d32f2f; }
        .navbar-brand, .nav-link { color:#fff !important; }
        /* Pastikan aturan print di bawah agar prioritasnya tinggi */
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg mb-4 no-print">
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
                        <a class="nav-link" href="manage_all_users.php"><i class="bi bi-people me-1"></i> Data Pengguna</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="manage_services.php"><i class="bi bi-briefcase me-1"></i> Kelola Layanan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="edit_admin_profile.php"><i class="bi bi-pencil-square me-1"></i> Edit Profil</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative" href="?readnotif=1" id="notifDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-bell-fill me-1"></i>
                            <?php if ($notif_admin_unread > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $notif_admin_unread ?></span>
                            <?php endif; ?>
                            Notifikasi
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="notifDropdown" style="min-width:320px;">
                            <li class="dropdown-header fw-bold text-danger"><i class="bi bi-bell-fill me-2"></i>Notifikasi Admin</li>
                            <?php if (count($notif_admin) === 0): ?>
                                <li><span class="dropdown-item text-muted">Belum ada notifikasi.</span></li>
                            <?php else: ?>
                                <?php foreach ($notif_admin as $notif): ?>
                                    <li>
                                        <span class="dropdown-item">
                                            <span class="<?= $notif['is_read'] ? 'text-secondary' : 'fw-bold text-danger' ?>"><?= htmlspecialchars($notif['message']) ?></span>
                                            <br>
                                            <small class="text-muted"><i class="bi bi-clock"></i> <?= $notif['created_at'] ?></small>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../views/login.php"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>


    <div class="container-fluid py-4" style="max-width:1100px;">
        <div class="text-center mb-2">
            <img src="../public/logoo_goservice.png" alt="GoService Logo" style="height:100px;width:auto;object-fit:contain;display:inline-block;vertical-align:middle;margin-bottom:10px;">
            <h4 class="fw-bold text-danger mb-1">GoService</h4>
            <div class="mb-2" style="font-size:1.15rem;color:#333;font-weight:500;">Laporan Export Orders</div>
        </div>
        <div class="no-print d-flex justify-content-end gap-2 mb-3">
            <button onclick="window.print();" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i> Print / PDF</button>
            <a href="export_orders.php?format=csv&status=<?=urlencode($status)?>&provider=<?=$provider?>&from=<?=urlencode($from)?>&to=<?=urlencode($to)?>" class="btn btn-success btn-sm"><i class="bi bi-download me-1"></i> Download CSV</a>
        </div>
        <table class="table table-bordered table-striped align-middle" style="width:100%;background:#fff;">
            <thead class="table-danger">
                <tr class="text-center align-middle">
                    <th class="id-col">ID</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>User</th>
                    <th>Layanan</th>
                    <th>Provider</th>
                    <th>Nama Pemesan</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Jenis Layanan</th>
                    <th>Jadwal</th>
                    <th>Lokasi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $r): ?>
                    <tr class="text-center">
                        <td class="fw-bold text-danger"><?=htmlspecialchars($r['id'] ?? '')?></td>
                        <td><?=htmlspecialchars($r['tanggal_pesan'] ?? '')?></td>
                        <td><span class="badge bg-<?=($r['status']=='completed'?'success':($r['status']=='pending'?'warning':($r['status']=='cancelled'?'danger':'secondary')))?>"><?=htmlspecialchars($r['status'] ?? '')?></span></td>
                        <td><?=htmlspecialchars($r['pemesan'] ?? '')?></td>
                        <td><?=htmlspecialchars($r['nama_layanan'] ?? '')?></td>
                        <td><?=htmlspecialchars($r['provider'] ?? '')?></td>
                        <td><?=htmlspecialchars($r['nama_pemesan'] ?? '')?></td>
                        <td><?=htmlspecialchars($r['email'] ?? '')?></td>
                        <td><?=htmlspecialchars($r['telepon'] ?? '')?></td>
                        <td><?=htmlspecialchars($r['jenis_layanan'] ?? '')?></td>
                        <td><?=htmlspecialchars($r['jadwal'] ?? '')?></td>
                        <td><?=htmlspecialchars($r['lokasi'] ?? '')?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>