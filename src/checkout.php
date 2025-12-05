<?php
session_start();
require_once '../config/db.php';
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
if (empty($cart)) {
    // Fitur keranjang dihapus, tidak perlu redirect ke cart.php
    exit;
}
// Contoh: redirect ke halaman order untuk jasa pertama (bisa dikembangkan multi-order)
$first_service = $cart[0];
header('Location: order.php?service_id=' . intval($first_service));
exit;
