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

    <div class="container">
        <h1>Learn More</h1>
        <p class="subtitle">Everything you need to know about CogChamp and gear manufacturing</p>

        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search articles...">
        </div>



        <div id="articlesContainer">
            <!-- Company Category -->
            <div class="category-section category-company" data-category="company" style="background-image: url('resources/images/Bugs2.jpeg');">
                <div class="category-header">
                    <h2> About CogChamp</h2>
                </div>
                <div class="articles-grid">
                    <a href="/learn_more/aboutUs.php" class="article-card" data-keywords="company mission history">
                        <h4>About the Company</h4>
                        <p>Learn more about CogChamp's mission and history.</p>
                        <span class="read-more">Read More →</span>
                    </a>

                    <a href="/learn_more/howWeWork.php" class="article-card" data-keywords="process workflow automation">
                        <h4>How We Work</h4>
                        <p>Curious about how we turn your designs into reality with just a few clicks?</p>
                        <span class="read-more">Read More →</span>
                    </a>

                    <a href="/learn_more/moreLikeUs.php" class="article-card extra-article" data-keywords="similar companies resources alternatives">
                        <h4>Where can I find more companies like CogChamp?</h4>
                        <p>We love companies that offer instant pricing, fast-turnaround custom parts, and reasonable costs. If you're looking for more resources like us, check out these brands:</p>
                        <span class="read-more">Read More →</span>
                    </a>
                </div>
                <button class="view-more-btn" onclick="toggleCategory(this)">View More (1)</button>
            </div>

            <!-- Design Category -->
            <div class="category-section category-design" data-category="design" style="background-image: url('resources/images/gearDesign.jpg');";
">
                <div class="category-header">
                    <h2> Design & Engineering</h2>
                </div>
                <div class="articles-grid">
                    <a href="/learn_more/designRules.php" class="article-card" data-keywords="design rules guidelines specifications">
                        <h4>Design Rules</h4>
                        <p>Check these rules to see if CogChamp can manufacture your design.</p>
                        <span class="read-more">Read More →</span>
                    </a>

                    <a href="/learn_more/helicalGears.php" class="article-card" data-keywords="gears spur helical terminology">
                        <h4>Spur and Helical Gears</h4>
                        <p>The classic starting point for the gear world, the spur and helical gears are the most simple and versatile of them all. Here are some introductions to the terminology used by gear experts.</p>
                        <span class="read-more">Read More →</span>
                    </a>

                    <a href="/learn_more/whyNoWork.php" class="article-card extra-article" data-keywords="limitations constraints automation boundaries">
                        <h4>Why Can't CogChamp Make My Part?</h4>
                        <p>CogChamp prioritizes automation to keep costs low and lead-times fast, and sometimes that means a perfectly good design doesn't fit within the boundaries of what we can automate right now. Here are some common reasons for why our machines might not be the right fit for your design:</p>
                        <span class="read-more">Read More →</span>
                    </a>
                </div>
                <button class="view-more-btn" onclick="toggleCategory(this)">View More (1)</button>
            </div>

            <!-- Manufacturing Category -->
            <div class="category-section category-manufacturing" data-category="manufacturing" style="background-image: url('resources/images/BigPileOfParts.jpeg');">
                <div class="category-header">
                    <h2> Manufacturing</h2>
                </div>
                <div class="articles-grid">

                    <a href="/learn_more/manufacturing.php" class="article-card" data-keywords="manufacturing lathe operation tool live center burr">
                        <h4>Manufacturing Capabilities</h4>
                        <p>Read this for a crash-course on Design-for-Manufacturability with CogChamp's machines.</p>
                        <span class="read-more">Read More →</span>
                    </a>

                    <a href="/learn_more/howAreCogChampGearsMade.php" class="article-card" data-keywords="manufacturing hobbing process production">
                        <h4>How are CogChamp gears made?</h4>
                        <p>Cogchamp primarily uses hobbing to cut gear teeth.</p>
                        <span class="read-more">Read More →</span>
                    </a>

                    <a href="/learn_more/comingSoon.php" class="article-card extra-article" data-keywords="future capabilities pipeline roadmap">
                        <h4>Coming Soon</h4>
                        <p>Have a sneak-peek at our capabilities pipeline to see if your unique manufacturing needs are coming to CogChamp</p>
                        <span class="read-more">Read More →</span>
                    </a>
                </div>
                <button class="view-more-btn" onclick="toggleCategory(this)">View More (1)</button>
            </div>
        </div>

        <div id="noResults" class="no-results hidden">
            <h3>No articles found</h3>
            <p>Try a different search term</p>
        </div>
    </div>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>

    <script>
        // Toggle category expansion
        function toggleCategory(btn) {
            const section = btn.closest('.category-section');
            const isExpanded = section.dataset.expanded === 'true';
            
            section.dataset.expanded = !isExpanded;
            
            if (!isExpanded) {
                btn.textContent = btn.textContent.replace('View More', 'View Less');
            } else {
                btn.textContent = btn.textContent.replace('View Less', 'View More');
            }
        }

        // Update view more button counts based on screen size
        function updateViewMoreCounts() {
            document.querySelectorAll('.category-section').forEach(section => {
                const allArticles = section.querySelectorAll('.article-card');
                const btn = section.querySelector('.view-more-btn');
                
                if (!btn) return;
                
                let visibleCount;
                const width = window.innerWidth;
                
                if (width >= 1100) {
                    visibleCount = 2;
                } else {
                    visibleCount = 2;
                }
                
                const hiddenCount = allArticles.length - visibleCount;
                
                if (hiddenCount > 0) {
                    const currentText = btn.textContent;
                    const isExpanded = section.dataset.expanded === 'true';
                    const action = isExpanded ? 'View Less' : 'View More';
                    btn.textContent = `${action} (${hiddenCount})`;
                    btn.style.display = 'block';
                } else {
                    btn.style.display = 'none';
                }
            });
        }

        // Initialize
        document.querySelectorAll('.category-section').forEach(section => {
            section.dataset.expanded = 'false';
        });
        
        updateViewMoreCounts();
        window.addEventListener('resize', updateViewMoreCounts);

        // Search functionality
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const articles = document.querySelectorAll('.article-card');
            const sections = document.querySelectorAll('.category-section');
            let visibleCount = 0;

            articles.forEach(article => {
                const title = article.querySelector('h4').textContent.toLowerCase();
                const description = article.querySelector('p').textContent.toLowerCase();
                const keywords = article.dataset.keywords || '';
                
                if (title.includes(searchTerm) || description.includes(searchTerm) || keywords.includes(searchTerm)) {
                    article.classList.remove('hidden');
                    visibleCount++;
                } else {
                    article.classList.add('hidden');
                }
            });

            // Hide empty sections and view more buttons during search
            sections.forEach(section => {
                const visibleArticles = section.querySelectorAll('.article-card:not(.hidden)');
                const viewMoreBtn = section.querySelector('.view-more-btn');
                
                if (searchTerm && visibleArticles.length === 0) {
                    section.style.display = 'none';
                } else {
                    section.style.display = 'block';
                }

                // Hide view more button during search
                if (viewMoreBtn) {
                    viewMoreBtn.style.display = searchTerm ? 'none' : 'block';
                }
                
                // Reset expanded state when searching
                if (searchTerm) {
                    section.dataset.expanded = 'true';
                } else {
                    section.dataset.expanded = 'false';
                }
            });
            
            // Update counts after search clears
            if (!searchTerm) {
                updateViewMoreCounts();
            }

            // Show no results message
            document.getElementById('noResults').classList.toggle('hidden', visibleCount > 0);
            document.getElementById('articlesContainer').classList.toggle('hidden', visibleCount === 0);
        });


    </script>
</body>
    

</html>