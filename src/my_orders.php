<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';
$user_id = $_SESSION['user_id'];
$sql = "SELECT o.*, s.nama_layanan, s.harga, u.username as provider FROM orders o JOIN services s ON o.service_id = s.id JOIN users u ON s.provider_id = u.id WHERE o.user_id = ? ORDER BY o.tanggal_pesan DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html>

<head>
    <title>Pesanan Saya</title>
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

        .card {
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .badge-pending {
            background: #ffc107;
            color: #fff;
        }

        .badge-accepted {
            background: #1976d2;
            color: #fff;
        }

        .badge-completed {
            background: #388e3c;
            color: #fff;
        }

        .badge-cancelled {
            background: #d32f2f;
            color: #fff;
        }

        .badge-process {
            background: #17a2b8;
            color: #fff;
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
    <div class="container py-5">
        <h2 class="mb-4 text-center">Pesanan Saya</h2>
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">Pesanan berhasil dibuat!</div>
        <?php elseif (isset($_GET['error'])): ?>
            <div class="alert alert-danger">Pesanan gagal dibuat!</div>
        <?php endif; ?>
        <div class="row">
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($row['nama_layanan']); ?></h5>
                            <p class="card-text">Penyedia: <b><?php echo htmlspecialchars($row['provider']); ?></b></p>
                            <p class="card-text">Tanggal Pesan: <?php echo $row['tanggal_pesan']; ?></p>
                            <span class="badge <?php echo 'badge-' . $row['status']; ?>">Status:
                                <?php echo ucfirst($row['status']); ?></span>
                            <div class="d-flex flex-column gap-2 mt-3">
                                <!-- Tombol Detail Pesanan -->
                                <button type="button" class="btn btn-info btn-sm w-100" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $row['id']; ?>">
                                    <i class="bi bi-info-circle"></i> Detail Pesanan
                                </button>
                                <!-- Tombol Batalkan Pesanan jika status pending -->
                                <?php if ($row['status'] === 'pending'): ?>
                                    <form method="post" action="" onsubmit="return confirm('Yakin batalkan pesanan ini?')">
                                        <input type="hidden" name="cancel_order_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm w-100"><i class="bi bi-x-circle"></i> Batalkan Pesanan</button>
                                    </form>
                                <?php endif; ?>
                                <!-- Tombol Review jika completed dan belum review -->
                                <?php if ($row['status'] === 'completed'):
                                    require_once '../config/db.php';
                                    $order_id = $row['id'];
                                    $user_id = $_SESSION['user_id'];
                                    $sql_review = "SELECT * FROM reviews WHERE order_id = $order_id AND user_id = $user_id";
                                    $reviewed = $conn->query($sql_review)->num_rows > 0;
                                    if (!$reviewed):
                                ?>
                                    <a href="review_provider.php?order_id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm w-100"><i class="bi bi-star me-1"></i>Beri Rating Provider</a>
                                <?php endif; endif; ?>
                            </div>
                        </div>
                    </div>
                    <!-- Modal Detail Pesanan -->
                    <div class="modal fade" id="detailModal<?php echo $row['id']; ?>" tabindex="-1" aria-labelledby="detailModalLabel<?php echo $row['id']; ?>" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="detailModalLabel<?php echo $row['id']; ?>">Detail Pesanan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p  ><b>Layanan:</b> <?php echo htmlspecialchars($row['nama_layanan']); ?></p>
                                    <p><b>Penyedia:</b> <?php echo htmlspecialchars($row['provider']); ?></p>
                                    <p><b>Tanggal Pesan:</b> <?php echo $row['tanggal_pesan']; ?></p>
                                    <p><b>Status:</b> <?php echo ucfirst($row['status']); ?></p>
                                    <p style="font-size:1.2rem;"><b>Nama Pemesan:</b> <?php echo htmlspecialchars($_SESSION['username']); ?></p>
                                    <p style="font-size:1.2rem;"><b>Email:</b> <?php echo htmlspecialchars($row['email']); ?></p>
                                    <p style="font-size:1.2rem;"><b>Telepon:</b> <?php echo htmlspecialchars($row['telepon']); ?></p>
                                    <p style="font-size:1.2rem;"><b>Jenis Layanan:</b> <?php echo htmlspecialchars($row['jenis_layanan']); ?></p>
                                    <p style="font-size:1.2rem;"><b>Jadwal:</b> <?php echo htmlspecialchars($row['jadwal']); ?></p>
                                    <p style="font-size:1.2rem;"><b>Lokasi:</b> <?php echo htmlspecialchars($row['lokasi']); ?></p>
                                    <p style="font-size:1.2rem;"><b>Informasi Tambahan:</b> <?php echo htmlspecialchars($row['informasi_tambahan']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<?php
// Proses pembatalan pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order_id'])) {
    $cancel_id = intval($_POST['cancel_order_id']);
    // Pastikan pesanan milik user dan status pending
    $cek = $conn->query("SELECT * FROM orders WHERE id = $cancel_id AND user_id = $user_id AND status = 'pending'");
    if ($cek->num_rows > 0) {
        $conn->query("UPDATE orders SET status = 'cancelled' WHERE id = $cancel_id");
        echo '<script>location.reload();</script>';
        exit;
    }
}
?>
</body>

</html>