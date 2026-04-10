<?php

include('header.php'); 

if(isset($_POST['update_btn'])) {
    $id = $_POST['id'];
    $sku = $_POST['sku'];
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];

   
    $sql = "UPDATE products SET SKU=?, PRICE=?, quantity=?, data_update=NOW() WHERE Id=?";

    $stmt = $conn->prepare($sql);
    
    $stmt->bind_param("ssdi", $sku, $price, $quantity, $id);

    if($stmt->execute()) {
        echo "<script>alert('Update Successful!'); window.location.href='product.php';</script>";
    } else {
        echo "Error updating record: " . $conn->error;
    }

    $stmt->close();
} else {
  
    header("Location: product.php");
}
?>