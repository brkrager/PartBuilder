
<?php require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php 
        include $_SERVER['DOCUMENT_ROOT']."/headContent.php" 
    ?>
    <link rel="stylesheet" href="/CSS/index.css">
</head>
<body>

    <!-- Common Header -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/header.php" ?>

    <main>
        <section class="hero">
            <video autoplay muted loop playsinline class="hero-video" src="/resources/videos/GearKingHob.mov" type="video/mov">
            </video>
            <div class="hero-overlay">
                <h1>Fully-Automated Custom Gears, Shafts, and Lathe Parts</h1>
                <p>Site Under Construction - Images are placeholders</p>
                <a class="aButton fancyButton" href="/part_builder.php">GET INSTANT PRICING NOW</a>
            </div>
        </section>

        <div class="section-break"></div>

        <section class="image-text-section">
            <div class="text">
                <h2>CNC-Machined Metal & Plastic Parts</h2>
                <p>Our 5-axis machining lets us cut your revolved profiles and seamlessly gear-cut within the same setup — no extra handling, no wasted time. Combined with our fully automated CAM system, CogChamp delivers custom, low-volume parts faster than anyone else.</p>
                <button class="fancyButton">Explore</button>
            </div>
            <div class="image" style="background-image: url('/resources/images/BrassGear.png');"></div>
        </section>

        <div class="section-break"></div>

        <section class="carousel-section">
            <button class="carousel-btn prev">&#10094;</button>
            <div class="carousel-wrapper">
                <div class="carousel-track">
                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="image" style="background-image: url('resources/images/Gears.png');"></div>
                            <div class="text">
                                <h2>Gears</h2>
                                <p>Add spur and helical gears to any part - Available for 6 different materials and in 9 different modules. Fully Configure the tooth count, profile shift, and more.</p>
                                <a class="aButton fancyButton" href="/part_builder.php">Create</a>
                            </div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="image" style="background-image: url('resources/images/Bushings.png');"></div>
                            <div class="text">
                                <h2>Bushings</h2>
                                <p>Create a low-friction bearing surface for a shaft. Configure the ID, OD, flange width, and more.</p>
                                <a class="aButton fancyButton" href="/part_builder.php">Create</a>
                            </div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="image" style="background-image: url('resources/images/Spacers.png');"></div>
                            <div class="text">
                                <h2>Shafts</h2>
                                <p>Design a shaft with grooves, flanges, stops, and gears already machined-in. Perfect for rotating assemblies and hinge joints.</p>
                                <a class="aButton fancyButton" href="/part_builder.php">Create</a>
                            </div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="image" style="background-image: url('resources/images/Spacers.png');"></div>
                            <div class="text">
                                <h2>Spacers</h2>
                                <p>Make a custom spacer or standoff for your electromechanical design.</p>
                                <a class="aButton fancyButton" href="/part_builder.php">Create</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <button class="carousel-btn next">&#10095;</button>
        </section>

        <div class="section-break"></div>

        <section class="applications">
            <div class="app-card" style="background-image: url('resources/images/Robotics.png');">
                <div class="app-overlay">Robotics</div>
            </div>
            <div class="app-card" style="background-image: url('resources/app2.jpg');">
                <div class="app-overlay">Fluid Handling</div>
            </div>
            <div class="app-card" style="background-image: url('resources/app3.jpg');">
                <div class="app-overlay">Automation</div>
            </div>
            <div class="app-card" style="background-image: url('resources/app4.jpg');">
                <div class="app-overlay">Models</div>
            </div>
        </section>

        <div class="section-break"></div>

    </main>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>


    <script>
        // Full-width sliding carousel logic
        const track = document.querySelector('.carousel-track');
        const items = Array.from(document.querySelectorAll('.carousel-item'));
        const prevBtn = document.querySelector('.carousel-btn.prev');
        const nextBtn = document.querySelector('.carousel-btn.next');

        let currentIndex = 0;

        function updateCarousel() {
            const offset = -currentIndex * 100;
            track.style.transform = `translateX(${offset}%)`;
        }

        nextBtn.addEventListener('click', () => {
        currentIndex = (currentIndex + 1) % items.length;
        updateCarousel();
        });

        prevBtn.addEventListener('click', () => {
        currentIndex = (currentIndex - 1 + items.length) % items.length;
        updateCarousel();
        });
    </script>
</body>
</html>