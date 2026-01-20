<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/materialDB_view.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/information.css">
</head>
<body>

    <!-- Common Header -->
    <?php include $_SERVER['DOCUMENT_ROOT']."/header.php" ?>
    
    <main>
        <div class="centeredDiv">
            
            <div class="materialInfo">
                <h1>Acetal Homopolymer</h1>
                <?php createMaterialLimitsTable(1) ?>
            </div>
        </div>
    </main>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>

</body>
</html>