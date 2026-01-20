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
                <h2>How We Work</h2>

                <p>Curious about how we turn your designs into reality with just a few clicks?</p>

                <h4>Profile Generation</h4>

                <p>Every part starts with a revolved profile. This is the shape of your part before we cut away any gear teeth, threads, etc. When you upload your design, 
                    create it with X-Y points, or use a template, our server analyzes your profile to 
                    check that it is manufacturable. It also quickly creates a machining strategy so we can give you an accurate cost when you pick your material.</p>

                <div class="centeredDiv"><img src="/resources/images/samplePart_3.png" alt="Profile Generation" /></div>

                <h4>Material Selection</h4>

                <p>You pick your material and we instantly check if we have enough in stock.</p>

                <h4>Added Features</h4>

                <p>Add features like gears, holes, and threads. The price and lead time are instantly re-calculated so you know exactly how much your part will cost. As you
                     add more features, our servers check for common (and uncommon) design flaws or manufacturability errors, then give you warnings or suggestions for adjustment.</p>

                <div class="centeredDiv"><img src="/resources/images/selectGear.png" alt="Add Features" /></div>

                <h4>Order it</h4>

                <p>Once you click order, your parts go into our automated manufacturing queue. Right before your part gets machined, our Computer-Aided-Manufacturing (CAM) 
                    tool instantly checks all the available tools in the machine, strategizes the optimal way to make your part, and generates the G-code for your part in under
                    a second. 
                </p>

                <h4>Manufacturing</h4>

                <p>The G-code gets loaded into the machine and it starts making your part. Most of the time, the process includes facing, inner diameter boring & finishing, outer diameter roughing & 
                    finishing, gear cutting, and then parting. Speeds and feeds are automatically optimized for the chosen material.
                </p>

                <div class="centeredDiv"><img src="/resources/images/spinningPart.jpg" alt="Manufacturing" /></div>

                <h4>Inspection</h4>

                <p>We check a few inner diameters, outer diameters, and gear/thread dimensions over pins, even if you don't ask us to. Not only does this make sure your parts are in-spec,
                    but it helps us know that our machines and tools aren't drifting. If anything doesn't pass, we remake it at no extra charge.
                </p>

                <h4>Packaging and Shipping</h4>

                <p>Once your parts are done, we bubble-wrap each part individually and send them off to you.</p>

        </div>
    </main>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>
    
</body>
</html>