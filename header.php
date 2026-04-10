<?php 
session_start();
include("db.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="style.css";>
</head>
<body>
    <nav class="navbar">    
        <div class="logo">
            <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRShzihMNw_bWvfCkes_vRLtk1OyZAy47YfNQ&s" alt="Logo">
        </div>
        <ul class="nav-links">
            <li><a href="main.php">Home</a></li>
            <li><a href="#">Product</a></li>
            <li><a href="cart.php">Cart</a></li>
            <li><a href="checkoutList.php">Checkout list</a></li>
            <li>
                <?php if (isset($_SESSION["username"])&& $_SESSION["username"]!=""){?>
                    <a href="#"><?=$_SESSION['username']?></a>
                    <div class="submenu">
                        <ul class="dropdown">
                            <li><a href="profile.php">profile</a></li>
                            <li><a href="logout.php">Logout</a></li>
                        </ul>
                </div>
                <?php }else{ ?>
                    <a href="index.php">Login</a>
                    <a href="register.php">Register</a>
                <?php } ?>
            </li>
        </ul>
    </nav>
