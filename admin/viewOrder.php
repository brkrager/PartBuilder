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
    <link rel="stylesheet" href="/CSS/customer.css">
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
                <a href="/admin/index.php" class="aButton">Back to Dashboard</a>
                <?php displayOrder(); ?>
                <a href="/admin/index.php" class="aButton">Back to Dashboard</a>
            </div>
        </div>


    </main>
    



</body>
</html>

<script> 

function changePartStatus(partID) {
    var newStatus = document.getElementById("partStatus_"+partID).value;
    document.getElementById("newPartStatus_"+partID).value = newStatus;
}

function overrideMaterial(partID) {
    var material = document.getElementById("overrideMaterialSelect_"+partID).value;
    document.getElementById("overrideMaterial_"+partID).value = material;
    if (material != "none") {
        document.getElementById("partCard_"+partID).classList.add("partCardRed");
    } else {
        document.getElementById("partCard_"+partID).classList.remove("partCardRed");
    }
    
}

</script>


