<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
    require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_view.php';

    if(!isset($_SESSION['user_id'])) { 
        //user not logged in - this page doesn't make much sense
        header("Location: ../index.php");
        die();
    }

    $show = $_GET['show'] ?? "";
    $partsLabel = ($show == "parts") ? "<u>MY PARTS</u>" : "MY PARTS";
    $ordersLabel = ($show == "orders") ? "<u>ORDER HISTORY</u>" : "ORDER HISTORY";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/part_builder.css">
    <link rel="stylesheet" href="/CSS/toggleSwitch.css">
    <link rel="stylesheet" href="/CSS/customer.css">
    <script src="/JS/partBuilder.js"></script>
</head>
<body>

    <!-- Common Header -->
    <?php 
    include_once $_SERVER['DOCUMENT_ROOT']."/header.php";
    ?>
    

    <main>
        <header class="secondary-header">
            <nav class="topnav">
                <ul class="nav-list">
                    <li><a href="/customer/account.php?show=parts"><?= $partsLabel; ?></a></li>
                    <li><a href="/customer/account.php?show=orders"><?= $ordersLabel; ?></a></li>
                    <li><a href="/auth/logout.php">LOGOUT</a></li>
                </ul>
            </nav>
        </header>

        <div class="centeredDiv">
            <div>
                <?php 
                    if ($show == "parts") {
                        display_parts(); 
                    } else if ($show == "orders") {
                        display_orders();
                    }
                ?>
            </div>
        </div>

    </main>
    



</body>

<script>

    function showPartDeleteModal(partID) {
        document.getElementById("deleteModalPartID").value = partID;
        document.getElementById("partDeleteModal").style.display = "flex";
    }
    function hidePartDeleteModal() {
        document.getElementById("partDeleteModal").style.display = "none";
    }


    function updatePricingQty(partID) {
        var A = parseFloat(document.getElementById('partsA_'+partID).innerText);
        var B = parseFloat(document.getElementById('partsB_'+partID).innerText);
        var quantity = document.getElementById('partQty_'+partID).value;
        var prices = getPrices(A, B, quantity);
        document.getElementById('unitPrice_'+partID).innerText = 'Each: $'+prices[0];
        document.getElementById('totalPrice_'+partID).innerText = 'Total: $'+prices[1];

        //copy value to the "real" qty field that gets used in the submit form
        document.getElementById('cartQty_'+partID).value = quantity;
    }



</script>

</html>


