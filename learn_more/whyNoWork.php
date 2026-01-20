<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
</head>
<body>

    <!-- Common Header -->
    <?php include $_SERVER['DOCUMENT_ROOT']."/header.php" ?>
    
    <main>
        <div class="centeredDiv">
            <div class="textWall">
                <h2>Why Can't CogChamp Make My Part?</h2>

                <p>CogChamp prioritizes automation to keep costs low and lead-times fast, and sometimes that means a perfectly good design doesn't fit within 
                    the boundaries of what we can automate right now. Here are some common reasons for why our machines might not be the right fit for your design:</p>

                <ol>
                    <li>The design violates our <a href="/learn_more/designRules.php">design rules</a>. Some of these rules are basic, like “the part must have non-zero volume.”  Others are limitations of 
                        the types of tools and machines we are ready to automate right now. For example, we are not yet ready for internal grooves cut into the 
                        inside of the central bore. These design rules are constantly changing as we develop new capabilities, so please bear with us.</li>
                    <li>The design doesn't fit within the material limits for the chosen material. The material limits are set by the properties of the material 
                        chosen as well as the work size and tool selection associated with all machines available for that material.</li>
                    <li>The automated CAM program chose to cut the part in a specific orientation, and it can't access all of the features. The program chooses 
                        one end of the revolved profile to stay attached to the bar stock while being machined based on the following factors:
                        <ol>
                            <li>If the part has an inner bore, the largest bore diameter faces away from the stock.</li>
                            <li>(If above is not definitive) if the wall thickness (outer radius - inner radius) is less than 0.040 inches on one side, that 
                                side faces away from the stock.</li>
                            <li>(If above is not definitive) The orientation that would result in the lowest ratio of Length:Diameter at any point along the profile is selected.</li>
                            <li>(If above is not definitive) the side with the smallest surface area (still greater than 0.025 square inches) faces away from 
                                the stock.</li>
                        </ol>
                    </li>
                    <li>The revolved profile isn't a great fit for the gear or thread you want to put on it. This could mean:
                        <ol>
                            <li>The revolved profile's diameter is too small for the gear or thread. When matching the profile to a gear, the profile should 
                                ideally match the addendum circle of the gear. When matching to a thread, the profile should match the outermost diameter of
                                 any external thread, and the internal diameter of any internal thread. In general, the profile should have all the material
                                 filled in that the gear or thread will cut away (in other words, the profile would have the diameter that you could measure with calipers).</li>
                            <li>The revolved profile's diameter is too big for the gear or thread. We don't currently auto-truncate the profile when a gear 
                                or thread would cut too deeply into it. We do this to preserve any nearby desired features. As stated above, it is best to 
                                match the profile to the addendum circle of a gear, the outer diameter of an external thread, or the internal diameter of an internal thread.</li>
                            <li>You're trying to cut a compound gear stack or herringbone gear and the gears are too close to each other. See 
                                <a href="/learn_more/howAreCogChampGearsMade.php">How are CogChamp gears made?</a> 
                                to see why this can be a problem.</li>
                        </ol>
                    </li>
                </ol>


            </div>
        </div>
    </main>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>
    
</body>
</html>