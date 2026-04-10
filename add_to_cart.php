<?php
include('db.php'); 

// 自动处理 Session 启动，防止重复启动报错
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['id'])) {
    $p_id = (int)$_GET['id'];

    // 先检查产品是否存在，避免无效 ID 进入购物车
    $check_product = $conn->prepare("SELECT Id FROM products WHERE Id = ? LIMIT 1");
    $check_product->bind_param("i", $p_id);
    $check_product->execute();
    $exists = $check_product->get_result();

    if ($exists && $exists->num_rows > 0) {
        if (isset($_SESSION['cart'][$p_id])) {
            $_SESSION['cart'][$p_id]++;
        } else {
            $_SESSION['cart'][$p_id] = 1;
        }

        header("Location: cart.php");
        exit();
    }
}

header("Location: product.php");
exit();
?>