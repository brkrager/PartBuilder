<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
    require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_view.php';

    if(!isset($_SESSION['user_id'])) { 
        //user not logged in - this page doesn't make much sense
        header("Location: ../index.php");
        die();
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/part_builder.css">
    <link rel="stylesheet" href="/CSS/toggleSwitch.css">
    <link rel="stylesheet" href="/CSS/customer.css">
    <script src="../JS/partBuilder.js"></script>
</head>
<body>

    <!-- Common Header -->
    <?php 
    include_once $_SERVER['DOCUMENT_ROOT']."/header.php";
    ?>
    

    <main>
        <div id="cartDisplay" class="centeredDiv">
            <div>
                <h1>Shopping Cart</h1>
                <?php display_cart(); ?>
            </div>
            <div>
                <?php cartSummary(); ?>
            </div>
        </div>
    </main>
    



</body>
</html>