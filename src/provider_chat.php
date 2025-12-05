<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'provider') {
    header('Location: ../views/login.php');
    exit;
}
require_once '../config/db.php';
$provider_id = $_SESSION['user_id'];
// Ambil daftar user yang pernah order ke provider
$users = $conn->query("SELECT DISTINCT u.id, u.username FROM orders o JOIN users u ON o.user_id = u.id WHERE o.assigned_provider_id = $provider_id");
$user_list = [];
while ($row = $users->fetch_assoc()) {
    $user_list[] = $row;
}
// Pilih user untuk chat
$chat_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : ($user_list[0]['id'] ?? 0);
// Ambil pesan
$messages = [];
if ($chat_user_id) {
    $msg_result = $conn->query("SELECT m.*, u.username as sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE (m.sender_id = $provider_id AND m.receiver_id = $chat_user_id) OR (m.sender_id = $chat_user_id AND m.receiver_id = $provider_id) ORDER BY m.sent_at ASC");
    while ($row = $msg_result->fetch_assoc()) {
        $messages[] = $row;
    }
}
// Kirim pesan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message']) && $chat_user_id) {
    $msg = $conn->real_escape_string($_POST['message']);
    $conn->query("INSERT INTO messages (sender_id, receiver_id, message) VALUES ($provider_id, $chat_user_id, '$msg')");
    header('Location: provider_chat.php?user_id=' . $chat_user_id);
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Chat dengan User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .chat-box {height:350px;overflow-y:auto;background:#fff;border-radius:12px;border:1px solid #eee;padding:16px;}
        .chat-msg {margin-bottom:12px;}
        .chat-msg.me {text-align:right;}
        .chat-msg .bubble {display:inline-block;padding:8px 16px;border-radius:16px;max-width:70%;}
        .chat-msg.me .bubble {background:#d32f2f;color:#fff;}
        .chat-msg.other .bubble {background:#f5f5f5;color:#333;}
    </style>
</head>
<body style="background: linear-gradient(135deg, #fff 30%, #d32f2f 100%); min-height:100vh;">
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
    <div class="card mx-auto p-4 shadow" style="max-width:600px;">
        <h4 class="mb-3 text-danger"><i class="bi bi-chat-dots me-2"></i>Chat dengan User</h4>
        <form method="get" class="mb-3">
            <div class="input-group">
                <label class="input-group-text">Pilih User</label>
                <select name="user_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($user_list as $u): ?>
                        <option value="<?= $u['id'] ?>" <?= $u['id'] == $chat_user_id ? 'selected' : '' ?>><?= htmlspecialchars($u['username']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
        <div class="chat-box mb-3">
            <?php if (count($messages) === 0): ?>
                <div class="text-muted text-center">Belum ada pesan.</div>
            <?php else: ?>
                <?php foreach ($messages as $msg): ?>
                    <div class="chat-msg <?= $msg['sender_id'] == $provider_id ? 'me' : 'other' ?>">
                        <div class="bubble">
                            <small class="d-block text-muted mb-1" style="font-size:0.85em;">
                                <?= $msg['sender_id'] == $provider_id ? 'Saya' : htmlspecialchars($msg['sender_name']) ?>,
                                <?= date('d/m/Y H:i', strtotime($msg['sent_at'])) ?>
                            </small>
                            <?= htmlspecialchars($msg['message']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php if ($chat_user_id): ?>
        <form method="post" class="d-flex gap-2">
            <input type="text" name="message" class="form-control" placeholder="Ketik pesan..." required>
            <button type="submit" class="btn btn-danger"><i class="bi bi-send"></i></button>
        </form>
        <?php endif; ?>
        <a href="provider_dashboard.php" class="btn btn-secondary mt-3">Kembali ke Dashboard</a>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
