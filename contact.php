<?php
// Security initialization
define('SECURE_ACCESS', true);
require_once 'config.php';

// Start session before including security.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/ChronixySecurity.php';

// Language detection
$lang = isset($_GET['lang']) ? $_GET['lang'] : (isset($_SESSION['lang']) ? $_SESSION['lang'] : 'tr');
if (!in_array($lang, ['en', 'tr', 'es'])) {
    $lang = 'tr';
}
$_SESSION['lang'] = $lang;

// Load language file
require_once "lang/{$lang}.php";

// SEO Meta Tags
$page_title = __('contact') . ' - ' . __('site_name');
$page_description = __('seo_description');
$page_keywords = __('seo_keywords');

// Contact form processing
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Protection
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $message = 'Security error. Please try again.';
        $messageType = 'error';
    } else {
        // Sanitize inputs
        $name = sanitize_input($_POST['name'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $subject = sanitize_input($_POST['subject'] ?? '');
        $message_text = sanitize_input($_POST['message'] ?? '');
        
        // Validation
        $errors = [];
        
        if (empty($name) || strlen($name) < 2) {
            $errors[] = 'Name must be at least 2 characters.';
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if (empty($subject) || strlen($subject) < 5) {
            $errors[] = 'Subject must be at least 5 characters.';
        }
        
        if (empty($message_text) || strlen($message_text) < 10) {
            $errors[] = 'Message must be at least 10 characters.';
        }
            
            if (empty($errors)) {
                // Send email
                $to = 'dreamlock@dreamlockapp.com';
                $email_subject = 'Chronixy Contact Form: ' . $subject;
                $email_body = "
                    New contact form message:
                    
                    Name: {$name}
                    Email: {$email}
                    Subject: {$subject}
                    
                    Message:
                    {$message_text}
                    
                    IP Address: {$_SERVER['REMOTE_ADDR']}
                    Date: " . date('Y-m-d H:i:s') . "
                ";
                
                $headers = [
                    'From: noreply@chronixy.com',
                    'Reply-To: ' . $email,
                    'X-Mailer: PHP/' . phpversion(),
                    'Content-Type: text/plain; charset=UTF-8'
                ];
                
                if (mail($to, $email_subject, $email_body, implode("\r\n", $headers))) {
                    $message = 'Your message has been sent successfully! We will get back to you soon.';
                    $messageType = 'success';
                    
                    // Clear form data
                    $name = $email = $subject = $message_text = '';
                } else {
                    $message = 'An error occurred while sending the message. Please try again.';
                    $messageType = 'error';
                }
        } else {
            $message = implode('<br>', $errors);
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" itemscope itemtype="https://schema.org/WebPage">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  
  <!-- SEO Meta Tags -->
  <title><?php echo $page_title; ?></title>
  <meta name="title" content="<?php echo $page_title; ?>">
  <meta name="description" content="<?php echo $page_description; ?>">
  <meta name="keywords" content="<?php echo $page_keywords; ?>">
  <meta name="author" content="<?php echo __('site_name'); ?>">
  <meta name="copyright" content="<?php echo __('site_name'); ?>">
  <meta name="language" content="<?php echo $lang; ?>">
  <meta name="robots" content="index, follow">
  <meta name="revisit-after" content="7 days">
  
  <!-- Canonical URL -->
  <link rel="canonical" href="https://chronixy.com/contact.php" />
  
  <!-- Hreflang Tags -->
  <link rel="alternate" hreflang="en" href="https://chronixy.com/contact.php?lang=en">
  <link rel="alternate" hreflang="tr" href="https://chronixy.com/contact.php?lang=tr">
  <link rel="alternate" hreflang="es" href="https://chronixy.com/contact.php?lang=es">
  <link rel="alternate" hreflang="x-default" href="https://chronixy.com/contact.php?lang=tr">
  
  <!-- Open Graph / Facebook -->
  <meta property="og:type" content="website" />
  <meta property="og:url" content="https://chronixy.com/contact.php" />
  <meta property="og:title" content="<?php echo $page_title; ?>" />
  <meta property="og:description" content="<?php echo $page_description; ?>" />
  <meta property="og:image" content="https://chronixy.com/assets/images/og-image.jpg" />
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="<?php echo __('site_name'); ?>">
  <meta property="og:site_name" content="<?php echo __('site_name'); ?>">
  <meta property="og:locale" content="<?php echo $lang === 'tr' ? 'tr_TR' : ($lang === 'es' ? 'es_ES' : 'en_US'); ?>">
  <meta property="og:locale:alternate" content="tr_TR">
  <meta property="og:locale:alternate" content="en_US">
  <meta property="og:locale:alternate" content="es_ES">
  
  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:site" content="@chronixy">
  <meta name="twitter:creator" content="@chronixy">
  <meta name="twitter:url" content="https://chronixy.com/contact.php" />
  <meta name="twitter:title" content="<?php echo $page_title; ?>" />
  <meta name="twitter:description" content="<?php echo $page_description; ?>" />
  <meta name="twitter:image" content="https://chronixy.com/assets/images/og-image.jpg" />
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
    "@type": "ContactPage",
    "name": "<?php echo $page_title; ?>",
    "description": "<?php echo $page_description; ?>",
    "url": "https://chronixy.com/contact.php",
    "inLanguage": "<?php echo $lang; ?>",
    "isPartOf": {
      "@type": "WebSite",
      "name": "<?php echo __('site_name'); ?>",
      "url": "https://chronixy.com"
    },
    "mainEntity": {
      "@type": "ContactPage",
      "name": "Contact Page",
      "description": "Contact form for user inquiries"
    }
  }
  </script>

  <style>
    * {
      font-family: 'Poppins', sans-serif;
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      background: linear-gradient(135deg, #0a0a0a 0%, #1a1a2e 50%, #16213e 100%);
      color: #fff;
      overflow-x: hidden;
    }

    /* Animated Background Particles */
    .bg-animation {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
      z-index: 0;
    }

    .particle {
      position: absolute;
      background: radial-gradient(circle, #ff69b4 0%, transparent 70%);
      border-radius: 50%;
      animation: float 8s ease-in-out infinite;
    }

    .particle:nth-child(1) { width: 6px; height: 6px; top: 10%; left: 10%; animation-delay: 0s; }
    .particle:nth-child(2) { width: 4px; height: 4px; top: 20%; left: 80%; animation-delay: 1s; }
    .particle:nth-child(3) { width: 8px; height: 8px; top: 60%; left: 15%; animation-delay: 2s; }
    .particle:nth-child(4) { width: 5px; height: 5px; top: 80%; left: 70%; animation-delay: 3s; }
    .particle:nth-child(5) { width: 3px; height: 3px; top: 40%; left: 90%; animation-delay: 4s; }
    .particle:nth-child(6) { width: 7px; height: 7px; top: 70%; left: 30%; animation-delay: 5s; }

    @keyframes float {
      0%, 100% { transform: translateY(0px) scale(1); opacity: 0.7; }
      50% { transform: translateY(-30px) scale(1.2); opacity: 1; }
    }

    /* Navigation */
    .navbar {
      background: rgba(10, 10, 10, 0.95);
      backdrop-filter: blur(20px);
      padding: 20px 40px;
      position: fixed;
      top: 0;
      width: 100%;
      z-index: 1000;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid rgba(255, 105, 180, 0.1);
      transition: all 0.3s ease;
    }

    .navbar.scrolled {
      background: rgba(10, 10, 10, 0.98);
      padding: 15px 40px;
      box-shadow: 0 5px 30px rgba(255, 105, 180, 0.1);
    }

    .navbar-brand a {
      font-size: 32px;
      font-weight: 800;
      text-decoration: none;
      display: flex;
      align-items: center;
      transition: all 0.3s ease;
    }

    .navbar-brand a:hover {
      transform: scale(1.05);
      filter: drop-shadow(0 0 15px #ff69b4);
    }

    .navbar-brand .logo-icon {
      margin-right: 12px;
      font-size: 28px;
      color: #ff69b4;
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.1); }
      100% { transform: scale(1); }
    }

    .navbar-brand .white {
      color: #ffffff;
    }

    .navbar-brand .pink {
      color: #ff69b4;
      text-shadow: 0 0 20px #ff69b4;
    }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 30px;
    }

    .nav-link {
      color: #fff;
      text-decoration: none;
      font-weight: 600;
      font-size: 16px;
      padding: 12px 24px;
      border-radius: 8px;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .nav-link:hover {
      color: #ff69b4;
      background: rgba(255, 105, 180, 0.1);
      transform: translateY(-2px);
    }

    .nav-link.login-btn {
      background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
      color: #fff;
      font-weight: 700;
      box-shadow: 0 4px 15px rgba(255, 105, 180, 0.3);
    }

    .nav-link.login-btn:hover {
      color: #fff;
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(255, 105, 180, 0.4);
    }

    /* Mobile Menu */
    .mobile-menu-toggle {
      display: none;
      background: none;
      border: none;
      color: #fff;
      font-size: 24px;
      cursor: pointer;
    }

    /* Main Content */
    .main-content {
      min-height: 100vh;
      padding-top: 100px;
      position: relative;
      z-index: 1;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }

    /* Page Header */
    .page-header {
      text-align: center;
      padding: 80px 0 60px;
      background: linear-gradient(135deg, rgba(255, 105, 180, 0.1) 0%, rgba(255, 20, 147, 0.1) 100%);
    }

    .page-header h1 {
      font-size: 3.5rem;
      font-weight: 800;
      margin-bottom: 20px;
      background: linear-gradient(135deg, #ff69b4 0%, #ff1493 50%, #ff69b4 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      animation: textGlow 3s ease-in-out infinite alternate;
    }

    @keyframes textGlow {
      from { filter: drop-shadow(0 0 10px #ff69b4); }
      to { filter: drop-shadow(0 0 30px #ff69b4); }
    }

    .page-header p {
      font-size: 1.3rem;
      color: #ddd;
      max-width: 600px;
      margin: 0 auto;
      line-height: 1.6;
    }

    /* Contact Section */
    .contact-section {
      padding: 80px 0;
    }

    .contact-content {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 60px;
      align-items: start;
    }

    /* Contact Info */
    .contact-info {
      background: rgba(30, 30, 30, 0.9);
      backdrop-filter: blur(20px);
      border-radius: 20px;
      padding: 40px;
      border: 1px solid rgba(255, 105, 180, 0.2);
    }

    .contact-info h3 {
      font-size: 2rem;
      font-weight: 700;
      color: #ff69b4;
      margin-bottom: 30px;
      text-align: center;
    }

    .info-item {
      display: flex;
      align-items: center;
      margin-bottom: 30px;
      padding: 20px;
      background: rgba(255, 105, 180, 0.05);
      border-radius: 15px;
      border: 1px solid rgba(255, 105, 180, 0.1);
      transition: all 0.3s ease;
    }

    .info-item:hover {
      background: rgba(255, 105, 180, 0.1);
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(255, 105, 180, 0.1);
    }

    .info-item .icon {
      width: 60px;
      height: 60px;
      background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 20px;
      font-size: 24px;
      color: #fff;
    }

    .info-item .content h4 {
      font-size: 1.2rem;
      font-weight: 600;
      color: #fff;
      margin-bottom: 5px;
    }

    .info-item .content p {
      color: #ddd;
      font-size: 1rem;
    }

    .info-item .content a {
      color: #ff69b4;
      text-decoration: none;
      transition: all 0.3s ease;
    }

    .info-item .content a:hover {
      color: #ff1493;
      text-shadow: 0 0 8px #ff69b4;
    }

    /* Contact Form */
    .contact-form {
      background: rgba(30, 30, 30, 0.9);
      backdrop-filter: blur(20px);
      border-radius: 20px;
      padding: 40px;
      border: 1px solid rgba(255, 105, 180, 0.2);
    }

    .contact-form h3 {
      font-size: 2rem;
      font-weight: 700;
      color: #ff69b4;
      margin-bottom: 30px;
      text-align: center;
    }

    .form-group {
      margin-bottom: 25px;
    }

    .form-group label {
      display: block;
      margin-bottom: 8px;
      color: #fff;
      font-weight: 600;
      font-size: 1rem;
    }

    .form-group input,
    .form-group textarea {
      width: 100%;
      padding: 15px 20px;
      background: rgba(20, 20, 20, 0.8);
      border: 2px solid rgba(255, 105, 180, 0.2);
      border-radius: 12px;
      color: #fff;
      font-size: 1rem;
      transition: all 0.3s ease;
      font-family: 'Poppins', sans-serif;
    }

    .form-group input:focus,
    .form-group textarea:focus {
      outline: none;
      border-color: #ff69b4;
      box-shadow: 0 0 20px rgba(255, 105, 180, 0.2);
      background: rgba(20, 20, 20, 0.9);
    }

    .form-group input::placeholder,
    .form-group textarea::placeholder {
      color: #888;
    }

    .form-group textarea {
      min-height: 120px;
      resize: vertical;
    }

    .submit-btn {
      width: 100%;
      background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
      color: #fff;
      border: none;
      padding: 18px 30px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 1.1rem;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 8px 25px rgba(255, 105, 180, 0.3);
      position: relative;
      overflow: hidden;
    }

    .submit-btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 35px rgba(255, 105, 180, 0.4);
    }

    .submit-btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      transition: left 0.5s;
    }

    .submit-btn:hover::before {
      left: 100%;
    }

    /* Message Alerts */
    .alert {
      padding: 15px 20px;
      border-radius: 10px;
      margin-bottom: 25px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .alert.success {
      background: rgba(5, 150, 82, 0.2);
      border: 1px solid #059652;
      color: #059652;
    }

    .alert.error {
      background: rgba(220, 38, 38, 0.2);
      border: 1px solid #dc2626;
      color: #dc2626;
    }

    /* Footer */
    .footer {
      background: rgba(10, 10, 10, 0.95);
      padding: 60px 0 30px;
      border-top: 1px solid rgba(255, 105, 180, 0.2);
      margin-top: 80px;
    }

    .footer-content {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 40px;
      margin-bottom: 40px;
    }

    .footer-section h3 {
      color: #ff69b4;
      font-size: 1.3rem;
      font-weight: 700;
      margin-bottom: 20px;
    }

    .footer-section p, .footer-section a {
      color: #bbb;
      line-height: 1.6;
      text-decoration: none;
      transition: color 0.3s ease;
    }

    .footer-section a:hover {
      color: #ff69b4;
    }

    .footer-bottom {
      text-align: center;
      padding-top: 30px;
      border-top: 1px solid rgba(255, 105, 180, 0.1);
      color: #888;
    }

    .footer-bottom strong {
      color: #ff69b4;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .mobile-menu-toggle {
        display: block;
      }

      .nav-links {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        width: 100%;
        background: rgba(10, 10, 10, 0.98);
        backdrop-filter: blur(20px);
        flex-direction: column;
        padding: 20px;
        border-top: 1px solid rgba(255, 105, 180, 0.2);
        gap: 15px;
      }

      .nav-links.active {
        display: flex;
      }

      .navbar {
        padding: 15px 20px;
      }

      .navbar-brand a {
        font-size: 28px;
      }

      .page-header h1 {
        font-size: 2.5rem;
      }

      .page-header p {
        font-size: 1.1rem;
      }

      .contact-content {
        grid-template-columns: 1fr;
        gap: 40px;
      }

      .contact-info,
      .contact-form {
        padding: 30px 20px;
      }

      .info-item {
        flex-direction: column;
        text-align: center;
        padding: 20px 15px;
      }

      .info-item .icon {
        margin-right: 0;
        margin-bottom: 15px;
      }
    }

    @media (max-width: 480px) {
      .container {
        padding: 0 15px;
      }

      .navbar {
        padding: 12px 15px;
      }

      .navbar-brand a {
        font-size: 24px;
      }

      .page-header {
        padding: 60px 0 40px;
      }

      .page-header h1 {
        font-size: 2rem;
      }

      .contact-section {
        padding: 60px 0;
      }

      .contact-info,
      .contact-form {
        padding: 25px 15px;
      }

      .form-group input,
      .form-group textarea {
        padding: 12px 15px;
      }
    }
  </style>
</head>
<body>
  <!-- Animated Background -->
  <div class="bg-animation">
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
    <div class="particle"></div>
  </div>

  <!-- Navigation -->
  <nav class="navbar" id="navbar">
    <div class="navbar-brand">
      <a href="index.php">
        <img src="assets/logo.svg" alt="<?php echo __('app_name'); ?>" class="logo-icon" style="width: 28px; height: 28px;">
        <span class="white">DAY</span><span class="pink">FLUX</span>
      </a>
    </div>
    <div class="nav-links" id="navLinks">
      <a href="index.php" class="nav-link"><?php echo __('home'); ?></a>
      <a href="index.php#features" class="nav-link"><?php echo __('features'); ?></a>
      <a href="index.php#how-it-works" class="nav-link"><?php echo __('how_it_works'); ?></a>
      <a href="contact.php" class="nav-link" style="color: #ff69b4; background: rgba(255, 105, 180, 0.1);"><?php echo __('contact'); ?></a>
      <a href="login.php" class="nav-link login-btn">
        <i class="fas fa-sign-in-alt"></i>
        <?php echo __('sign_in'); ?>
      </a>
    </div>
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
      <i class="fas fa-bars"></i>
    </button>
  </nav>

  <!-- Main Content -->
  <main class="main-content">
    <!-- Page Header -->
    <section class="page-header">
      <div class="container">
        <h1><?php echo __('contact'); ?></h1>
        <p>Get in touch with <?php echo __('app_name'); ?>. Contact us for your questions, suggestions, and support requests.</p>
      </div>
    </section>

    <!-- Data Deletion Information Section -->
    <section class="data-deletion-section" style="padding: 60px 0; background: rgba(30, 30, 30, 0.3);">
      <div class="container">
        <div style="text-align: center; margin-bottom: 50px;">
          <h2 style="font-size: 2.5rem; font-weight: 700; color: #ff69b4; margin-bottom: 20px;">
            <i class="fas fa-shield-alt" style="margin-right: 15px;"></i>
            <?php echo __('data_deletion_requests'); ?>
          </h2>
          <p style="font-size: 1.2rem; color: #ddd; max-width: 800px; margin: 0 auto;">
            <?php echo __('data_deletion_description'); ?>
          </p>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 50px;">
          <!-- Steps to Request Data Deletion -->
          <div style="background: rgba(30, 30, 30, 0.9); backdrop-filter: blur(20px); border-radius: 20px; padding: 40px; border: 1px solid rgba(255, 105, 180, 0.2);">
            <h3 style="font-size: 1.8rem; font-weight: 700; color: #ff69b4; margin-bottom: 30px; text-align: center;">
              <i class="fas fa-list-ol" style="margin-right: 10px;"></i>
              <?php echo __('data_deletion_steps'); ?>
            </h3>
            
            <div style="margin-bottom: 25px; padding: 20px; background: rgba(255, 105, 180, 0.05); border-radius: 15px; border: 1px solid rgba(255, 105, 180, 0.1);">
              <h4 style="color: #ff69b4; font-size: 1.2rem; margin-bottom: 10px;">
                <span style="background: #ff69b4; color: #fff; padding: 5px 10px; border-radius: 50%; margin-right: 10px; font-weight: bold;">1</span>
                <?php echo __('identity_verification'); ?>
              </h4>
              <p style="color: #ddd; margin-left: 35px;"><?php echo __('identity_verification_desc'); ?></p>
            </div>

            <div style="margin-bottom: 25px; padding: 20px; background: rgba(255, 105, 180, 0.05); border-radius: 15px; border: 1px solid rgba(255, 105, 180, 0.1);">
              <h4 style="color: #ff69b4; font-size: 1.2rem; margin-bottom: 10px;">
                <span style="background: #ff69b4; color: #fff; padding: 5px 10px; border-radius: 50%; margin-right: 10px; font-weight: bold;">2</span>
                <?php echo __('submit_request'); ?>
              </h4>
              <p style="color: #ddd; margin-left: 35px;"><?php echo __('submit_request_desc'); ?></p>
            </div>

            <div style="margin-bottom: 25px; padding: 20px; background: rgba(255, 105, 180, 0.05); border-radius: 15px; border: 1px solid rgba(255, 105, 180, 0.1);">
              <h4 style="color: #ff69b4; font-size: 1.2rem; margin-bottom: 10px;">
                <span style="background: #ff69b4; color: #fff; padding: 5px 10px; border-radius: 50%; margin-right: 10px; font-weight: bold;">3</span>
                <?php echo __('wait_for_approval'); ?>
              </h4>
              <p style="color: #ddd; margin-left: 35px;"><?php echo __('wait_for_approval_desc'); ?></p>
            </div>

            <div style="padding: 20px; background: rgba(255, 105, 180, 0.05); border-radius: 15px; border: 1px solid rgba(255, 105, 180, 0.1);">
              <h4 style="color: #ff69b4; font-size: 1.2rem; margin-bottom: 10px;">
                <span style="background: #ff69b4; color: #fff; padding: 5px 10px; border-radius: 50%; margin-right: 10px; font-weight: bold;">4</span>
                <?php echo __('data_deletion'); ?>
              </h4>
              <p style="color: #ddd; margin-left: 35px;"><?php echo __('data_deletion_desc'); ?></p>
            </div>
          </div>

          <!-- Data Types and Retention -->
          <div style="background: rgba(30, 30, 30, 0.9); backdrop-filter: blur(20px); border-radius: 20px; padding: 40px; border: 1px solid rgba(255, 105, 180, 0.2);">
            <h3 style="font-size: 1.8rem; font-weight: 700; color: #ff69b4; margin-bottom: 30px; text-align: center;">
              <i class="fas fa-database" style="margin-right: 10px;"></i>
              <?php echo __('data_types_retention'); ?>
            </h3>
            
            <div style="margin-bottom: 20px; padding: 15px; background: rgba(220, 38, 38, 0.1); border-radius: 10px; border-left: 4px solid #dc2626;">
              <h4 style="color: #dc2626; font-size: 1.1rem; margin-bottom: 8px;">
                <i class="fas fa-trash-alt" style="margin-right: 8px;"></i>
                <?php echo __('data_to_be_deleted'); ?>
              </h4>
              <ul style="color: #ddd; margin-left: 20px; line-height: 1.6;">
                <li><?php echo __('personal_information'); ?></li>
                <li><?php echo __('journal_records_analyses'); ?></li>
                <li><?php echo __('user_preferences_settings'); ?></li>
                <li><?php echo __('account_history_activities'); ?></li>
              </ul>
            </div>

            <div style="margin-bottom: 20px; padding: 15px; background: rgba(255, 193, 7, 0.1); border-radius: 10px; border-left: 4px solid #ffc107;">
              <h4 style="color: #ffc107; font-size: 1.1rem; margin-bottom: 8px;">
                <i class="fas fa-clock" style="margin-right: 8px;"></i>
                <?php echo __('extended_retention_periods'); ?>
              </h4>
              <ul style="color: #ddd; margin-left: 20px; line-height: 1.6;">
                <li><strong><?php echo __('legal_obligations'); ?>:</strong> 5 <?php echo __('years'); ?></li>
                <li><strong><?php echo __('accounting_records'); ?>:</strong> 10 <?php echo __('years'); ?></li>
                <li><strong><?php echo __('security_logs'); ?>:</strong> 2 <?php echo __('years'); ?></li>
                <li><strong><?php echo __('backup_data'); ?>:</strong> 30 <?php echo __('days'); ?></li>
              </ul>
            </div>

            <div style="padding: 15px; background: rgba(255, 105, 180, 0.1); border-radius: 10px; border-left: 4px solid #ff69b4;">
              <h4 style="color: #ff69b4; font-size: 1.1rem; margin-bottom: 8px;">
                <i class="fas fa-info-circle" style="margin-right: 8px;"></i>
                <?php echo __('important_notes'); ?>
              </h4>
              <ul style="color: #ddd; margin-left: 20px; line-height: 1.6;">
                <li><?php echo __('anonymized_data_preserved'); ?></li>
                <li><?php echo __('legal_obligations_continue'); ?></li>
                <li><?php echo __('deletion_process_irreversible'); ?></li>
                <li><?php echo __('confirmation_emails_retained'); ?></li>
              </ul>
            </div>
          </div>
        </div>

        <!-- Contact Information for Data Deletion -->
        <div style="background: rgba(30, 30, 30, 0.9); backdrop-filter: blur(20px); border-radius: 20px; padding: 40px; border: 1px solid rgba(255, 105, 180, 0.2); text-align: center;">
          <h3 style="font-size: 1.8rem; font-weight: 700; color: #ff69b4; margin-bottom: 20px;">
            <i class="fas fa-envelope" style="margin-right: 10px;"></i>
            <?php echo __('data_deletion_request_contact'); ?>
          </h3>
          <p style="color: #ddd; font-size: 1.1rem; margin-bottom: 30px;">
            <?php echo __('data_deletion_request_description'); ?>
          </p>
          <div style="display: flex; justify-content: center; gap: 30px; flex-wrap: wrap;">
            <a href="mailto:dreamlock@dreamlockapp.com?subject=Data Deletion Request" 
               style="display: inline-flex; align-items: center; padding: 15px 30px; background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%); color: #fff; text-decoration: none; border-radius: 12px; font-weight: 700; transition: all 0.3s ease; box-shadow: 0 8px 25px rgba(255, 105, 180, 0.3);">
              <i class="fas fa-envelope" style="margin-right: 10px;"></i>
              dreamlock@dreamlockapp.com
            </a>
            <a href="#contact-form" 
               style="display: inline-flex; align-items: center; padding: 15px 30px; background: rgba(255, 105, 180, 0.1); color: #ff69b4; text-decoration: none; border: 2px solid #ff69b4; border-radius: 12px; font-weight: 700; transition: all 0.3s ease;">
              <i class="fas fa-comment" style="margin-right: 10px;"></i>
              <?php echo __('contact_form'); ?>
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section" id="contact-form">
      <div class="container">
        <div class="contact-content">
          <!-- Contact Info -->
          <div class="contact-info">
            <h3><?php echo __('contact'); ?> <?php echo __('information'); ?></h3>
            
            <div class="info-item">
              <div class="icon">
                <i class="fas fa-envelope"></i>
              </div>
              <div class="content">
                <h4><?php echo __('email'); ?></h4>
                <p><a href="mailto:dreamlock@dreamlockapp.com">dreamlock@dreamlockapp.com</a></p>
              </div>
            </div>
          </div>

          <!-- Contact Form -->
          <div class="contact-form">
            <h3><?php echo __('send_us_message'); ?></h3>
            
            <?php if ($message): ?>
              <div class="alert <?php echo $messageType; ?>">
                <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo $message; ?>
              </div>
            <?php endif; ?>

            <form method="POST" action="">
              <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
              
              <div class="form-group">
                <label for="name"><?php echo __('full_name'); ?> *</label>
                <input type="text" id="name" name="name" placeholder="<?php echo __('enter_full_name'); ?>" 
                       value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
              </div>

              <div class="form-group">
                <label for="email"><?php echo __('email_address'); ?> *</label>
                <input type="email" id="email" name="email" placeholder="example@email.com" 
                       value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
              </div>

              <div class="form-group">
                <label for="subject"><?php echo __('subject'); ?> *</label>
                <input type="text" id="subject" name="subject" placeholder="<?php echo __('enter_subject'); ?>" 
                       value="<?php echo htmlspecialchars($subject ?? ''); ?>" required>
              </div>

              <div class="form-group">
                <label for="message"><?php echo __('message'); ?> *</label>
                <textarea id="message" name="message" placeholder="<?php echo __('write_message'); ?>" required><?php echo htmlspecialchars($message_text ?? ''); ?></textarea>
              </div>

              <button type="submit" class="submit-btn">
                <i class="fas fa-paper-plane"></i>
                <?php echo __('send_message'); ?>
              </button>
            </form>
          </div>
        </div>
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer class="footer">
    <div class="container">
      <div class="footer-content">
        <div class="footer-section">
          <h3><?php echo __('app_name'); ?> - <?php echo __('app_tagline'); ?></h3>
          <p>Discover the power of AI-powered journal analysis and personal development. Transform your daily writing experience.</p>
        </div>
        <div class="footer-section">
          <h3><?php echo __('quick_links'); ?></h3>
          <p><a href="index.php"><?php echo __('home'); ?></a></p>
          <p><a href="index.php#features"><?php echo __('features'); ?></a></p>
          <p><a href="index.php#how-it-works"><?php echo __('how_it_works'); ?></a></p>
          <p><a href="contact.php"><?php echo __('contact'); ?></a></p>
        </div>
        <div class="footer-section">
          <h3><?php echo __('support'); ?></h3>
          <p><a href="contact.php"><?php echo __('contact'); ?></a></p>
          <p><a href="privacy.php"><?php echo __('privacy'); ?></a></p>
          <p><a href="help.php"><?php echo __('help'); ?></a></p>
        </div>
        <div class="footer-section">
          <h3><?php echo __('contact'); ?></h3>
          <p><i class="fas fa-envelope"></i> dreamlock@dreamlockapp.com</p>
        </div>
      </div>
      <div class="footer-bottom">
        <p>&copy; 2024 <strong><?php echo __('app_name'); ?></strong>. <?php echo __('all_rights_reserved'); ?> | <?php echo __('app_tagline'); ?></p>
        <p><?php echo __('made_with_love'); ?> <span class="pink">&hearts;</span> <?php echo __('in_turkey'); ?></p>
      </div>
    </div>
  </footer>

  <script>
    // Navbar Scroll Effect
    window.addEventListener('scroll', function() {
      const navbar = document.getElementById('navbar');
      
      if (window.scrollY > 100) {
        navbar.classList.add('scrolled');
      } else {
        navbar.classList.remove('scrolled');
      }
    });

    // Mobile Menu Toggle
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const navLinks = document.getElementById('navLinks');

    mobileMenuToggle.addEventListener('click', function() {
      navLinks.classList.toggle('active');
      const icon = this.querySelector('i');
      if (navLinks.classList.contains('active')) {
        icon.classList.remove('fa-bars');
        icon.classList.add('fa-times');
      } else {
        icon.classList.remove('fa-times');
        icon.classList.add('fa-bars');
      }
    });

    // Form validation
    const form = document.querySelector('form');
    const inputs = form.querySelectorAll('input[required], textarea[required]');

    form.addEventListener('submit', function(e) {
      let isValid = true;
      
      inputs.forEach(input => {
        if (!input.value.trim()) {
          isValid = false;
          input.style.borderColor = '#dc2626';
        } else {
          input.style.borderColor = 'rgba(255, 105, 180, 0.2)';
        }
      });

      if (!isValid) {
        e.preventDefault();
        alert('Please fill in all required fields.');
      }
    });

    // Input focus effects
    inputs.forEach(input => {
      input.addEventListener('focus', function() {
        this.style.borderColor = '#ff69b4';
        this.style.boxShadow = '0 0 20px rgba(255, 105, 180, 0.2)';
      });

      input.addEventListener('blur', function() {
        if (this.value.trim()) {
          this.style.borderColor = 'rgba(255, 105, 180, 0.5)';
        } else {
          this.style.borderColor = 'rgba(255, 105, 180, 0.2)';
        }
        this.style.boxShadow = 'none';
      });
    });

    // Auto-hide mobile menu on scroll
    let lastScrollTop = 0;
    window.addEventListener('scroll', function() {
      const currentScroll = window.pageYOffset || document.documentElement.scrollTop;
      
      if (currentScroll > lastScrollTop && currentScroll > 100) {
        if (navLinks.classList.contains('active')) {
          navLinks.classList.remove('active');
          const icon = mobileMenuToggle.querySelector('i');
          icon.classList.remove('fa-times');
          icon.classList.add('fa-bars');
        }
      }
      
      lastScrollTop = currentScroll <= 0 ? 0 : currentScroll;
    });
  </script>
</body>
</html>
