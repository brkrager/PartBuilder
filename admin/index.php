<?php
    include_once $_SERVER['DOCUMENT_ROOT'].'/admin/header.php';
    include_once $_SERVER['DOCUMENT_ROOT'].'/admin/admin_view.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/part_builder.css">
    <link rel="stylesheet" href="/CSS/toggleSwitch.css">
    <script src="../JS/partBuilder.js"></script>
</head>
<body>

    <!-- Common Header -->
    <?php 
    include_once $_SERVER['DOCUMENT_ROOT']."/header.php";
    ?>
    

    <main>
        <div class="centeredDiv">
            <div>
                <h1>ADMIN DASHBOARD</h1>
                <div class="centeredDiv">
                    <div class="accordion">
                        <a href="/admin/machineUtils.php" class="aButton">Machine Utilities</a>
                        <a href="#inventory" class="aButton">Manage Inventory</a>
                    </div>
                    <div class="accordion">
                        <?php displayOpenOrders(); ?>
                        <?php displayClosedOrders(); ?>
                    </div>
                </div>
                
                
            </div>
        </div>


    </main>
    



</body>
</html>



