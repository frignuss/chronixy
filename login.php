<?php
require_once 'config.php';
require_once 'includes/ChronixySecurity.php';

$security = new ChronixySecurity($pdo);
$security->applySecurityHeaders();

// Language detection
$lang = isset($_GET['lang']) ? $_GET['lang'] : (isset($_SESSION['lang']) ? $_SESSION['lang'] : 'tr');
if (!in_array($lang, ['en', 'tr', 'es'])) {
    $lang = 'tr';
}
$_SESSION['lang'] = $lang;

// Load language file
require_once "lang/{$lang}.php";

// SEO Meta Tags
$page_title = __('login') . ' - ' . __('site_name');
$page_description = __('seo_description');
$page_keywords = __('seo_keywords');

$error = '';
$success = '';

// Remember me token kontrolü
if (!$security->isLoggedIn()) {
    $security->checkRememberToken();
}

// Zaten giriş yapmışsa dashboard'a yönlendir
if ($security->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Form gönderildi mi kontrol et
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    // CSRF token kontrolü
    if (!$security->verifyCSRFToken($csrf_token)) {
        $error = __('invalid_form');
    }
    // Rate limiting kontrolü
    else if (!$security->checkRateLimit('login_attempt', $_SERVER['REMOTE_ADDR'] ?? '', 5, 900)) {
        $error = __('too_many_login_attempts');
    }
    // Input validasyonu
    else if (empty($email) || empty($password)) {
        $error = __('email_password_required');
    }
    else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = __('invalid_email');
    }
    else {
        try {
            // Kullanıcıyı bul
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && $security->verifyPassword($password, $user['password'])) {
                // Hesap kilitli mi kontrol et
                if ($security->isAccountLocked($email)) {
                    $error = __('account_locked');
                    $security->recordLoginAttempt($email, false);
                } else {
                    // Başarılı giriş
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = $user['username'];
                    
                    // Remember me token oluştur
                    if ($remember_me) {
                        $token = bin2hex(random_bytes(32));
                        $expires_at = date('Y-m-d H:i:s', time() + REMEMBER_ME_EXPIRE);
                        
                        $stmt = $pdo->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
                        $stmt->execute([$user['id'], $token, $expires_at]);
                        
                        setcookie('remember_token', $token, time() + REMEMBER_ME_EXPIRE, '/', '', true, true);
                    }
                    
                    // Son giriş zamanını güncelle
                    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW(), failed_login_attempts = 0 WHERE id = ?");
                    $stmt->execute([$user['id']]);
                    
                    // Activity log
                    $security->logActivity($user['id'], 'login_success');
                    
                    // Dashboard'a yönlendir
                    header('Location: dashboard.php');
                    exit;
                }
            } else {
                // Başarısız giriş
                $error = __('invalid_email_password');
                $security->recordLoginAttempt($email, false);
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error = __('error_occurred');
        }
    }
}

// CSRF token oluştur
$csrf_token = $security->generateCSRFToken();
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
    <link rel="canonical" href="https://chronixy.com/login.php">
    
    <!-- Hreflang Tags -->
    <link rel="alternate" hreflang="en" href="https://chronixy.com/login.php?lang=en">
    <link rel="alternate" hreflang="tr" href="https://chronixy.com/login.php?lang=tr">
    <link rel="alternate" hreflang="es" href="https://chronixy.com/login.php?lang=es">
    <link rel="alternate" hreflang="x-default" href="https://chronixy.com/login.php?lang=tr">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://chronixy.com/login.php">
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
    <meta name="twitter:url" content="https://chronixy.com/login.php">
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
        "url": "https://chronixy.com/login.php",
        "inLanguage": "<?php echo $lang; ?>",
        "isPartOf": {
            "@type": "WebSite",
            "name": "<?php echo __('site_name'); ?>",
            "url": "https://chronixy.com"
        },
        "mainEntity": {
            "@type": "Thing",
            "name": "Login Page",
            "description": "User login page"
        }
    }
    </script>
    
    <!-- Custom Login CSS -->
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--background-color) 0%, var(--surface-color) 100%);
            position: relative;
            overflow: hidden;
        }
        
        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1" fill="%23ff69b4" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
            opacity: 0.3;
        }
        
        .login-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 20px 60px rgba(255, 105, 180, 0.1);
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 450px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-logo {
            width: 60px;
            height: 60px;
            margin: 0 auto 1rem;
            display: block;
        }
        
        .login-title {
            font-family: var(--font-secondary);
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        
        .login-subtitle {
            color: var(--default-color);
            opacity: 0.7;
            font-size: 1rem;
        }
        
        .form-floating {
            margin-bottom: 1.5rem;
        }
        
        .form-floating .form-control {
            height: 60px;
            border-radius: 15px;
            border: 2px solid var(--border-color);
            background: var(--surface-color);
            color: var(--heading-color);
            font-size: 1rem;
            transition: var(--transition-normal);
        }
        
        .form-floating .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 105, 180, 0.25);
            background: var(--card-color);
        }
        
        .form-floating label {
            color: var(--default-color);
            opacity: 0.7;
        }
        
        .form-check {
            margin-bottom: 1.5rem;
        }
        
        .form-check-input {
            background-color: var(--surface-color);
            border: 2px solid var(--border-color);
        }
        
        .form-check-input:checked {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .form-check-label {
            color: var(--default-color);
            font-size: 0.95rem;
        }
        
        .login-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-color);
        }
        
        .login-footer p {
            color: var(--default-color);
            opacity: 0.7;
            margin-bottom: 0.5rem;
        }
        
        .login-footer a {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition-fast);
        }
        
        .login-footer a:hover {
            color: var(--accent-hover);
        }
        
        .divider {
            position: relative;
            text-align: center;
            margin: 1.5rem 0;
        }
        
        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: var(--border-color);
        }
        
        .divider span {
            background: var(--card-color);
            padding: 0 1rem;
            color: var(--default-color);
            opacity: 0.7;
            font-size: 0.9rem;
        }
        
        .google-btn {
            width: 100%;
            height: 50px;
            background: white;
            border: 2px solid var(--border-color);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #333;
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition-normal);
            margin-bottom: 1rem;
        }
        
        .google-btn:hover {
            background: #f8f9fa;
            border-color: var(--accent-color);
            color: #333;
            transform: translateY(-2px);
        }
        
        .google-btn img {
            width: 20px;
            height: 20px;
        }
        
        .floating-shapes {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            z-index: 1;
        }
        
        .floating-shape {
            position: absolute;
            width: 20px;
            height: 20px;
            background: var(--gradient-accent);
            border-radius: 50%;
            opacity: 0.1;
            animation: float 15s infinite linear;
        }
        
        .floating-shape:nth-child(1) {
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }
        
        .floating-shape:nth-child(2) {
            top: 60%;
            right: 15%;
            animation-delay: -5s;
        }
        
        .floating-shape:nth-child(3) {
            top: 80%;
            left: 20%;
            animation-delay: -10s;
        }
        
        @media (max-width: 576px) {
            .login-card {
                padding: 2rem 1.5rem;
                margin: 1rem;
            }
            
            .login-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Floating Shapes -->
    <div class="floating-shapes">
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
        <div class="floating-shape"></div>
    </div>
    
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <img src="assets/logo.svg" alt="Dayflux" class="login-logo">
                <h1 class="login-title">
                    <span class="white">DAY</span><span class="pink">FLUX</span>
                </h1>
                <p class="login-subtitle"><?php echo __('login_subtitle'); ?></p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                
                <div class="form-floating">
                    <input type="email" class="form-control" id="email" name="email" placeholder="Email adresiniz" 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    <label for="email">
                        <i class="fas fa-envelope me-2"></i><?php echo __('email'); ?>
                    </label>
                </div>
                
                <div class="form-floating">
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Şifreniz" required>
                    <label for="password">
                        <i class="fas fa-lock me-2"></i><?php echo __('password'); ?>
                    </label>
                </div>
                
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember_me" name="remember_me" 
                           <?php echo isset($_POST['remember_me']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="remember_me">
                        <?php echo __('remember_me'); ?>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-pink btn-lg w-100 mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i>
                    <?php echo __('sign_in'); ?>
                </button>
                
                <div class="text-center">
                    <a href="forgot-password.php" class="text-decoration-none">
                        <i class="fas fa-key me-1"></i>
                        <?php echo __('forgot_password'); ?>
                    </a>
                </div>
            </form>
            
            <div class="divider">
                <span><?php echo __('or'); ?></span>
            </div>
            
            <a href="auth/google-login.php" class="google-btn">
                <img src="https://developers.google.com/identity/images/g-logo.png" alt="Google">
                <?php echo __('login_with_google'); ?>
            </a>
            
            <div class="login-footer">
                <p><?php echo __('no_account'); ?></p>
                <a href="register.php">
                    <i class="fas fa-user-plus me-1"></i>
                    <?php echo __('create_account'); ?>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Please fill in all fields.');
                return;
            }
            
            if (!email.includes('@')) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return;
            }
            
            // Loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Signing in...';
            submitBtn.disabled = true;
        });
        
        // Special names easter egg
        document.getElementById('email').addEventListener('input', function() {
            const value = this.value.toLowerCase();
            const specialNames = ['nisa', 'hanna'];
            
            if (specialNames.some(name => value.includes(name))) {
                this.style.borderColor = '#ff69b4';
                this.style.boxShadow = '0 0 10px #ff69b4';
            } else {
                this.style.borderColor = '';
                this.style.boxShadow = '';
            }
        });
        
        // Konami Code Easter Egg
        let konamiCode = [];
        const konamiSequence = [38, 38, 40, 40, 37, 39, 37, 39, 66, 65];
        
        document.addEventListener('keydown', function(e) {
            konamiCode.push(e.keyCode);
            if (konamiCode.length > konamiSequence.length) {
                konamiCode.shift();
            }
            
            if (konamiCode.length === konamiSequence.length && 
                konamiCode.every((code, index) => code === konamiSequence[index])) {
                
                document.body.style.animation = 'rainbow 2s linear infinite';
                setTimeout(() => {
                    document.body.style.animation = '';
                }, 5000);
                
                const secretDiv = document.createElement('div');
                secretDiv.innerHTML = '<div style="position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);background:#ff69b4;color:white;padding:20px;border-radius:10px;z-index:9999;font-size:18px;text-align:center;">Secret feature discovered!</div>';
                document.body.appendChild(secretDiv);
                setTimeout(() => secretDiv.remove(), 3000);
            }
        });
    </script>
    
    <style>
        @keyframes rainbow {
            0% { filter: hue-rotate(0deg); }
            100% { filter: hue-rotate(360deg); }
        }
        
        /* Bottom Navigation */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: var(--surface-color);
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-around;
            padding: 0.5rem 0;
            z-index: 1000;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }
        
        .bottom-nav .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0.5rem;
            text-decoration: none;
            color: var(--default-color);
            transition: var(--transition-fast);
            border-radius: 12px;
            min-width: 60px;
        }
        
        .bottom-nav .nav-item:hover,
        .bottom-nav .nav-item.active {
            color: var(--accent-color);
            background: rgba(255, 105, 180, 0.1);
            transform: translateY(-2px);
        }
        
        .bottom-nav .nav-item i {
            font-size: 1.2rem;
            margin-bottom: 0.25rem;
        }
        
        .bottom-nav .nav-item span {
            font-size: 0.7rem;
            font-weight: 500;
            text-align: center;
            line-height: 1.2;
        }
        
        /* Hide bottom nav on desktop */
        @media (min-width: 992px) {
            .bottom-nav {
                display: none;
            }
        }
    </style>
    
    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span><?php echo __('home'); ?></span>
        </a>
        <a href="login.php" class="nav-item active">
            <i class="fas fa-sign-in-alt"></i>
            <span><?php echo __('sign_in'); ?></span>
        </a>
        <a href="register.php" class="nav-item">
            <i class="fas fa-user-plus"></i>
            <span><?php echo __('sign_up'); ?></span>
        </a>
        <a href="index.php#features" class="nav-item">
            <i class="fas fa-star"></i>
            <span><?php echo __('features'); ?></span>
        </a>
        <a href="index.php#contact" class="nav-item">
            <i class="fas fa-envelope"></i>
            <span><?php echo __('contact'); ?></span>
        </a>
    </nav>
</body>
</html>

