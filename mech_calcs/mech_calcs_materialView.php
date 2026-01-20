<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/materialDB_view.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/part_builder.css">
    <link rel="stylesheet" href="/CSS/mech_calcs.css">
    <link rel="stylesheet" href="/CSS/toggleSwitch.css">
</head>
<body>

<!-- Common Header -->
<?php include $_SERVER['DOCUMENT_ROOT']."/header.php" ?>
    

    <main>
        
        <div class="mech-calcs-section2">
            <div class="mech-calcs-section3">
                <table class="dataTable" id="mech_calcs_materialTable">
                    <tr>
                        <th>Common Name</th>
                        <th>Density</th>
                        <th>Yield Strength</th>
                        <th>Ultimate Strength</th>
                        <th>Shear Strength</th>
                        <th>Flexural Strength</th>
                        <th>Elastic Modulus</th>
                        <th>Shear Modulus</th>
                        <th>Flexural Modulus</th>
                        <th>Poissons Ratio</th>
                        <th>Hardness</th>
                        <th>Elongation at Break</th>
                        <th>Elongation at Yield</th>
                    </tr>
                    <tr>
                        <th></th>
                        <th>g/cc</th>
                        <th>MPa</th>
                        <th>MPa</th>
                        <th>MPa</th>
                        <th>MPa</th>
                        <th>GPa</th>
                        <th>GPa</th>
                        <th>GPa</th>
                        <th></th>
                        <th></th>
                        <th>%</th>
                        <th>%</th>
                    </tr>
                    <?php fillMechCalcsMaterialsTable(); ?>
                </table>

            </div>
        
        </div>

    </main> 

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>

</body>
<script src=" ../JS/main.js"></script>
</html>