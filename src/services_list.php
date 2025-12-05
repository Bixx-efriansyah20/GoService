<?php
require_once '../config/db.php';
session_start();
$sql = "SELECT s.*, u.username as provider_name FROM services s JOIN users u ON s.provider_id = u.id ORDER BY s.id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
  <title>Daftar Layanan Jasa - GoService</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <style>
    body {
      background: linear-gradient(135deg, #fff 30%, #d32f2f 100%);
      min-height: 100vh;
    }
    h2 {
      color: #d32f2f;
      font-weight: bold;
      margin-top: 2rem;
      margin-bottom: 2rem;
    }
    .card {
      border: none;
      border-radius: 1.5rem;
      transition: box-shadow 0.2s;
    }
    .card:hover {
      box-shadow: 0 6px 24px rgba(211, 47, 47, 0.15);
      transform: translateY(-4px) scale(1.03);
    }
    .card-title {
      color: #d32f2f;
      font-weight: bold;
    }
    .btn-order {
      background: #d32f2f;
      color: #fff;
      border-radius: 2rem;
      font-weight: 500;
      letter-spacing: 0.5px;
      transition: background 0.2s;
      border: none;
    }
    .btn-order:hover {
      background: #b71c1c;
      color: #fff;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg mb-4" style="background:#d32f2f;box-shadow:0 2px 8px rgba(211,47,47,0.08);">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold d-flex align-items-center gap-3" href="jasa.php">
        <img src="../public/logo_GoService.png" alt="GoService Logo" style="height:36px;width:auto;object-fit:contain;display:inline-block;vertical-align:middle;margin-right:10px;">
        <span class="text-white"><i class="bi bi-lightning-charge-fill me-2"></i>GoService</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center gap-2">
          <li class="nav-item">
            <a href="jasa.php" class="btn btn-outline-light fw-bold"><i class="bi bi-house-door me-1"></i>Home</a>
          </li>
          <?php if (isset($_SESSION['user_id'])): ?>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
              <li class="nav-item"><a href="admin_dashboard.php" class="btn btn-light fw-bold"><i class="bi bi-speedometer2 me-1"></i>Dashboard Admin</a></li>
            <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'provider'): ?>
              <li class="nav-item"><a href="provider_dashboard.php" class="btn btn-light fw-bold"><i class="bi bi-person-badge me-1"></i>Dashboard Provider</a></li>
            <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
              <li class="nav-item"><a href="user_dashboard.php" class="btn btn-light fw-bold"><i class="bi bi-person me-1"></i>Dashboard User</a></li>
            <?php endif; ?>
            <li class="nav-item"><a href="logout.php" class="btn btn-outline-light fw-bold"><i class="bi bi-box-arrow-right me-1"></i>Logout</a></li>
          <?php else: ?>
            <li class="nav-item"><a href="../views/login.php" class="btn btn-light fw-bold"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a></li>
            <li class="nav-item"><a href="../views/register.php" class="btn btn-outline-light fw-bold"><i class="bi bi-person-plus me-1"></i>Register</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>
    <h2 class="text-center display-5 fw-bold">Jasa Tersedia di GoService</h2>
    <div class="row g-4 justify-content-center">
      <?php while ($row = $result->fetch_assoc()): ?>
        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
          <div class="card h-100 shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-body d-flex flex-column justify-content-between">
              <?php if (strtolower($row['nama_layanan']) === 'instalasi kabel'): ?>
                <img src="../public/instalasi_listrik.jpg" alt="Instalasi Listrik" style="width:100%;height:180px;object-fit:cover;display:block;margin-bottom:16px;border-radius:16px 16px 0 0;box-shadow:0 2px 12px rgba(0,0,0,0.10);">
              <?php endif; ?>
              <?php if (strtolower($row['nama_layanan']) === 'service ac'): ?>
                <img src="../public/service_ac.jpg" alt="Service AC" style="width:100%;height:180px;object-fit:cover;display:block;margin-bottom:16px;border-radius:16px 16px 0 0;box-shadow:0 2px 12px rgba(0,0,0,0.10);">
              <?php endif; ?>
              <h4 class="card-title mb-2 text-danger fw-bold" style="font-size:1.45rem;"><?php echo htmlspecialchars($row['nama_layanan']); ?></h4>
              <p class="card-text mb-2" style="font-size:1.15rem;"><strong>Deskripsi:</strong> <?php echo htmlspecialchars($row['deskripsi']); ?></p>
              <a href="order.php?service_id=<?php echo $row['id']; ?>" class="btn btn-outline-danger btn-sm rounded-pill w-100">Order Langsung</a>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
