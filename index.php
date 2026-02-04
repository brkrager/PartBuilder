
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
                <a class="aButton fancyButton">Explore</a>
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
                            <div class="image" style="background-image: url('resources/images/Gears.jpeg');"></div>
                            <div class="text">
                                <h2>Gears</h2>
                                <p>Add spur and helical gears to any part - Available for 6 different materials and in 9 different modules. Fully Configure the tooth count, profile shift, and more.</p>
                                <a class="aButton fancyButton" href="/part_builder.php">Create</a>
                            </div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="image" style="background-image: url('resources/images/Bushings.jpeg');"></div>
                            <div class="text">
                                <h2>Bushings</h2>
                                <p>Create a low-friction bearing surface for a shaft. Configure the ID, OD, flange width, and more.</p>
                                <a class="aButton fancyButton" href="/part_builder.php">Create</a>
                            </div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="image" style="background-image: url('resources/images/Shafts.jpeg');"></div>
                            <div class="text">
                                <h2>Shafts</h2>
                                <p>Design a shaft with grooves, flanges, stops, and gears already machined-in. Perfect for rotating assemblies and hinge joints.</p>
                                <a class="aButton fancyButton" href="/part_builder.php">Create</a>
                            </div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="image" style="background-image: url('resources/images/Spacers.jpeg');"></div>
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

            <section class="carousel-section">
            <button class="carousel-btn prev">&#10094;</button>
            <div class="carousel-wrapper">
                <div class="carousel-track">

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="text">
                                <h1>Aluminum 6061-T6</h1>
                                <p>22mm OD × 10mm Length<br>Helical Gear | 1mm module | 14 teeth | 45° helix angle</p>
                                <div class="pricing-container">
                                    <div class="price-column"><p><strong>1:</strong></p><h2>$16.63<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>10:</strong></p><h2>$14.49<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>20:</strong></p><h2>$14.38<span class="perEachText">/ea</span></h2></div>
                                </div>
                            </div>
                            <div class="part-image" style="background-image: url('resources/images/AluminumHelicalGears.jpeg');"></div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="text">
                                <h1>Brass 360-H02</h1>
                                <p>24mm OD × 12mm Length<br>Helical Gear with Hub| 0.8mm module | 26 teeth | 20° helix angle</p>
                                <div class="pricing-container">
                                    <div class="price-column"><p><strong>1:</strong></p><h2>$28.75<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>10:</strong></p><h2>$21.67<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>20:</strong></p><h2>$21.27<span class="perEachText">/ea</span></h2></div>
                                </div>
                            </div>
                            <div class="part-image" style="background-image: url('resources/images/BrassHubGears.jpeg');"></div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="text">
                                <h1>Acetal Homopolymer</h1>
                                <p>21.6mm OD × 27mm Length<br>Herringbone Gear | 0.6mm module | 24 teeth | 45° helix angle</p>
                                <div class="pricing-container">
                                    <div class="price-column"><p><strong>1:</strong></p><h2>$11.59<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>10:</strong></p><h2>$9.51<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>20:</strong></p><h2>$9.40<span class="perEachText">/ea</span></h2></div>
                                </div>
                            </div>
                            <div class="part-image" style="background-image: url('resources/images/Herringbone.jpeg');"></div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="text">
                                <h1>Aluminum 6061-T6</h1>
                                <p>16mm OD × 14mm Length<br>Flanged Bushing | 8mm ID | 2mm wall thickness</p>
                                <div class="pricing-container">
                                    <div class="price-column"><p><strong>1:</strong></p><h2>$20.47<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>10:</strong></p><h2>$18.33<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>20:</strong></p><h2>$18.22<span class="perEachText">/ea</span></h2></div>
                                </div>
                            </div>
                            <div class="part-image" style="background-image: url('resources/images/AluminumBushings.jpeg');"></div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="text">
                                <h1>Brass 360-H02</h1>
                                <p>0.6in OD × 3in Length<br>Flanged Pin | 3/8in pin diameter</p>
                                <div class="pricing-container">
                                    <div class="price-column"><p><strong>1:</strong></p><h2>$32.79<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>10:</strong></p><h2>$25.71<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>20:</strong></p><h2>$25.31<span class="perEachText">/ea</span></h2></div>
                                </div>
                            </div>
                            <div class="part-image" style="background-image: url('resources/images/BrassLongPin.jpeg');"></div>
                        </div>
                    </div>

                    <div class="carousel-item">
                        <div class="image-text-section">
                            <div class="text">
                                <h1>Acetal Homopolymer</h1>
                                <p>32mm OD × 75mm Length<br>3-Gear Shaft | 1mm, 0.6mm modules | Spur and Helical Gears </p>
                                <div class="pricing-container">
                                    <div class="price-column"><p><strong>1:</strong></p><h2>$20.59<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>10:</strong></p><h2>$16.86<span class="perEachText">/ea</span></h2></div>
                                    <div class="price-column"><p><strong>20:</strong></p><h2>$16.66<span class="perEachText">/ea</span></h2></div>
                                </div>
                            </div>
                            <div class="part-image" style="background-image: url('resources/images/Acetal3GearShaft.jpeg');"></div>
                        </div>
                    </div>


                </div>
            </div>
            <button class="carousel-btn next">&#10095;</button>
        </section>

        <div class="section-break"></div>

        <section class="applications">
            <div class="app-card" style="background-image: url('resources/images/Robotics.png');">
                <div class="app-overlay">ROBOTICS</div>
            </div>
            <div class="app-card" style="background-image: url('resources/images/valve.png');">
                <div class="app-overlay">FLUID HANDLING</div>
            </div>
            <div class="app-card" style="background-image: url('resources/images/Automation.png');">
                <div class="app-overlay">AUTOMATION</div>
            </div>
            <div class="app-card" style="background-image: url('resources/images/Animatronics.png');">
                <div class="app-overlay">MODELS</div>
            </div>
        </section>

        <div class="section-break"></div>

    </main>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>


    <script>
    // Full-width sliding carousel logic - supports multiple carousels
    const carousels = document.querySelectorAll('.carousel-section');

    carousels.forEach((carousel) => {
        const track = carousel.querySelector('.carousel-track');
        const items = Array.from(carousel.querySelectorAll('.carousel-item'));
        const prevBtn = carousel.querySelector('.carousel-btn.prev');
        const nextBtn = carousel.querySelector('.carousel-btn.next');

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
    });
    </script>



</body>
</html>