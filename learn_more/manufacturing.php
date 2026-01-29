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
            <div class="textWall">
                <h2>Manufacturing Capabilities</h2>

                <p>Read this for a crash-course on Design-for-Manufacturability with CogChamp's machines.</p>

            
                <h4>Backside Considerations</h4>

                <p>Our machine doesn't have a sub-spindle, so it can't do backside operations. The "back" surface of the part must be flat (it can have a through-hole). And to automate as much as possible, the chuck only holds onto a "handle" of additional stock - never the part itself.
                    <br><br>When your part gets cut off from the stock, there is usually a small "nub" on non-through-hole parts or a "annular ring" on through-hole parts. We'll clean these up by hand or manual lathe if possible. If you'd like us to do something different, make sure to tell us when you place your order.</p>

                <div class="centeredDiv"><img src="/resources/images/backsideConsiderations.png" alt="Backside Considerations" /></div>

                <h4 id="ChoosingBackside">Choosing the Backside</h4>

                <p>The "back" of the part (the side that points toward the chuck) is automatically chosen by our software based on the following rules:</p>
                <ol>
                    <li>If the part has an inner bore, the largest bore diameter faces away from the chuck.</li>
                    <li>(If above is not definitive) if the wall thickness (outer radius - inner radius) is less than 0.040 inches on one side, that 
                        side faces away from the chuck.</li>
                    <li>(If above is not definitive) The orientation that would result in the lowest ratio of Length:Diameter at any point along the profile is selected.</li>
                    <li>(If above is not definitive) the side with the smallest surface area (still greater than 0.025 square inches) faces away from 
                        the chuck.</li>
                </ol>

                <div class="centeredDiv"><img src="/resources/images/.png" alt="Lathe Diagram" /></div>

                <h4>Tool Radii</h4>

                <p>We did our best to choose tools that give the best balance between durability and lowest tool radius, so you can get sharp corners in your parts. As a general rule of thumb, expect tool radii of up to 0.006 inches for internal bores, and up to 0.016 inches for external turned features. This does not affect gear surfaces.
                </p>

                <div class="centeredDiv"><img src="/resources/images/.png" alt="tool radii" /></div>

                <h4>Live Center / Center Drills</h4>

                <p>If your part has small diameters compared to its overall length, it will likely need a Live Center - an additional point of support for the "free" end of the part that faces away from the chuck. 
                <br><br>For parts with an internal bore, the Live Center can seat itself in the bore.
                <br><br>For parts with no internal bore, we have to drill a tiny "center drill" for the Live Center to fit into. These are pretty common - once you know what they are, you'll see them on everything.</p>

                <div class="centeredDiv"><img src="/resources/images/.jpg" alt="Part with center drill and live center" /></div>

                <h4>Deburring</h4>

                <p>Burrs happen on most machining operations, but they can be especially pesky for gears. We give every gear a deburring with a high-speed brushing tool after machining. 
                </p>

                <h4>How our Lathe Works</h4>

                <p>There's lots of CNC lathes out there that do some pretty cool stuff, but we wanted something a little different. We needed a lathe that would turn a part, cut gears into it, and then part it off - all in one setup. 
                    <br><br>Oh, and it had to run off of a dryer outlet in a garage. That didn't leave many commercial options. So we built our own! Its name is Bugs.</p>

                <div class="centeredDiv"><img src="/resources/images/Bugs.jpeg" alt="Bugs the 5-axis Lathe" /></div>

        </div>
    </main>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>
    
</body>
</html>