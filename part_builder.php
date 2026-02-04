<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
    require_once 'includes/partBuilder_view.inc.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/part_builder.css">
    <link rel="stylesheet" href="/CSS/toggleSwitch.css">
    <script src="JS/partBuilder.js"></script>
    <script src="JS/dxf_to_svg_converter.js"></script>
</head>
<body onload="loadPartBuilder();">

    <!-- Common Header -->
    <?php 
    include_once $_SERVER['DOCUMENT_ROOT']."/header.php";
    ?>
    

    <main>

        <!-- Circles that indicate the step number -->
        <div style="text-align:center; margin-top: 20px;" id="stepTracker">
            <span class="stepIndicator">Profile</span>
            <span class="stepIndicator">Material</span>
            <span class="stepIndicator">Gears</span>
            <!-- <span class="stepIndicator">Threads & Holes</span>
            <span class="stepIndicator">Keyways & Flats</span> -->
            <span class="stepIndicator">Review</span>
        </div>

        <!-- Input Wizard -->
        <section id="partBuilderForm" action="">

            <?php PB_generatePage(); ?>


        </section>

                <!-- BACK/NEXT footer -->
        <footer>
            <form id ="PB_Submit" action="includes/PB_Submit_FormHandler.inc.php" method="post">
                <?php PB_currentTabView(); ?>
            </form>
        </footer>

    </main>
    



</body>
</html>