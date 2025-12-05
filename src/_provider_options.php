<?php
require_once '../config/db.php';
$providers = $conn->query("SELECT id, username FROM users WHERE role='provider' ORDER BY username");
while ($p = $providers->fetch_assoc()) {
    echo '<option value="' . $p['id'] . '">' . htmlspecialchars($p['username']) . ' (ID: ' . $p['id'] . ')</option>';
}
