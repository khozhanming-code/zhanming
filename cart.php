<?php
include('db.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$u_id = 1; // Keep same test user setting currently used in project

// --- 1. Session quantity update ---
if (isset($_GET['update_id']) && isset($_GET['op'])) {
    $p_id = (int)$_GET['update_id'];
    $op = $_GET['op'];

    if (isset($_SESSION['cart'][$p_id])) {
        if ($op === 'add') {
            $_SESSION['cart'][$p_id]++;
        } elseif ($op === 'min') {
            $_SESSION['cart'][$p_id] = max(1, (int)$_SESSION['cart'][$p_id] - 1);
        }
    }

    header("Location: cart.php");
    exit();
}

// --- 2. Session remove ---
if (isset($_GET['remove'])) {
    $p_id = (int)$_GET['remove'];
    unset($_SESSION['cart'][$p_id]);
    header("Location: cart.php");
    exit();
}

// --- 3. Session clear ---
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit();
}

// --- 4. Checkout: write session cart into DB ---
if (isset($_GET['checkout']) && $_GET['checkout'] == '1') {
    if (empty($_SESSION['cart'])) {
        echo "<script>alert('Cart is empty.'); window.location.href='cart.php';</script>";
        exit();
    }

    $conn->begin_transaction();

    try {
        // Create one cart batch ID and reuse it for all line items
        $digits = ['0','1','2','3','4','5','6','7','8','9'];
        shuffle($digits);
        $randomString = implode('', array_slice($digits, 0, 10));

        $cartIdStmt = $conn->prepare("INSERT INTO cart_id(cart_id) VALUES (?)");
        $cartIdStmt->bind_param("s", $randomString);
        if (!$cartIdStmt->execute()) {
            throw new Exception($conn->error);
        }
        $new_cart_id = $cartIdStmt->insert_id;

        $insertWithQty = $conn->prepare("INSERT INTO carts (p_id, u_id, cart_id, quantity) VALUES (?, ?, ?, ?)");
        $insertNoQty = $conn->prepare("INSERT INTO carts (p_id, u_id, cart_id) VALUES (?, ?, ?)");

        foreach ($_SESSION['cart'] as $p_id => $qty) {
            $p_id = (int)$p_id;
            $qty = max(1, (int)$qty);

            if ($insertWithQty) {
                $insertWithQty->bind_param("iiii", $p_id, $u_id, $new_cart_id, $qty);
                if (!$insertWithQty->execute()) {
                    throw new Exception($conn->error);
                }
            } elseif ($insertNoQty) {
                for ($i = 0; $i < $qty; $i++) {
                    $insertNoQty->bind_param("iii", $p_id, $u_id, $new_cart_id);
                    if (!$insertNoQty->execute()) {
                        throw new Exception($conn->error);
                    }
                }
            } else {
                throw new Exception('Unable to prepare insert statement for carts table.');
            }
        }

        $conn->commit();
        $_SESSION['cart'] = [];
        file_put_contents('cart.json',json_encode($_SESSION['cart']));
        echo "<script>
        alert('Checkout successful!'); 
        window.location.href='checkoutList.php?cart_id=" . $new_cart_id . "';
        </script>";
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Checkout failed: " . addslashes($e->getMessage()) . "'); window.location.href='cart.php';</script>";
        exit();
    }
}

$total_price = 0;
$productRows = [];

if (!empty($_SESSION['cart'])) {
    $productIds = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $types = str_repeat('i', count($productIds));

    $sql = "SELECT Id, SKU, PRICE FROM products WHERE Id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$productIds);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $productRows[(int)$row['Id']] = $row;
    }

    // Remove invalid product IDs from session if product no longer exists
    foreach ($productIds as $pid) {
        if (!isset($productRows[$pid])) {
            unset($_SESSION['cart'][$pid]);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Cart</title>
</head>
<body style="font-family: Arial; background: #f4f4f4; padding: 40px;">

    <div style="max-width: 800px; margin: auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1);">

        <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 10px;">
            <h2 style="margin: 0;">My Shopping Cart</h2>
            <a href="product.php" style="text-decoration: none; color: #007bff; font-weight: bold;">+ Add More Products</a>
        </div>

        <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
            <thead>
                <tr style="background: #f8f8f8;">
                    <th style="padding: 10px; border-bottom: 1px solid #ddd; text-align: left;">Product</th>
                    <th style="padding: 10px; border-bottom: 1px solid #ddd; text-align: left;">Price</th>
                    <th style="padding: 10px; border-bottom: 1px solid #ddd; text-align: center;">Quantity</th>
                    <th style="padding: 10px; border-bottom: 1px solid #ddd; text-align: left;">Subtotal</th>
                    <th style="padding: 10px; border-bottom: 1px solid #ddd; text-align: left;">Action</th>
                </tr>
            </thead>
            <tbody>
<?php
if (!empty($_SESSION['cart']) && !empty($productRows)) {
    foreach ($_SESSION['cart'] as $p_id => $qty) {
        $p_id = (int)$p_id;
        if (!isset($productRows[$p_id])) {
            continue;
        }

        $row = $productRows[$p_id];
        $qty = max(1, (int)$qty);
        $subtotal = (float)$row['PRICE'] * $qty;
        $total_price += $subtotal;
?>
                <tr>
                    <td style="padding: 15px; border-bottom: 1px solid #eee;"><?php echo htmlspecialchars($row['SKU']); ?></td>
                    <td style="padding: 15px; border-bottom: 1px solid #eee;">RM<?php echo number_format((float)$row['PRICE'], 2); ?></td>
                    <td style="padding: 15px; border-bottom: 1px solid #eee; text-align: center;">
                        <a href="cart.php?update_id=<?php echo $p_id; ?>&op=min" style="text-decoration:none; padding: 2px 8px; border: 1px solid #ddd; color: #333;">-</a>
                        <span style="margin: 0 10px; font-weight: bold;"><?php echo $qty; ?></span>
                        <a href="cart.php?update_id=<?php echo $p_id; ?>&op=add" style="text-decoration:none; padding: 2px 8px; border: 1px solid #ddd; color: #333;">+</a>
                    </td>
                    <td style="padding: 15px; border-bottom: 1px solid #eee; font-weight: bold; color: green;">RM<?php echo number_format($subtotal, 2); ?></td>
                    <td style="padding: 15px; border-bottom: 1px solid #eee;">
                        <a href="cart.php?remove=<?php echo $p_id; ?>" style="color: red; text-decoration: none;" onclick="return confirm('Remove?')">Remove</a>
                    </td>
                </tr>
<?php
    }
} else {
    echo "<tr><td colspan='5' style='text-align:center; padding: 40px; color: #999;'>Your cart is empty!</td></tr>";
}
?>
            </tbody>
        </table>

        <div style="margin-top: 30px; border-top: 2px solid #eee; padding-top: 20px; overflow: hidden;">
            <div style="float: right; text-align: right; margin-bottom: 20px;">
                <h3 style="margin: 0;">Grand Total: <span style="color: #d9534f;">RM<?php echo number_format($total_price, 2); ?></span></h3>
            </div>
            <div style="clear: both;"></div>

            <a href="cart.php?clear=1" style="float: left; color: #999; text-decoration: none; padding: 10px 0;" onclick="return confirm('Clear all?')">Empty Cart</a>
            <?php if ($total_price > 0): ?>
                <a href="cart.php?checkout=1" style="float: right; background: #28a745; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; font-weight: bold;">Checkout Now &rarr;</a>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>
