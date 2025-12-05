<?php
require_once '../config/db.php';
session_start();
$sql = "SELECT s.*, u.username as provider_name FROM services s JOIN users u ON s.provider_id = u.id ORDER BY s.id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>

<head>
  <title>Daftar Jasa - GoService</title>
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
    }

    .btn-order:hover {
      background: #b71c1c;
      color: #fff;
    }

    .navbar {
      font-size: 1.1rem;
    }

    .company-title {
      font-size: 3rem;
      font-weight: bold;
      color: #d32f2f;
      margin-bottom: 1.2rem;
    }

    .company-lead {
      font-size: 1.5rem;
      color: #333;
      margin-bottom: 1.2rem;
    }

    .company-benefit {
      font-size: 1.4rem;
    }

    .alert.company-benefit {
      font-size: 1.4rem;
    }

    @media (max-width: 991px) {
      .company-title {
        font-size: 2rem;
      }

      .company-lead {
        font-size: 1.1rem;
      }
    }
  </style>
</head>

<body>
  <nav class="navbar navbar-expand-lg mb-4" style="background:#d32f2f;box-shadow:0 2px 8px rgba(211,47,47,0.08);">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold d-flex align-items-center gap-3" href="../src/jasa.php">
        <img src="../public/logo_GoService.png" alt="GoService Logo"
          style="height:36px;width:auto;object-fit:contain;display:inline-block;vertical-align:middle;margin-right:10px;">
        <span class="text-white"><i class="bi bi-lightning-charge-fill me-2"></i>GoService</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
        aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center gap-2">
          <li class="nav-item">
            <a href="services_list.php" class="btn btn-outline-light fw-bold"><i class="bi bi-list-ul me-1"></i>Order Layanan</a>
          </li>
          <?php if (isset($_SESSION['user_id'])): ?>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
              <li class="nav-item"><a href="admin_dashboard.php" class="btn btn-light fw-bold"><i
                    class="bi bi-speedometer2 me-1"></i>Dashboard Admin</a></li>
            <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'provider'): ?>
              <li class="nav-item"><a href="provider_dashboard.php" class="btn btn-light fw-bold"><i
                    class="bi bi-person-badge me-1"></i>Dashboard Provider</a></li>
            <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'user'): ?>
              <li class="nav-item"><a href="user_dashboard.php" class="btn btn-light fw-bold"><i
                    class="bi bi-person me-1"></i>Dashboard User</a></li>
            <?php endif; ?>
            <li class="nav-item"><a href="logout.php" class="btn btn-outline-light fw-bold"><i
                  class="bi bi-box-arrow-right me-1"></i>Logout</a></li>
          <?php else: ?>
            <li class="nav-item"><a href="../views/login.php" class="btn btn-light fw-bold"><i
                  class="bi bi-box-arrow-in-right me-1"></i>Login</a></li>
            <li class="nav-item"><a href="../views/register.php" class="btn btn-outline-light fw-bold"><i
                  class="bi bi-person-plus me-1"></i>Register</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>
  <!-- Company Profile Section -->
  <div class="container mb-5">
    <div class="row align-items-center py-4">
      <div class="col-lg-6 mb-4 mb-lg-0">
        <h1 class="company-title">GoService - Solusi Layanan Jasa Terpercaya</h1>
        <p class="company-lead">Temukan dan pesan berbagai layanan profesional dengan mudah, cepat, dan aman. GoService
          hadir untuk membantu Anda dalam segala kebutuhan, mulai dari perbaikan, instalasi, kebersihan, hingga layanan
          khusus untuk kantor dan gedung. Semua penyedia jasa kami telah terverifikasi dan berpengalaman, sehingga Anda
          bisa tenang mempercayakan kebutuhan Anda pada kami.</p>
        <ul class="list-unstyled mb-3 company-benefit">
          <li><i class="bi bi-check-circle-fill text-danger me-2"></i> <b>Proses pemesanan super mudah</b> cukup
            beberapa klik saja</li>
          <li><i class="bi bi-check-circle-fill text-danger me-2"></i> <b>Penyedia jasa terverifikasi</b> dan
            profesional</li>
          <li><i class="bi bi-check-circle-fill text-danger me-2"></i> <b>Harga transparan</b> dan kompetitif</li>
          <li><i class="bi bi-check-circle-fill text-danger me-2"></i> <b>Dukungan pelanggan 24/7</b> siap membantu Anda
          </li>
        </ul>
        <div class="alert alert-light border-0 p-2 ps-0 mb-0 company-benefit" style="font-size:1.1rem;">
          <i class="bi bi-info-circle text-danger me-2"></i>
          <span>Daftar atau login untuk mulai memesan layanan terbaik dari GoService!</span>
        </div>
      </div>
      <div class="col-lg-6 text-center">
        <img src="../public/logo_GoService.png" alt="GoService Logo"
          style="max-width:320px; width:100%; border-radius:1rem; box-shadow:0 4px 24px rgba(211,47,47,0.10);">
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
  </script>
</body>

</html>