<?php
// 500.php - SEO Optimized Server Error Page
session_start();

// Language detection
$lang = isset($_GET['lang']) ? $_GET['lang'] : (isset($_SESSION['lang']) ? $_SESSION['lang'] : 'tr');
if (!in_array($lang, ['en', 'tr', 'es'])) {
    $lang = 'tr';
}
$_SESSION['lang'] = $lang;

// Load language file
require_once "lang/{$lang}.php";

// SEO Meta Tags
$page_title = __('server_error') . ' - ' . __('site_name');
$page_description = __('seo_description');
$page_keywords = __('seo_keywords');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO Meta Tags -->
    <title><?php echo $page_title; ?></title>
    <meta name="title" content="<?php echo $page_title; ?>">
    <meta name="description" content="<?php echo $page_description; ?>">
    <meta name="keywords" content="<?php echo $page_keywords; ?>">
    <meta name="robots" content="noindex, nofollow">
    <meta name="author" content="<?php echo __('site_name'); ?>">
    <meta name="copyright" content="<?php echo __('site_name'); ?>">
    <meta name="language" content="<?php echo $lang; ?>">
    <meta name="revisit-after" content="7 days">
    
    <!-- Canonical URL -->
    <link rel="canonical" href="https://chronixy.com/500.php">
    
    <!-- Hreflang Tags -->
    <link rel="alternate" hreflang="en" href="https://chronixy.com/500.php?lang=en">
    <link rel="alternate" hreflang="tr" href="https://chronixy.com/500.php?lang=tr">
    <link rel="alternate" hreflang="es" href="https://chronixy.com/500.php?lang=es">
    <link rel="alternate" hreflang="x-default" href="https://chronixy.com/500.php?lang=tr">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://chronixy.com/500.php">
    <meta property="og:title" content="<?php echo $page_title; ?>">
    <meta property="og:description" content="<?php echo $page_description; ?>">
    <meta property="og:image" content="https://chronixy.com/assets/images/og-image.jpg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?php echo __('site_name'); ?>">
    <meta property="og:site_name" content="<?php echo __('site_name'); ?>">
    <meta property="og:locale" content="<?php echo $lang === 'tr' ? 'tr_TR' : ($lang === 'es' ? 'es_ES' : 'en_US'); ?>">
    <meta property="og:locale:alternate" content="tr_TR">
    <meta property="og:locale:alternate" content="en_US">
    <meta property="og:locale:alternate" content="es_ES">
    
    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@chronixy">
    <meta name="twitter:creator" content="@chronixy">
    <meta name="twitter:url" content="https://chronixy.com/500.php">
    <meta name="twitter:title" content="<?php echo $page_title; ?>">
    <meta name="twitter:description" content="<?php echo $page_description; ?>">
    <meta name="twitter:image" content="https://chronixy.com/assets/images/og-image.jpg">
    <meta name="twitter:image:alt" content="<?php echo __('site_name'); ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/images/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/images/favicon-16x16.png">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/main.css" rel="stylesheet">
    
    <!-- JSON-LD Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebPage",
        "name": "<?php echo $page_title; ?>",
        "description": "<?php echo $page_description; ?>",
        "url": "https://chronixy.com/500.php",
        "inLanguage": "<?php echo $lang; ?>",
        "isPartOf": {
            "@type": "WebSite",
            "name": "<?php echo __('site_name'); ?>",
            "url": "https://chronixy.com"
        },
        "mainEntity": {
            "@type": "Thing",
            "name": "500 Error",
            "description": "Internal server error"
        }
    }
    </script>
</head>
<body class="error-page">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-clock me-2"></i>
                <?php echo __('site_name'); ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><?php echo __('home'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php"><?php echo __('login'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php"><?php echo __('register'); ?></a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Error Content -->
    <div class="container-fluid min-vh-100 d-flex align-items-center justify-content-center">
        <div class="row w-100">
            <div class="col-lg-8 mx-auto text-center">
                <div class="error-content">
                    <div class="error-icon mb-4">
                        <i class="fas fa-server text-danger" style="font-size: 5rem;"></i>
                    </div>
                    
                    <h1 class="error-title mb-4">
                        <?php echo __('server_error'); ?>
                    </h1>
                    
                    <p class="error-description mb-5">
                        <?php echo __('server_error_description'); ?>
                    </p>
                    
                    <div class="error-actions">
                        <a href="index.php" class="btn btn-pink btn-lg me-3">
                            <i class="fas fa-home me-2"></i>
                            <?php echo __('go_home'); ?>
                        </a>
                        <button onclick="location.reload()" class="btn btn-outline-pink btn-lg">
                            <i class="fas fa-redo me-2"></i>
                            <?php echo __('try_again'); ?>
                        </button>
                    </div>
                    
                    <div class="error-suggestions mt-5">
                        <h3 class="mb-3"><?php echo __('what_you_can_do'); ?></h3>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-clock text-primary mb-3" style="font-size: 2rem;"></i>
                                        <h5><?php echo __('wait_moment'); ?></h5>
                                        <p class="text-muted"><?php echo __('wait_moment_desc'); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-home text-primary mb-3" style="font-size: 2rem;"></i>
                                        <h5><?php echo __('go_home'); ?></h5>
                                        <p class="text-muted"><?php echo __('go_home_desc'); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body text-center">
                                        <i class="fas fa-envelope text-primary mb-3" style="font-size: 2rem;"></i>
                                        <h5><?php echo __('contact_support'); ?></h5>
                                        <p class="text-muted"><?php echo __('contact_support_desc'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo __('site_name'); ?>. <?php echo __('all_rights_reserved'); ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="privacy.php" class="text-light me-3"><?php echo __('privacy_policy'); ?></a>
                    <a href="terms.php" class="text-light"><?php echo __('terms_of_service'); ?></a>
                </div>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
