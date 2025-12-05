<?php
require_once '../config/db.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register GoService</title>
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
            <h2 class="mb-4 text-center">Register</h2>
            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $username = $_POST['username'];
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $role = $_POST['role'];
                // Cek username sudah ada atau belum
                $cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $cek->bind_param('s', $username);
                $cek->execute();
                $cek->store_result();
                if ($cek->num_rows > 0) {
                    echo '<div class="alert alert-danger">Username sudah digunakan, silakan pilih username lain.</div>';
                } else {
                    $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param('sss', $username, $password, $role);
                    if ($stmt->execute()) {
                        echo '<div class="alert alert-success">Registrasi berhasil! Silakan <a href="login.php" class="link-red">login</a>.</div>';
                    } else {
                        echo '<div class="alert alert-danger">Registrasi gagal: ' . $conn->error . '</div>';
                    }
                    $stmt->close();
                }
                $cek->close();
            }
            ?>
            <form method="POST" action="register.php">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select">
                        <option value="user">User</option>
                        <option value="provider">Penyedia Jasa</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-red w-100">Register</button>
            </form>
            <p class="mt-3 text-center">Sudah punya akun? <a href="login.php" class="link-red">Login</a></p>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
