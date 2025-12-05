<?php
session_start();
require_once '../config/db.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login GoService</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #d32f2f 60%, #fff 100%);
            min-height: 100vh;
        }
        .card {
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.10);
        }
        .btn-red {
            background: #d32f2f;
            color: #fff;
            font-weight: bold;
        }
        .btn-red:hover {
            background: #b71c1c;
            color: #fff;
        }
        .form-label {
            color: #d32f2f;
            font-weight: 500;
        }
        .link-red {
            color: #d32f2f;
            font-weight: bold;
        }
        h2 {
            color: #d32f2f;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container d-flex justify-content-center align-items-center" style="min-height:100vh;">
        <div class="card p-4 w-100" style="max-width:400px;">
            <h2 class="mb-4 text-center">Login</h2>
            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $username = $_POST['username'];
                $password = $_POST['password'];
                $sql = "SELECT * FROM users WHERE username = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('s', $username);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    if (password_verify($password, $row['password'])) {
                        $_SESSION['user_id'] = $row['id'];
                        $_SESSION['username'] = $row['username'];
                        $_SESSION['role'] = $row['role'];
                        // Redirect sesuai role
                        if ($row['role'] === 'admin') {
                            header('Location: ../src/admin_dashboard.php');
                        } elseif ($row['role'] === 'provider') {
                            header('Location: ../src/provider_dashboard.php');
                        } else {
                            header('Location: ../src/user_dashboard.php');
                        }
                        exit;
                    } else {
                        echo '<div class="alert alert-danger">Password salah!</div>';
                    }
                } else {
                    echo '<div class="alert alert-danger">Login gagal! Username tidak ditemukan.</div>';
                }
                $stmt->close();
            }
            ?>
            <form method="POST" action="login.php">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <!-- Field Role dihapus, role diambil otomatis dari database -->
                <button type="submit" class="btn btn-red w-100">Login</button>
            </form>
            <p class="mt-3 text-center">Belum punya akun? <a href="register.php" class="link-red">Register</a></p>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
