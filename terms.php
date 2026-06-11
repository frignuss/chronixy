<?php
// Security initialization
define('SECURE_ACCESS', true);
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="<?php echo $languageManager->getCurrentLanguage(); ?>" itemscope itemtype="https://schema.org/WebApplication">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  
  <!-- Primary Meta Tags -->
  <title><?php echo __('terms_of_service'); ?> | <?php echo __('app_name'); ?> - <?php echo __('app_tagline'); ?></title>
  <meta name="title" content="<?php echo __('terms_of_service'); ?> | <?php echo __('app_name'); ?> - <?php echo __('app_tagline'); ?>" />
  <meta name="description" content="<?php echo __('terms_description'); ?>" />
  <meta name="keywords" content="terms, service, agreement, privacy, Chronixy, user agreement, legal" />
  <meta name="author" content="<?php echo __('app_name'); ?> Team" />
  <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />
  
  <!-- Canonical URL -->
  <link rel="canonical" href="https://chronixy.com/terms.php" />
  
  <!-- Open Graph / Facebook -->
  <meta property="og:type" content="website" />
  <meta property="og:url" content="https://chronixy.com/terms.php" />
  <meta property="og:title" content="<?php echo __('terms_of_service'); ?> | <?php echo __('app_name'); ?>" />
  <meta property="og:description" content="<?php echo __('terms_description'); ?>" />
  <meta property="og:image" content="https://chronixy.com/assets/logo.svg" />
  
  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:url" content="https://chronixy.com/terms.php" />
  <meta name="twitter:title" content="<?php echo __('terms_of_service'); ?> | <?php echo __('app_name'); ?>" />
  <meta name="twitter:description" content="<?php echo __('terms_description'); ?>" />
  <meta name="twitter:image" content="https://chronixy.com/assets/logo.svg" />
  
  <!-- Favicon -->
  <link href="assets/logo.svg" rel="icon">
  
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  
  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- Custom CSS -->
  <link href="assets/css/main.css" rel="stylesheet">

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
    .particle:nth-child(7) { width: 4px; height: 4px; top: 30%; left: 60%; animation-delay: 6s; }
    .particle:nth-child(8) { width: 5px; height: 5px; top: 90%; left: 20%; animation-delay: 7s; }

    @keyframes float {
      0%, 100% { transform: translateY(0px) scale(1); opacity: 0.7; }
      50% { transform: translateY(-30px) scale(1.2); opacity: 1; }
    }

    /* Floating Elements */
    .floating-element {
      position: absolute;
      pointer-events: none;
      color: rgba(255, 105, 180, 0.1);
      font-size: 24px;
      animation: floatSlow 12s ease-in-out infinite;
    }

    .floating-element:nth-child(1) { top: 15%; left: 5%; animation-delay: 0s; }
    .floating-element:nth-child(2) { top: 25%; right: 10%; animation-delay: 3s; }
    .floating-element:nth-child(3) { bottom: 40%; left: 8%; animation-delay: 6s; }
    .floating-element:nth-child(4) { bottom: 20%; right: 15%; animation-delay: 9s; }
    .floating-element:nth-child(5) { top: 50%; left: 3%; animation-delay: 2s; }
    .floating-element:nth-child(6) { top: 70%; right: 5%; animation-delay: 8s; }

    @keyframes floatSlow {
      0%, 100% { transform: translateY(0px) rotate(0deg); opacity: 0.1; }
      50% { transform: translateY(-25px) rotate(10deg); opacity: 0.3; }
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

    .nav-link.active {
      color: #ff69b4;
      background: rgba(255, 105, 180, 0.15);
      box-shadow: 0 0 15px rgba(255, 105, 180, 0.3);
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
    .main-container {
      min-height: 100vh;
      padding: 120px 20px 40px;
      position: relative;
      z-index: 1;
    }

    .terms-container {
      max-width: 900px;
      margin: 0 auto;
      background: rgba(30, 30, 30, 0.95);
      backdrop-filter: blur(20px);
      border-radius: 24px;
      padding: 50px;
      box-shadow: 
        0 0 50px rgba(255, 105, 180, 0.1),
        inset 0 1px 0 rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 105, 180, 0.2);
      position: relative;
      animation: slideUp 0.6s ease-out;
    }

    @keyframes slideUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .terms-header {
      text-align: center;
      margin-bottom: 40px;
      padding-bottom: 30px;
      border-bottom: 2px solid rgba(255, 105, 180, 0.2);
    }

    .terms-header h1 {
      color: #ff69b4;
      font-size: 3rem;
      font-weight: 800;
      margin-bottom: 15px;
      text-shadow: 0 0 20px rgba(255, 105, 180, 0.5);
      background: linear-gradient(135deg, #ff69b4 0%, #ff1493 50%, #ff69b4 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .terms-header p {
      color: #aaa;
      font-size: 1.2rem;
      line-height: 1.6;
    }

    .terms-content {
      line-height: 1.8;
      font-size: 16px;
      color: #ddd;
    }

    .terms-content h2 {
      color: #ff69b4;
      font-size: 1.8rem;
      font-weight: 700;
      margin: 30px 0 15px 0;
      text-shadow: 0 0 10px rgba(255, 105, 180, 0.3);
    }

    .terms-content h3 {
      color: #ff69b4;
      font-size: 1.4rem;
      font-weight: 600;
      margin: 25px 0 12px 0;
    }

    .terms-content h4 {
      color: #ff69b4;
      font-size: 1.2rem;
      font-weight: 600;
      margin: 20px 0 10px 0;
    }

    .terms-content p {
      margin-bottom: 15px;
      text-align: justify;
    }

    .terms-content strong {
      color: #ff69b4;
      font-weight: 600;
    }

    .highlight-box {
      background: rgba(255, 105, 180, 0.1);
      border: 1px solid rgba(255, 105, 180, 0.3);
      border-radius: 12px;
      padding: 20px;
      margin: 25px 0;
      border-left: 4px solid #ff69b4;
    }

    .highlight-box p {
      margin: 0;
      color: #fff;
      font-weight: 500;
    }

    .contact-info {
      background: rgba(42, 42, 42, 0.8);
      border-radius: 12px;
      padding: 20px;
      margin: 25px 0;
      border: 1px solid rgba(255, 105, 180, 0.2);
    }

    .contact-info h4 {
      color: #ff69b4;
      margin-bottom: 10px;
    }

    .contact-info p {
      margin: 5px 0;
      color: #ddd;
    }

    .back-button {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
      color: #fff;
      padding: 15px 30px;
      border: none;
      border-radius: 12px;
      font-weight: 700;
      font-size: 16px;
      text-decoration: none;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 8px 25px rgba(255, 105, 180, 0.3);
      position: relative;
      overflow: hidden;
      margin-top: 30px;
    }

    .back-button:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 35px rgba(255, 105, 180, 0.4);
      color: #fff;
    }

    .back-button::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      transition: left 0.5s;
    }

    .back-button:hover::before {
      left: 100%;
    }

    /* Scroll to Top */
    .scroll-top {
      position: fixed;
      bottom: 30px;
      right: 30px;
      width: 50px;
      height: 50px;
      background: linear-gradient(135deg, #ff69b4 0%, #ff1493 100%);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-size: 20px;
      text-decoration: none;
      opacity: 0;
      visibility: hidden;
      transition: all 0.3s ease;
      z-index: 1000;
    }

    .scroll-top.visible {
      opacity: 1;
      visibility: visible;
    }

    .scroll-top:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(255, 105, 180, 0.4);
    }

    /* Responsive Design */
    @media (max-width: 1200px) {
      .terms-container {
        margin: 0 20px;
        padding: 40px;
      }
    }

    @media (max-width: 992px) {
      .navbar {
        padding: 15px 30px;
      }

      .terms-header h1 {
        font-size: 2.5rem;
      }

      .terms-container {
        padding: 30px;
      }
    }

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

      .main-container {
        padding: 100px 15px 30px;
      }

      .terms-container {
        padding: 25px;
        margin: 0 10px;
      }

      .terms-header h1 {
        font-size: 2rem;
      }

      .terms-header p {
        font-size: 1rem;
      }

      .terms-content {
        font-size: 14px;
      }

      .terms-content h2 {
        font-size: 1.5rem;
      }

      .terms-content h3 {
        font-size: 1.2rem;
      }

      .back-button {
        width: 100%;
        justify-content: center;
        padding: 18px;
      }
    }

    @media (max-width: 576px) {
      .terms-header h1 {
        font-size: 1.8rem;
      }

      .terms-content h2 {
        font-size: 1.3rem;
      }

      .terms-content h3 {
        font-size: 1.1rem;
      }

      .scroll-top {
        bottom: 20px;
        right: 20px;
        width: 45px;
        height: 45px;
        font-size: 18px;
      }
    }

    @media (max-width: 480px) {
      .navbar {
        padding: 12px 15px;
      }

      .navbar-brand a {
        font-size: 24px;
      }

      .logo-icon {
        font-size: 22px !important;
      }

      .main-container {
        padding: 80px 10px 20px;
      }

      .terms-container {
        padding: 20px;
        margin: 0 5px;
      }

      .terms-header {
        margin-bottom: 30px;
        padding-bottom: 20px;
      }

      .terms-content {
        font-size: 13px;
      }
    }

    /* Smooth Animations */
    .fade-in {
      opacity: 0;
      transform: translateY(30px);
      transition: all 0.6s ease;
    }

    .fade-in.visible {
      opacity: 1;
      transform: translateY(0);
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
    <div class="particle"></div>
    <div class="particle"></div>
  </div>

  <!-- Floating Elements -->
  <div class="floating-element"><i class="fas fa-book-open"></i></div>
  <div class="floating-element"><i class="fas fa-pen-fancy"></i></div>
  <div class="floating-element"><i class="fas fa-brain"></i></div>
  <div class="floating-element"><i class="fas fa-chart-line"></i></div>
  <div class="floating-element"><i class="fas fa-robot"></i></div>
  <div class="floating-element"><i class="fas fa-shield-alt"></i></div>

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
      <a href="contact.php" class="nav-link"><?php echo __('contact'); ?></a>
      <a href="terms.php" class="nav-link active"><?php echo __('terms_of_service'); ?></a>
      <a href="login.php" class="nav-link login-btn">
        <i class="fas fa-sign-in-alt"></i>
        <?php echo __('sign_in'); ?>
      </a>
    </div>
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
      <i class="fas fa-bars"></i>
    </button>
  </nav>

  <!-- Main Container -->
  <div class="main-container">
    <div class="terms-container fade-in">
      <div class="terms-header">
        <h1><?php echo __('terms_of_service'); ?></h1>
        <p><?php echo __('user_agreement_privacy_policy'); ?></p>
      </div>

      <div class="terms-content">
        <div class="highlight-box">
          <p><strong><?php echo __('effective_date'); ?>:</strong> <?php echo date('F d, Y'); ?><br>
          <strong><?php echo __('last_updated'); ?>:</strong> <?php echo date('F d, Y'); ?><br>
          <strong><?php echo __('application_name'); ?>:</strong> <?php echo __('app_name'); ?></p>
        </div>

        <h2>1. <?php echo __('user_agreement'); ?></h2>
        <p><?php echo __('user_agreement_desc'); ?></p>

        <h2>2. <?php echo __('privacy_data_use'); ?></h2>
        
        <h3>2.1 <?php echo __('data_collection'); ?></h3>
        <p><?php echo __('data_collection_desc'); ?></p>
        
        <h3>2.2 <?php echo __('data_sharing_commercial_use'); ?></h3>
        <p><?php echo __('data_sharing_desc'); ?></p>
        <p><?php echo __('data_storage_desc'); ?></p>
        
        <h3>2.3 <?php echo __('data_security'); ?></h3>
        <p><?php echo __('data_security_desc'); ?></p>
        
        <h3>2.4 <?php echo __('user_rights'); ?></h3>
        <p><?php echo __('user_rights_desc'); ?></p>

        <h2>3. <?php echo __('return_refund_policy'); ?></h2>
        
        <h3>3.1 <?php echo __('digital_services_subscriptions'); ?></h3>
        <p><?php echo __('digital_services_desc'); ?></p>
        
        <h3>3.2 <?php echo __('refund_eligibility'); ?></h3>
        <p><?php echo __('refund_eligibility_desc'); ?></p>
        <ul>
          <li><strong><?php echo __('technical_issues'); ?>:</strong> <?php echo __('technical_issues_desc'); ?></li>
          <li><strong><?php echo __('duplicate_charges'); ?>:</strong> <?php echo __('duplicate_charges_desc'); ?></li>
          <li><strong><?php echo __('unauthorized_transactions'); ?>:</strong> <?php echo __('unauthorized_transactions_desc'); ?></li>
          <li><strong><?php echo __('service_cancellation'); ?>:</strong> <?php echo __('service_cancellation_desc'); ?></li>
        </ul>
        
        <h3>3.3 <?php echo __('non_refundable_items'); ?></h3>
        <p><?php echo __('non_refundable_desc'); ?></p>
        <ul>
          <li><?php echo __('services_used_24h'); ?></li>
          <li><?php echo __('journal_analysis_reports'); ?></li>
          <li><?php echo __('premium_features_utilized'); ?></li>
          <li><?php echo __('subscription_renewals'); ?></li>
          <li><?php echo __('services_purchased_30d'); ?></li>
        </ul>
        
        <h3>3.4 <?php echo __('refund_process'); ?></h3>
        <p><?php echo __('refund_process_desc'); ?></p>
        <ul>
          <li><?php echo __('account_email_address'); ?></li>
          <li><?php echo __('transaction_id'); ?></li>
          <li><?php echo __('refund_reason'); ?></li>
          <li><?php echo __('purchase_date'); ?></li>
        </ul>
        <p><?php echo __('refund_timeline'); ?></p>
        
        <h3>3.5 <?php echo __('subscription_cancellation'); ?></h3>
        <p><?php echo __('subscription_cancellation_desc'); ?></p>
        
        <h3>3.6 <?php echo __('chargeback_policy'); ?></h3>
        <p><?php echo __('chargeback_policy_desc'); ?></p>
        
        <h3>3.7 <?php echo __('right_of_withdrawal'); ?></h3>
        <p><?php echo __('right_of_withdrawal_desc'); ?></p>
        
        <h3>3.8 <?php echo __('changes_to_refund_policy'); ?></h3>
        <p><?php echo __('changes_to_refund_policy_desc'); ?></p>

        <h2>4. <?php echo __('changes_to_agreement'); ?></h2>
        <p><?php echo __('changes_to_agreement_desc'); ?></p>

        <h2>5. <?php echo __('contact'); ?></h2>
        <div class="contact-info">
          <h4><?php echo __('contact_privacy_questions'); ?></h4>
          <p><i class="fas fa-envelope"></i> dreamlock@dreamlockapp.com </p>
        </div>

        <div class="highlight-box">
          <p><strong><?php echo __('agreement_consent'); ?></strong></p>
        </div>

        <a href="index.php" class="back-button">
          <i class="fas fa-arrow-left"></i>
          <?php echo __('back_to_home'); ?>
        </a>
      </div>
    </div>
  </div>

  <!-- Scroll to Top -->
  <a href="#" class="scroll-top" id="scrollTop">
    <i class="fas fa-arrow-up"></i>
  </a>

  <script>
    // Navbar Scroll Effect
    window.addEventListener('scroll', function() {
      const navbar = document.getElementById('navbar');
      const scrollTop = document.getElementById('scrollTop');
      
      if (window.scrollY > 100) {
        navbar.classList.add('scrolled');
        scrollTop.classList.add('visible');
      } else {
        navbar.classList.remove('scrolled');
        scrollTop.classList.remove('visible');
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

    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
      const navbar = document.getElementById('navbar');
      const navLinks = document.getElementById('navLinks');
      const mobileToggle = document.getElementById('mobileMenuToggle');
      
      if (!navbar.contains(event.target) && navLinks.classList.contains('active')) {
        navLinks.classList.remove('active');
        mobileToggle.querySelector('i').className = 'fas fa-bars';
      }
    });

    // Smooth Scrolling for Scroll to Top
    document.getElementById('scrollTop').addEventListener('click', function(e) {
      e.preventDefault();
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });

    // Intersection Observer for Fade-in Animations
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
        }
      });
    }, observerOptions);

    // Observe all fade-in elements
    document.querySelectorAll('.fade-in').forEach(el => {
      observer.observe(el);
    });

    // Auto-hide mobile menu on scroll
    let lastScrollTop = 0;
    window.addEventListener('scroll', function() {
      const currentScroll = window.pageYOffset || document.documentElement.scrollTop;
      
      if (currentScroll > lastScrollTop && currentScroll > 100) {
        // Scrolling down
        if (navLinks.classList.contains('active')) {
          navLinks.classList.remove('active');
          const icon = mobileMenuToggle.querySelector('i');
          icon.classList.remove('fa-times');
          icon.classList.add('fa-bars');
        }
      }
      
      lastScrollTop = currentScroll <= 0 ? 0 : currentScroll;
    });

    // Enhanced Button Hover Effects
    document.querySelectorAll('.back-button').forEach(button => {
      button.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-3px) scale(1.05)';
      });
      
      button.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0) scale(1)';
      });
    });

    // Performance Optimization - Debounce Scroll Events
    function debounce(func, wait) {
      let timeout;
      return function executedFunction(...args) {
        const later = () => {
          clearTimeout(timeout);
          func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
      };
    }

    // Optimized scroll handler
    const optimizedScroll = debounce(() => {
      // Scroll-based animations go here
    }, 10);

    window.addEventListener('scroll', optimizedScroll);

    // Accessibility Improvements
    document.addEventListener('DOMContentLoaded', function() {
      // Add ARIA labels
      document.querySelector('#mobileMenuToggle').setAttribute('aria-label', 'Toggle mobile menu');
      document.querySelector('#scrollTop').setAttribute('aria-label', 'Scroll to top');
      
      // Add role attributes
      document.querySelector('.terms-container').setAttribute('role', 'main');
      
      // Focus management
      document.addEventListener('keydown', function(e) {
        if (e.key === 'Tab') {
          document.body.classList.add('keyboard-navigation');
        }
      });
      
      document.addEventListener('mousedown', function() {
        document.body.classList.remove('keyboard-navigation');
      });
    });

    // Add keyboard navigation styles
    const keyboardStyles = document.createElement('style');
    keyboardStyles.textContent = `
      .keyboard-navigation *:focus {
        outline: 2px solid #ff69b4 !important;
        outline-offset: 2px !important;
      }
    `;
    document.head.appendChild(keyboardStyles);

    // Console log for debugging
    console.log('Chronixy Terms Page Loaded Successfully');
    console.log('Version: 1.0 - Terms of Service Page');
  </script>

</body>
</html>
