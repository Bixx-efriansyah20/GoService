<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
	header('Location: ../views/login.php');
	exit;
}
require_once '../config/db.php';
// Statistik
$totalUser = $conn->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetch_row()[0];
$totalProvider = $conn->query("SELECT COUNT(*) FROM users WHERE role='provider'")->fetch_row()[0];
$totalService = $conn->query("SELECT COUNT(*) FROM services")->fetch_row()[0];
$totalOrder = $conn->query("SELECT COUNT(*) FROM orders")->fetch_row()[0];
// Ambil daftar provider
$providers = [];
// Ambil provider yang sedang mengerjakan order (pending, accepted, process)
$busy_provider_ids = [];
$sql_busy = "SELECT assigned_provider_id FROM orders WHERE status IN ('pending','accepted','process') AND assigned_provider_id IS NOT NULL";
$result_busy = $conn->query($sql_busy);
while ($row = $result_busy->fetch_assoc()) {
	$busy_provider_ids[] = $row['assigned_provider_id'];
}
$sql = "SELECT id, username FROM users WHERE role = 'provider'";
$result_prov = $conn->query($sql);
while ($row = $result_prov->fetch_assoc()) {
	if (!in_array($row['id'], $busy_provider_ids)) {
		$providers[] = $row;
	}
}

// Ambil notifikasi admin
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

// Tandai semua notifikasi sebagai sudah dibaca jika ada parameter ?readnotif=1
if (isset($_GET['readnotif']) && $_GET['readnotif'] == '1') {
	$conn->query("UPDATE notifications_admin SET is_read = 1 WHERE is_read = 0");
	header('Location: admin_dashboard.php');
	exit;
}

// Proses hapus pesanan
if (isset($_POST['delete_order']) && isset($_POST['order_id'])) {
	$order_id = intval($_POST['order_id']);
	// Hapus review terkait
	$stmtRev = $conn->prepare("DELETE FROM reviews WHERE order_id = ?");
	$stmtRev->bind_param('i', $order_id);
	$stmtRev->execute();
	$stmtRev->close();
	// Hapus pesanan
	$stmtDel = $conn->prepare("DELETE FROM orders WHERE id = ?");
	$stmtDel->bind_param('i', $order_id);
	$stmtDel->execute();
	$stmtDel->close();
	header('Location: admin_dashboard.php');
	exit;
}

// Assign provider ke pesanan & kirim notifikasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['assigned_provider_id'])) {
	$order_id = intval($_POST['order_id']);
	$assigned_provider_id = intval($_POST['assigned_provider_id']);
	$stmt = $conn->prepare("UPDATE orders SET assigned_provider_id = ? WHERE id = ?");
	$stmt->bind_param('ii', $assigned_provider_id, $order_id);
	$stmt->execute();
	$stmt->close();
	// Notifikasi ke provider
	$conn->query("CREATE TABLE IF NOT EXISTS notifications (
		id INT AUTO_INCREMENT PRIMARY KEY,
		user_id INT NOT NULL,
		message VARCHAR(255) NOT NULL,
		is_read TINYINT(1) DEFAULT 0,
		created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
		FOREIGN KEY (user_id) REFERENCES users(id)
	)");
	$orderInfo = $conn->query("SELECT u.username, s.nama_layanan FROM orders o JOIN users u ON o.user_id = u.id JOIN services s ON o.service_id = s.id WHERE o.id = $order_id")->fetch_assoc();
	$notifMsg = "Anda ditugaskan untuk pesanan layanan '" . $orderInfo['nama_layanan'] . "' dari user '" . $orderInfo['username'] . "'.";
	$stmt2 = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
	$stmt2->bind_param('is', $assigned_provider_id, $notifMsg);
	$stmt2->execute();
	$stmt2->close();
	header('Location: admin_dashboard.php');
	exit;
}

// Filter dari query string
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_provider = isset($_GET['provider']) ? intval($_GET['provider']) : 0;
$filter_from = isset($_GET['from']) ? $_GET['from'] : '';
$filter_to = isset($_GET['to']) ? $_GET['to'] : '';

// Bangun WHERE sesuai filter
$where = [];
if ($filter_status) $where[] = "o.status = '" . $conn->real_escape_string($filter_status) . "'";
if ($filter_provider) $where[] = "o.assigned_provider_id = " . intval($filter_provider);
if ($filter_from) $where[] = "o.tanggal_pesan >= '" . $conn->real_escape_string($filter_from . " 00:00:00") . "'";
if ($filter_to) $where[] = "o.tanggal_pesan <= '" . $conn->real_escape_string($filter_to . " 23:59:59") . "'";
$whereSql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Daftar pesanan (dengan assigned provider)
$sql = "SELECT o.id, o.tanggal_pesan, o.status, o.assigned_provider_id, o.user_id, u.username AS pemesan, s.nama_layanan, p.username AS provider
				FROM orders o
				JOIN users u ON o.user_id = u.id
				JOIN services s ON o.service_id = s.id
				LEFT JOIN users p ON o.assigned_provider_id = p.id
				$whereSql
				ORDER BY o.id DESC";
$result = $conn->query($sql);
$orders = [];
while ($row = $result->fetch_assoc()) {
	$orders[] = $row;
}
?>
<!DOCTYPE html>
<html>

<head>
	<title>Admin Dashboard</title>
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

		.card-stat {
			background: #fff4f4;
			border: 2px solid #d32f2f;
			border-radius: 16px;
			box-shadow: 0 4px 16px rgba(211, 47, 47, 0.08);
			transition: transform 0.15s, box-shadow 0.15s;
		}

		.card-stat:hover {
			transform: translateY(-4px) scale(1.03);
			box-shadow: 0 8px 24px rgba(211, 47, 47, 0.15);
		}

		.card-stat .fs-3 {
			font-size: 2.2rem !important;
		}

		.table thead {
			background: #d32f2f;
			color: #fff;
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
			.card-stat {
				margin-bottom: 1rem;
			}
		}
	</style>
</head>

<body>
	<nav class="navbar navbar-expand-lg mb-4">
		<div class="container-fluid">
			<a class="navbar-brand fw-bold d-flex align-items-center gap-3" href="../src/jasa.php">
				<img src="../public/logo_GoService.png" alt="GoService Logo"
					style="height:36px;width:auto;object-fit:contain;display:inline-block;vertical-align:middle;margin-right:10px;">
				<span><i class="bi bi-lightning-charge-fill me-2"></i>Admin GoService</span>
			</a>
			<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
				aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
				<span class="navbar-toggler-icon"></span>
			</button>
			<div class="collapse navbar-collapse" id="navbarNav">
				<ul class="navbar-nav ms-auto mb-2 mb-lg-0">
					<li class="nav-item">
						<a class="nav-link active" href="admin_dashboard.php"><i class="bi bi-speedometer2 me-1"></i>
							Dashboard</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" href="manage_all_users.php"><i class="bi bi-people me-1"></i>Data
							Pengguna</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" href="manage_services.php"><i class="bi bi-briefcase me-1"></i> Kelola
							Layanan</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" href="edit_admin_profile.php"><i class="bi bi-pencil-square me-1"></i>Edit
							Profil</a>
					</li>
					<li class="nav-item dropdown">
						<a class="nav-link position-relative" href="?readnotif=1" id="notifDropdown" role="button"
							data-bs-toggle="dropdown" aria-expanded="false">
							<i class="bi bi-bell-fill me-1"></i>
							<?php if ($notif_admin_unread > 0): ?>
								<span
									class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
									<?= $notif_admin_unread ?>
								</span>
							<?php endif; ?>
							Notifikasi
						</a>
						<ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="notifDropdown"
							style="min-width:320px;">
							<li class="dropdown-header fw-bold text-danger"><i
									class="bi bi-bell-fill me-2"></i>Notifikasi Admin</li>
							<?php if (count($notif_admin) === 0): ?>
								<li><span class="dropdown-item text-muted">Belum ada notifikasi.</span></li>
							<?php else: ?>
								<?php foreach ($notif_admin as $notif): ?>
									<li>
										<span class="dropdown-item">
											<span class="<?= $notif['is_read'] ? 'text-secondary' : 'fw-bold text-danger' ?>">
												<?= htmlspecialchars($notif['message']) ?>
											</span>
											<br>
											<small class="text-muted"><i class="bi bi-clock"></i>
												<?= $notif['created_at'] ?></small>
										</span>
									</li>
								<?php endforeach; ?>
							<?php endif; ?>
						</ul>
					</li>
					<a class="nav-link" href="../views/login.php"><i class="bi bi-box-arrow-right me-1"></i>
						Logout</a>
					</li>
				</ul>
			</div>
		</div>
	</nav>
	<div class="container">
		<h2 class="mb-4"><i class="bi bi-bar-chart-fill me-2"></i>Laporan</h2>
		<div class="row mb-4 g-4">
			<div class="col-12 col-md-6 col-lg-3">
				<a href="manage_all_users.php" class="text-decoration-none">
					<div class="card card-stat p-3 text-center h-100" style="cursor:pointer;">
						<div class="mb-2"><i class="bi bi-person-fill text-danger" style="font-size:2rem;"></i></div>
						<b class="text-dark">Total User</b>
						<div class="fs-3 text-danger"><?php echo $totalUser; ?></div>
					</div>
				</a>
			</div>
			<div class="col-12 col-md-6 col-lg-3">
				<a href="manage_all_users.php" class="text-decoration-none">
					<div class="card card-stat p-3 text-center h-100" style="cursor:pointer;">
						<div class="mb-2"><i class="bi bi-person-badge-fill text-danger" style="font-size:2rem;"></i></div>
						<b class="text-dark">Total Penyedia</b>
						<div class="fs-3 text-danger"><?php echo $totalProvider; ?></div>
					</div>
				</a>
			</div>
			<div class="col-12 col-md-6 col-lg-3">
				<a href="manage_services.php" class="text-decoration-none">
					<div class="card card-stat p-3 text-center h-100" style="cursor:pointer;">
						<div class="mb-2"><i class="bi bi-briefcase-fill text-danger" style="font-size:2rem;"></i></div>
						<b class="text-dark">Total Layanan</b>
						<div class="fs-3 text-danger"><?php echo $totalService; ?></div>
					</div>
				</a>
			</div>
			<div class="col-12 col-md-6 col-lg-3">
				<div class="card card-stat p-3 text-center">
					<div class="mb-2"><i class="bi bi-cart-fill text-danger" style="font-size:2rem;"></i></div>
					<b>Total Pesanan</b>
					<div class="fs-3 text-danger"><?php echo $totalOrder; ?></div>
				</div>
			</div>
		</div>
		<h4 class="mb-3"><i class="bi bi-list-ul me-2"></i>Daftar Pesanan</h4>
		<!-- Filter & Export -->
		<form method="get" class="row g-2 mb-3">
			<div class="col-auto">
				<select name="status" class="form-select form-select-sm">
					<option value="">Semua Status</option>
					<option value="pending" <?= $filter_status==='pending'?'selected':'' ?>>Pending</option>
					<option value="accepted" <?= $filter_status==='accepted'?'selected':'' ?>>Accepted</option>
					<option value="process" <?= $filter_status==='process'?'selected':'' ?>>Process</option>
					<option value="completed" <?= $filter_status==='completed'?'selected':'' ?>>Completed</option>
					<option value="cancelled" <?= $filter_status==='cancelled'?'selected':'' ?>>Cancelled</option>
				</select>
			</div>
			<div class="col-auto">
				<select name="provider" class="form-select form-select-sm">
					<option value="0">Semua Provider</option>
					<?php foreach($providers as $prov): ?>
						<option value="<?= $prov['id'] ?>" <?= $filter_provider==$prov['id']?'selected':'' ?>><?= htmlspecialchars($prov['username']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-auto">
				<input type="date" name="from" class="form-control form-control-sm" value="<?= htmlspecialchars($filter_from) ?>" placeholder="From">
			</div>
			<div class="col-auto">
				<input type="date" name="to" class="form-control form-control-sm" value="<?= htmlspecialchars($filter_to) ?>" placeholder="To">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-primary btn-sm">Filter</button>
			</div>
			<div class="col-auto ms-auto d-flex gap-2">
				<a href="export_orders.php?format=csv&status=<?= urlencode($filter_status) ?>&provider=<?= $filter_provider ?>&from=<?= urlencode($filter_from) ?>&to=<?= urlencode($filter_to) ?>" class="btn btn-success btn-sm text-white">Export Excel</a>
				<a href="export_orders.php?format=print&status=<?= urlencode($filter_status) ?>&provider=<?= $filter_provider ?>&from=<?= urlencode($filter_from) ?>&to=<?= urlencode($filter_to) ?>" target="_blank" class="btn btn-secondary btn-sm text-white">Print / Save PDF</a>
			</div>
		</form>
		<div class="table-responsive">
			<table class="table table-bordered table-hover align-middle shadow-sm">
				<thead class="table-danger">
					<tr>
						<th class="text-center"><i class="bi bi-hash"></i> ID</th>
						<th><i class="bi bi-person"></i> User</th>
						<th><i class="bi bi-briefcase"></i> Layanan</th>
						<th><i class="bi bi-info-circle"></i> Status</th>
						<th><i class="bi bi-person-badge"></i> Provider</th>
						<th><i class="bi bi-calendar-event"></i> Tanggal Pesan</th>
						<th><i class="bi bi-person-check"></i> Assign</th>
					</tr>
				</thead>
				<tbody>
					<?php $no = 1; foreach ($orders as $order): ?>
						<tr>
							<td class="text-center fw-bold text-danger"><?= $no++ ?></td>
							<td><?= htmlspecialchars($order['pemesan']) ?></td>
							<td><?= htmlspecialchars($order['nama_layanan']) ?></td>
							<td>
								<?php
								$badge = 'secondary';
								if ($order['status'] === 'pending')
									$badge = 'warning';
								elseif ($order['status'] === 'accepted')
									$badge = 'primary';
								elseif ($order['status'] === 'completed')
									$badge = 'success';
								elseif ($order['status'] === 'cancelled')
									$badge = 'danger';
								elseif ($order['status'] === 'process')
									$badge = 'dark';
								?>
								<span class="badge bg-<?= $badge ?>"> <i
										class="bi bi-circle-fill me-1"></i><?= ucfirst($order['status']) ?></span>
							</td>
							<td>
								<?php if ($order['provider']): ?>
									<span class="text-success"><i class="bi bi-person-badge"></i>
										<?= htmlspecialchars($order['provider']) ?></span>
								<?php else: ?>
									<span class="text-muted">Belum ditugaskan</span>
								<?php endif; ?>
							</td>
							<td><?= $order['tanggal_pesan'] ?></td>
							<td>
								<div class="d-flex gap-2 align-items-center">
									<?php if (!$order['assigned_provider_id']): ?>
										<form method="post" class="d-flex gap-2 align-items-center">
											<input type="hidden" name="order_id" value="<?= $order['id'] ?>">
											<select name="assigned_provider_id" class="form-select form-select-sm" required>
												<option value="">Pilih Provider</option>
												<?php if (count($providers) === 0): ?>
													<option value="" disabled>Tidak ada provider tersedia</option>
												<?php else: ?>
													<?php foreach ($providers as $provider): ?>
														<option value="<?= $provider['id'] ?>">
															<?= htmlspecialchars($provider['username']) ?>
														</option>
													<?php endforeach; ?>
												<?php endif; ?>
											</select>
											<button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-circle"></i>
												Assign</button>
										</form>
									<?php else: ?>
										<span class="text-success"><i class="bi bi-check-circle"></i> Sudah di-assign</span>
									<?php endif; ?>
									<form method="post" onsubmit="return confirm('Yakin hapus pesanan ini?')">
										<input type="hidden" name="order_id" value="<?= $order['id'] ?>">
										<button type="submit" name="delete_order" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Delete</button>
									</form>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>