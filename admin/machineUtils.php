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
                <h1>Machine Utilities</h1>
                <div class="accordion">
                    <?php display_machineUtils(); ?>
                    <a href="/admin/index.php" class="aButton">Back to Dashboard</a>
                </div>
            </div>
        </div>


    </main>
    



</body>
</html>



