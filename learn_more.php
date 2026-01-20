<?php require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
        include $_SERVER['DOCUMENT_ROOT']."/headContent.php" 
    ?>
    <link rel="stylesheet" href="/CSS/information.css">
</head>
<body>

    <!-- Common Header -->
    <?php include $_SERVER['DOCUMENT_ROOT']."/header.php" ?>
    
    <main>
        <div class="centeredDiv">
            <div>
                <a href="/learn_more/aboutUs.php" class="learnMoreCard" > 
                    <div>
                        <h4>About the Company</h4>
                        <p>Learn more about CogChamp's mission and history.</p>
                        <p class = "coloredText"> Read More</p>
                    </div>
                </a>

                <a href="/learn_more/howWeWork.php" class="learnMoreCard" > 
                    <div>
                        <h4>How We Work</h4>
                        <p>Curious about how we turn your designs into reality with just a few clicks?</p>
                        <p class = "coloredText"> Read More</p>
                    </div>
                </a>

                <a href="/learn_more/designRules.php" class="learnMoreCard" > 
                    <div>
                        <h4>Design Rules</h4>
                        <p>Check these rules to see if CogChamp can manufacture your design.</p>
                        <p class = "coloredText"> Read More</p>
                    </div>
                </a>

                <a href="/learn_more/helicalGears.php" class="learnMoreCard" > 
                    <div>
                        <h4>Spur and Helical Gears</h4>
                        <p>The classic starting point for the gear world, the spur and helical gears are the most simple and versatile of them all. 
                            Here are some introductions to the terminology used by gear experts.</p>
                        <p class = "coloredText"> Read More</p>
                    </div>
                </a>

                <a href="/learn_more/howAreCogChampGearsMade.php" class="learnMoreCard" > 
                    <div>
                        <h4>How are CogChamp gears made?</h4>
                        <p>Cogchamp primarily uses hobbing to cut gear teeth.</p>
                        <p class = "coloredText"> Read More</p>
                    </div>
                </a>

                <a href="/learn_more/whyNoWork.php" class="learnMoreCard" > 
                    <div>
                        <h4>Why Can't CogChamp Make My Part?</h4>
                        <p>CogChamp prioritizes automation to keep costs low and lead-times fast, and sometimes that means a perfectly good design 
                            doesn't fit within the boundaries of what we can automate right now. Here are some common reasons for why our machines 
                            might not be the right fit for your design:</p>
                        <p class = "coloredText"> Read More</p>
                    </div>
                </a>

                <a href="/learn_more/comingSoon.php" class="learnMoreCard" > 
                    <div>
                        <h4>Coming Soon</h4>
                        <p>Have a sneak-peek at our capabilities pipeline to see if your unique manufacturing needs are coming to CogChamp</p>
                        <p class = "coloredText"> Read More</p>
                    </div>
                </a>

                <a href="/learn_more/moreLikeUs.php" class="learnMoreCard" > 
                    <div>
                        <h4>Where can I find more companies like CogChamp?</h4>
                        <p>We love companies that offer instant pricing, fast-turnaround custom parts, and reasonable costs. If you're 
                            looking for more resources like us, check out these brands:</p>
                        <p class = "coloredText"> Read More</p>
                    </div>
                </a>

                

            </div>
        </div>


    </main>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>

</body>
</html>