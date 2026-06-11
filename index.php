<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="<?php echo $languageManager->getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('app_name'); ?> | <?php echo __('app_tagline'); ?></title>
    
    <!-- SEO Meta Tags -->
    <title><?php echo __('app_name'); ?> | <?php echo __('app_tagline'); ?> - AI-Powered Journal Analysis Platform</title>
    <meta name="title" content="<?php echo __('app_name'); ?> | <?php echo __('app_tagline'); ?> - AI-Powered Journal Analysis Platform" />
    <meta name="description" content="Transform your journaling experience with <?php echo __('app_name'); ?>. AI-powered analysis, photo-to-text conversion, emotional tracking, and personal development insights. Start your free account today!" />
    <meta name="keywords" content="AI journal analysis, personal development, journaling app, emotional tracking, photo to text, artificial intelligence, mental health, self improvement, diary app, AI insights, mood tracking, writing analysis, Turkish journal app, Spanish journal app, English journal app" />
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />
    <meta name="language" content="<?php echo $languageManager->getCurrentLanguage(); ?>" />
    <meta name="revisit-after" content="1 days" />
    <meta name="author" content="<?php echo __('app_name'); ?> Team" />
    <meta name="copyright" content="© 2024 <?php echo __('app_name'); ?>. All rights reserved." />
    <meta name="rating" content="general" />
    <meta name="distribution" content="global" />
    <meta name="geo.region" content="TR" />
    <meta name="geo.placename" content="Turkey" />
    <meta name="geo.position" content="39.9334;32.8597" />
    <meta name="ICBM" content="39.9334, 32.8597" />
    
    <!-- Canonical URL -->
    <link rel="canonical" href="https://chronixy.com/" />
    
    <!-- Alternate Language Versions -->
    <link rel="alternate" hreflang="en" href="https://chronixy.com/?lang=en" />
    <link rel="alternate" hreflang="tr" href="https://chronixy.com/?lang=tr" />
    <link rel="alternate" hreflang="es" href="https://chronixy.com/?lang=es" />
    <link rel="alternate" hreflang="x-default" href="https://chronixy.com/" />
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website" />
    <meta property="og:url" content="https://chronixy.com/" />
    <meta property="og:title" content="<?php echo __('app_name'); ?> | AI-Powered Journal Analysis Platform" />
    <meta property="og:description" content="Transform your journaling experience with AI-powered analysis, photo-to-text conversion, emotional tracking, and personal development insights. Start your free account today!" />
    <meta property="og:image" content="https://chronixy.com/assets/og-image.jpg" />
    <meta property="og:image:width" content="1200" />
    <meta property="og:image:height" content="630" />
    <meta property="og:image:alt" content="<?php echo __('app_name'); ?> - AI-Powered Journal Analysis Platform" />
    <meta property="og:site_name" content="<?php echo __('app_name'); ?>" />
    <meta property="og:locale" content="<?php echo $languageManager->getCurrentLanguage() === 'tr' ? 'tr_TR' : ($languageManager->getCurrentLanguage() === 'es' ? 'es_ES' : 'en_US'); ?>" />
    <meta property="og:locale:alternate" content="en_US" />
    <meta property="og:locale:alternate" content="tr_TR" />
    <meta property="og:locale:alternate" content="es_ES" />
    
    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:site" content="@chronixy" />
    <meta name="twitter:creator" content="@chronixy" />
    <meta name="twitter:url" content="https://chronixy.com/" />
    <meta name="twitter:title" content="<?php echo __('app_name'); ?> | AI-Powered Journal Analysis Platform" />
    <meta name="twitter:description" content="Transform your journaling experience with AI-powered analysis, photo-to-text conversion, emotional tracking, and personal development insights." />
    <meta name="twitter:image" content="https://chronixy.com/assets/twitter-image.jpg" />
    <meta name="twitter:image:alt" content="<?php echo __('app_name'); ?> - AI-Powered Journal Analysis Platform" />
    
    <!-- Favicon -->
    <link href="assets/logo.svg" rel="icon">
    <link href="assets/logo.svg" rel="apple-touch-icon">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="assets/css/main.css" rel="stylesheet">
    
    <!-- Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=GA_MEASUREMENT_ID"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'GA_MEASUREMENT_ID');
    </script>
    
    <!-- JSON-LD Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebApplication",
        "name": "<?php echo __('app_name'); ?>",
        "alternateName": "Dayflux",
        "description": "AI-powered journal analysis and personal development platform with emotional tracking, photo-to-text conversion, and intelligent insights.",
        "url": "https://chronixy.com",
        "applicationCategory": ["LifestyleApplication", "HealthApplication", "ProductivityApplication"],
        "operatingSystem": "Web Browser",
        "browserRequirements": "Requires JavaScript. Requires HTML5.",
        "softwareVersion": "1.0.0",
        "datePublished": "2024-01-01",
        "dateModified": "<?php echo date('Y-m-d'); ?>",
        "inLanguage": ["en", "tr", "es"],
        "offers": {
            "@type": "Offer",
            "price": "0",
            "priceCurrency": "USD",
            "availability": "https://schema.org/InStock",
            "validFrom": "2024-01-01"
        },
        "creator": {
            "@type": "Organization",
            "name": "<?php echo __('app_name'); ?> Team",
            "url": "https://chronixy.com",
            "logo": "https://chronixy.com/assets/logo.svg",
            "sameAs": [
                "https://twitter.com/chronixy",
                "https://instagram.com/chronixy"
            ]
        },
        "featureList": [
            "AI-powered journal analysis",
            "Photo-to-text conversion",
            "Emotional tracking",
            "Personal development insights",
            "Multi-language support",
            "Secure and private",
            "Progress tracking",
            "AI chat assistant"
        ],
        "screenshot": "https://chronixy.com/assets/app-screenshot.jpg",
        "softwareHelp": "https://chronixy.com/help",
        "supportingData": {
            "@type": "DataCatalog",
            "name": "Journal Analysis Data",
            "description": "AI analysis of journal entries for personal development"
        }
    }
    </script>
    
    <!-- Additional Organization Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "<?php echo __('app_name'); ?>",
        "alternateName": "Dayflux",
        "url": "https://chronixy.com",
        "logo": "https://chronixy.com/assets/logo.svg",
        "description": "AI-powered journal analysis and personal development platform",
        "foundingDate": "2024",
        "founders": [
            {
                "@type": "Person",
                "name": "<?php echo __('app_name'); ?> Team"
            }
        ],
        "contactPoint": {
            "@type": "ContactPoint",
            "telephone": "+90-XXX-XXX-XXXX",
            "contactType": "customer service",
            "email": "dreamlock@dreamlockapp.com",
            "availableLanguage": ["English", "Turkish", "Spanish"]
        },
        "sameAs": [
            "https://twitter.com/chronixy",
            "https://instagram.com/chronixy",
            "https://facebook.com/chronixy"
        ],
        "address": {
            "@type": "PostalAddress",
            "addressCountry": "TR",
            "addressLocality": "Turkey"
        }
    }
    </script>
</head>
<body>
    <!-- Cookie Consent -->
    <div id="cookieConsent" class="cookie-consent">
        <div class="cookie-content">
            <p><?php echo __('cookie_consent'); ?></p>
            <div class="cookie-buttons">
                <button id="acceptCookies" class="btn btn-primary btn-sm"><?php echo __('accept_cookies'); ?></button>
                <button id="declineCookies" class="btn btn-outline-light btn-sm"><?php echo __('decline_cookies'); ?></button>
            </div>
        </div>
    </div>

    <!-- Animated Background -->
    <div class="animated-bg">
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
            <div class="shape shape-4"></div>
            <div class="shape shape-5"></div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#home">
                <img src="assets/logo.svg" alt="<?php echo __('app_name'); ?>" class="logo">
                <span class="brand-text">
                    <span class="white">DAY</span><span class="pink">FLUX</span>
                </span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#features"><?php echo __('features'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#how-it-works"><?php echo __('how_it_works'); ?></a>
                    </li>
                    <li class="nav-item me-2">
                        <?php echo renderLanguageSelector('language-selector-nav'); ?>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-pink btn-sm ms-2" href="login.php"><?php echo __('sign_in'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-outline-pink btn-sm ms-2" href="register.php"><?php echo __('sign_up'); ?></a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <h1 class="hero-title">
                            <?php echo __('seo_hero_title'); ?>
                        </h1>
                        <p class="hero-description">
                            <?php echo __('seo_hero_subtitle'); ?>
                        </p>
                        <div class="hero-buttons">
                            <a href="register.php" class="btn btn-pink btn-lg me-3">
                                <i class="fas fa-rocket me-2"></i>
                                <?php echo __('get_started'); ?>
                            </a>
                            <a href="#how-it-works" class="btn btn-outline-pink btn-lg">
                                <i class="fas fa-play me-2"></i>
                                <?php echo __('learn_more'); ?>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image">
                        <div class="text-center">
                            <i class="fas fa-book-open fa-5x text-pink mb-3"></i>
                            <h3 class="text-white"><?php echo __('app_tagline'); ?></h3>
                            <p class="text-muted"><?php echo __('app_tagline'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="section-title"><?php echo __('seo_features_title'); ?></h2>
                    <p class="section-description">
                        <?php echo __('seo_cta_description'); ?>
                    </p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-pen-fancy"></i>
                        </div>
                        <h3><?php echo __('smart_journaling'); ?></h3>
                        <p><?php echo __('smart_journaling_desc'); ?></p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-camera"></i>
                        </div>
                        <h3><?php echo __('photo_text_conversion'); ?></h3>
                        <p><?php echo __('photo_text_conversion_desc'); ?></p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-robot"></i>
                        </div>
                        <h3><?php echo __('ai_analysis_feature'); ?></h3>
                        <p><?php echo __('ai_analysis_feature_desc'); ?></p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h3><?php echo __('ai_chat_feature'); ?></h3>
                        <p><?php echo __('ai_chat_feature_desc'); ?></p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3><?php echo __('progress_tracking'); ?></h3>
                        <p><?php echo __('progress_tracking_desc'); ?></p>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3><?php echo __('secure_private'); ?></h3>
                        <p><?php echo __('secure_private_desc'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section id="how-it-works" class="how-it-works-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="section-title"><?php echo __('how_it_works'); ?></h2>
                    <p class="section-description">
                        3 basit adımda günlük yazma deneyiminizi dönüştürün
                    </p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="step-card">
                        <div class="step-number">1</div>
                        <h3><?php echo __('step_1'); ?></h3>
                        <p><?php echo __('step_1_desc'); ?></p>
                        <div class="step-icon">
                            <i class="fas fa-edit"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="step-card">
                        <div class="step-number">2</div>
                        <h3><?php echo __('step_2'); ?></h3>
                        <p><?php echo __('step_2_desc'); ?></p>
                        <div class="step-icon">
                            <i class="fas fa-brain"></i>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="step-card">
                        <div class="step-number">3</div>
                        <h3><?php echo __('step_3'); ?></h3>
                        <p><?php echo __('step_3_desc'); ?></p>
                        <div class="step-icon">
                            <i class="fas fa-comments"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="cta-title"><?php echo __('cta_title'); ?></h2>
                    <p class="cta-description">
                        <?php echo __('cta_desc'); ?>
                    </p>
                    <div class="cta-buttons">
                        <a href="register.php" class="btn btn-pink btn-lg me-3">
                            <i class="fas fa-user-plus me-2"></i>
                            <?php echo __('free_signup'); ?>
                        </a>
                        <a href="#features" class="btn btn-outline-pink btn-lg">
                            <i class="fas fa-info-circle me-2"></i>
                            <?php echo __('more_info'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <div class="footer-brand">
                        <img src="assets/logo.svg" alt="<?php echo __('app_name'); ?>" class="footer-logo">
                        <h3><?php echo __('app_name'); ?></h3>
                        <p><?php echo __('app_tagline'); ?></p>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6">
                    <h4><?php echo __('product'); ?></h4>
                    <ul>
                        <li><a href="#features"><?php echo __('features'); ?></a></li>
                        <li><a href="#how-it-works"><?php echo __('how_it_works'); ?></a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6">
                    <h4><?php echo __('support'); ?></h4>
                    <ul>
                        <li><a href="contact.php"><?php echo __('contact'); ?></a></li>
                        <li><a href="faq.php">FAQ</a></li>
                        <li><a href="terms.php"><?php echo __('privacy'); ?></a></li>
                    </ul>
                </div>
                
                
                <div class="col-lg-2 col-md-6">
                    <h4><?php echo __('social_media'); ?></h4>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
            
            <hr class="footer-divider">
            
            <div class="row">
                <div class="col-md-6">
                    <p>&copy; 2024 <?php echo __('app_name'); ?>. <?php echo __('all_rights_reserved'); ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <p><?php echo __('made_with_love'); ?> <span class="pink">&hearts;</span> <?php echo __('in_turkey'); ?></p>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- Bottom Navigation for Mobile -->
    <nav class="bottom-nav d-lg-none">
        <a href="#home" class="nav-item active">
            <i class="fas fa-home"></i>
            <span><?php echo __('mobile_nav_home'); ?></span>
        </a>
        <a href="login.php" class="nav-item">
            <i class="fas fa-sign-in-alt"></i>
            <span><?php echo __('mobile_nav_login'); ?></span>
        </a>
        <a href="register.php" class="nav-item">
            <i class="fas fa-user-plus"></i>
            <span><?php echo __('mobile_nav_register'); ?></span>
        </a>
        <a href="#features" class="nav-item">
            <i class="fas fa-star"></i>
            <span><?php echo __('mobile_nav_features'); ?></span>
        </a>
    </nav>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Cookie Consent
        document.addEventListener('DOMContentLoaded', function() {
            const cookieConsent = document.getElementById('cookieConsent');
            const acceptBtn = document.getElementById('acceptCookies');
            const declineBtn = document.getElementById('declineCookies');
            
            if (!localStorage.getItem('cookieConsent')) {
                cookieConsent.style.display = 'block';
            }
            
            acceptBtn.addEventListener('click', function() {
                localStorage.setItem('cookieConsent', 'accepted');
                cookieConsent.style.display = 'none';
            });
            
            declineBtn.addEventListener('click', function() {
                localStorage.setItem('cookieConsent', 'declined');
                cookieConsent.style.display = 'none';
            });
        });
        
        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        // Konami Code Easter Egg
        let konamiCode = [];
        const konamiSequence = [38, 38, 40, 40, 37, 39, 37, 39, 66, 65]; // ↑↑↓↓←→←→BA
        
        document.addEventListener('keydown', function(e) {
            konamiCode.push(e.keyCode);
            if (konamiCode.length > konamiSequence.length) {
                konamiCode.shift();
            }
            
            if (konamiCode.length === konamiSequence.length && 
                konamiCode.every((code, index) => code === konamiSequence[index])) {
                // Konami code activated!
                document.body.style.animation = 'rainbow 2s linear infinite';
                setTimeout(() => {
                    document.body.style.animation = '';
                }, 5000);
                
                // Show secret message
                const secretDiv = document.createElement('div');
                secretDiv.innerHTML = '<div style="position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:#ff69b4;color:white;padding:20px;border-radius:10px;z-index:9999;font-size:18px;text-align:center;">🎉 Gizli özellik keşfedildi! Dayflux ailesine hoş geldin! 🎉</div>';
                document.body.appendChild(secretDiv);
                setTimeout(() => secretDiv.remove(), 3000);
            }
        });
        
        // Special names easter eggs
        const specialNames = ['nisa', 'hanna'];
        document.addEventListener('click', function(e) {
            if (e.target.tagName === 'INPUT' && e.target.type === 'text') {
                e.target.addEventListener('input', function() {
                    const value = this.value.toLowerCase();
                    if (specialNames.includes(value)) {
                        this.style.borderColor = '#ff69b4';
                        this.style.boxShadow = '0 0 10px #ff69b4';
                    } else {
                        this.style.borderColor = '';
                        this.style.boxShadow = '';
                    }
                });
            }
        });
        
        // Animated background
        function createFloatingShape() {
            const shapes = document.querySelector('.floating-shapes');
            const shape = document.createElement('div');
            shape.className = 'shape floating-shape';
            shape.style.left = Math.random() * 100 + '%';
            shape.style.animationDuration = (Math.random() * 3 + 2) + 's';
            shape.style.opacity = Math.random() * 0.5 + 0.1;
            shapes.appendChild(shape);
            
            setTimeout(() => {
                shape.remove();
            }, 5000);
        }
        
        setInterval(createFloatingShape, 2000);
        
        // Scroll-triggered animations
        function animateOnScroll() {
            const elements = document.querySelectorAll('.animate-on-scroll');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animated');
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });
            
            elements.forEach(el => observer.observe(el));
        }
        
        // Add animation classes to elements
        function addAnimationClasses() {
            const sections = document.querySelectorAll('.feature-card, .step-card, .hero-content, .hero-image, .section-title, .section-description, .cta-title, .cta-description');
            sections.forEach((el, index) => {
                el.classList.add('animate-on-scroll');
                el.style.animationDelay = (index * 0.1) + 's';
            });
        }
        
        // Form validation and submission
        function handleFormSubmission() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const submitBtn = form.querySelector('button[type="submit"]');
                    const originalText = submitBtn.innerHTML;
                    
                    // Show loading state
                    submitBtn.classList.add('loading');
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Gönderiliyor...';
                    
                    // Simulate form submission
                    setTimeout(() => {
                        submitBtn.classList.remove('loading');
                        submitBtn.innerHTML = '<i class="fas fa-check me-2"></i>Gönderildi!';
                        
                        // Reset form
                        setTimeout(() => {
                            form.reset();
                            submitBtn.innerHTML = originalText;
                        }, 2000);
                    }, 2000);
                });
            });
        }
        
        // Enhanced smooth scrolling with offset for fixed navbar
        function enhancedSmoothScrolling() {
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        const offsetTop = target.offsetTop - 80; // Account for fixed navbar
                        window.scrollTo({
                            top: offsetTop,
                            behavior: 'smooth'
                        });
                    }
                });
            });
        }
        
        // Initialize all enhancements
        document.addEventListener('DOMContentLoaded', function() {
            animateOnScroll();
            addAnimationClasses();
            handleFormSubmission();
            enhancedSmoothScrolling();
        });
    </script>
    
    <!-- CSS Animations -->
    <style>
        @keyframes rainbow {
            0% { filter: hue-rotate(0deg); }
            100% { filter: hue-rotate(360deg); }
        }
        
        .floating-shape {
            position: absolute;
            width: 20px;
            height: 20px;
            background: linear-gradient(45deg, #ff69b4, #ff1493);
            border-radius: 50%;
            animation: float 5s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
    </style>
</body>
</html>

