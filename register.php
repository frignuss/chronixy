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
$page_title = __('register') . ' - ' . __('site_name');
$page_description = __('seo_description');
$page_keywords = __('seo_keywords');

$error = '';
$success = '';

// Zaten giriş yapmışsa dashboard'a yönlendir
if ($security->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

// Form gönderildi mi kontrol et
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $terms_accepted = isset($_POST['terms_accepted']);
    $privacy_accepted = isset($_POST['privacy_accepted']);
    
    // CSRF token kontrolü
    if (!$security->verifyCSRFToken($csrf_token)) {
        $error = __('invalid_form');
    }
    // Rate limiting kontrolü
    else if (!$security->checkRateLimit('register_attempt', $_SERVER['REMOTE_ADDR'] ?? '', 3, 3600)) {
        $error = __('too_many_register_attempts');
    }
    // Input validasyonu
    else if (empty($username) || empty($email) || empty($password)) {
        $error = __('username_email_password_required');
    }
    else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = __('invalid_email');
    }
    else if (strlen($username) < 3 || strlen($username) > 50) {
        $error = __('username_length_error');
    }
    else if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = __('username_format_error');
    }
    else if (strlen($password) < 8) {
        $error = __('password_length_error');
    }
    else if ($password !== $confirm_password) {
        $error = __('passwords_dont_match');
    }
    else if (!$terms_accepted || !$privacy_accepted) {
        $error = __('terms_privacy_required');
    }
    else {
        try {
            // Email ve kullanıcı adı kontrolü
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            $existing_user = $stmt->fetch();
            
            if ($existing_user) {
                $error = __('email_taken');
            } else {
                // Kullanıcıyı oluştur
                $hashed_password = $security->hashPassword($password);
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, phone, password, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, NOW(), NOW())
                ");
                $stmt->execute([$username, $email, $phone ?: null, $hashed_password]);
                
                $user_id = $pdo->lastInsertId();
                
                // Varsayılan kullanıcı ayarları
                $default_settings = [
                    'theme' => 'dark',
                    'language' => 'en',
                    'email_notifications' => '1',
                    'daily_reminder' => '0',
                    'weekly_summary' => '0',
                    'ai_insights' => '1'
                ];
                
                foreach ($default_settings as $key => $value) {
                    $stmt = $pdo->prepare("INSERT INTO user_settings (user_id, setting_key, setting_value) VALUES (?, ?, ?)");
                    $stmt->execute([$user_id, $key, $value]);
                }
                
                // Bildirim ayarları
                $stmt = $pdo->prepare("
                    INSERT INTO notification_settings (user_id, email_notifications, daily_reminder, weekly_summary, ai_insights) 
                    VALUES (?, 1, 0, 0, 1)
                ");
                $stmt->execute([$user_id]);
                
                // Activity log
                $security->logActivity($user_id, 'user_registered', [
                    'username' => $username,
                    'email' => $email
                ]);
                
                $success = __('account_created_success');
                
                // Form verilerini temizle
                $_POST = [];
            }
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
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
    <link rel="canonical" href="https://chronixy.com/register.php">
    
    <!-- Hreflang Tags -->
    <link rel="alternate" hreflang="en" href="https://chronixy.com/register.php?lang=en">
    <link rel="alternate" hreflang="tr" href="https://chronixy.com/register.php?lang=tr">
    <link rel="alternate" hreflang="es" href="https://chronixy.com/register.php?lang=es">
    <link rel="alternate" hreflang="x-default" href="https://chronixy.com/register.php?lang=tr">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://chronixy.com/register.php">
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
    <meta name="twitter:url" content="https://chronixy.com/register.php">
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
        "url": "https://chronixy.com/register.php",
        "inLanguage": "<?php echo $lang; ?>",
        "isPartOf": {
            "@type": "WebSite",
            "name": "<?php echo __('site_name'); ?>",
            "url": "https://chronixy.com"
        },
        "mainEntity": {
            "@type": "Thing",
            "name": "Registration Page",
            "description": "User registration page"
        }
    }
    </script>
    
    <!-- Custom Register CSS -->
    <style>
        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--background-color) 0%, var(--surface-color) 100%);
            position: relative;
            overflow: hidden;
            padding: 2rem 0;
        }
        
        .register-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1" fill="%23ff69b4" opacity="0.1"/></pattern></defs><rect width="100" height="100" fill="url(%23dots)"/></svg>');
            opacity: 0.3;
        }
        
        .register-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 20px 60px rgba(255, 105, 180, 0.1);
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 500px;
        }
        
        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .register-logo {
            width: 60px;
            height: 60px;
            margin: 0 auto 1rem;
            display: block;
        }
        
        .register-title {
            font-family: var(--font-secondary);
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }
        
        .register-subtitle {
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
            margin-bottom: 1rem;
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
            font-size: 0.9rem;
        }
        
        .form-check-label a {
            color: var(--accent-color);
            text-decoration: none;
        }
        
        .form-check-label a:hover {
            color: var(--accent-hover);
        }
        
        .register-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border-color);
        }
        
        .register-footer p {
            color: var(--default-color);
            opacity: 0.7;
            margin-bottom: 0.5rem;
        }
        
        .register-footer a {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition-fast);
        }
        
        .register-footer a:hover {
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
        
        .password-strength {
            margin-top: 0.5rem;
            font-size: 0.8rem;
        }
        
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
        
        @media (max-width: 576px) {
            .register-card {
                padding: 2rem 1.5rem;
                margin: 1rem;
            }
            
            .register-title {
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
    
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <img src="assets/logo.svg" alt="Dayflux" class="register-logo">
                <h1 class="register-title">
                    <span class="white">DAY</span><span class="pink">FLUX</span>
                </h1>
                <p class="register-subtitle"><?php echo __('register_subtitle'); ?></p>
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
                    <br><br>
                    <a href="login.php" class="btn btn-pink btn-sm">
                        <i class="fas fa-sign-in-alt me-1"></i>
                        <?php echo __('sign_in'); ?>
                    </a>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="username" name="username" 
                                   placeholder="Kullanıcı adınız" 
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                                   required pattern="[a-zA-Z0-9_]{3,50}" title="3-50 karakter, sadece harf, rakam ve alt çizgi">
                            <label for="username">
                                <i class="fas fa-user me-2"></i><?php echo __('username'); ?>
                            </label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="Email adresiniz" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            <label for="email">
                                <i class="fas fa-envelope me-2"></i><?php echo __('email'); ?>
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="form-floating">
                    <input type="tel" class="form-control" id="phone" name="phone" 
                           placeholder="Telefon numaranız (opsiyonel)" 
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    <label for="phone">
                        <i class="fas fa-phone me-2"></i><?php echo __('phone_optional'); ?>
                    </label>
                </div>
                
                <div class="form-floating">
                    <input type="password" class="form-control" id="password" name="password" 
                           placeholder="Şifreniz" required minlength="8">
                    <label for="password">
                        <i class="fas fa-lock me-2"></i><?php echo __('password'); ?>
                    </label>
                    <div class="password-strength" id="passwordStrength"></div>
                </div>
                
                <div class="form-floating">
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                           placeholder="Şifrenizi tekrar girin" required>
                    <label for="confirm_password">
                        <i class="fas fa-lock me-2"></i><?php echo __('confirm_password_label'); ?>
                    </label>
                </div>
                
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="terms_accepted" name="terms_accepted" required>
                    <label class="form-check-label" for="terms_accepted">
                        <?php echo __('accept_terms'); ?> <a href="terms.php" target="_blank"><?php echo __('terms_of_service'); ?></a>
                    </label>
                </div>
                
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="privacy_accepted" name="privacy_accepted" required>
                    <label class="form-check-label" for="privacy_accepted">
                        <?php echo __('accept_terms'); ?> <a href="privacy.php" target="_blank"><?php echo __('privacy_policy'); ?></a>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-pink btn-lg w-100 mb-3">
                    <i class="fas fa-user-plus me-2"></i>
                    <?php echo __('create_account_button'); ?>
                </button>
            </form>
            
            <div class="divider">
                <span><?php echo __('or'); ?></span>
            </div>
            
            <a href="auth/google-login.php" class="google-btn">
                <img src="https://developers.google.com/identity/images/g-logo.png" alt="Google">
                <?php echo __('register_with_google'); ?>
            </a>
            
            <div class="register-footer">
                <p><?php echo __('already_have_account'); ?></p>
                <a href="login.php">
                    <i class="fas fa-sign-in-alt me-1"></i>
                    <?php echo __('sign_in'); ?>
                </a>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            let strength = 0;
            let strengthText = '';
            
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            if (password.length === 0) {
                strengthDiv.innerHTML = '';
            } else if (strength < 3) {
                strengthDiv.innerHTML = '<i class="fas fa-times-circle"></i> Weak password';
                strengthDiv.className = 'password-strength strength-weak';
            } else if (strength < 5) {
                strengthDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Medium password';
                strengthDiv.className = 'password-strength strength-medium';
            } else {
                strengthDiv.innerHTML = '<i class="fas fa-check-circle"></i> Strong password';
                strengthDiv.className = 'password-strength strength-strong';
            }
        });
        
        // Password confirmation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
                this.style.borderColor = '#dc3545';
            } else {
                this.setCustomValidity('');
                this.style.borderColor = '';
            }
        });
        
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const termsAccepted = document.getElementById('terms_accepted').checked;
            const privacyAccepted = document.getElementById('privacy_accepted').checked;
            
            if (!username || !email || !password || !confirmPassword) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return;
            }
            
            if (!/^[a-zA-Z0-9_]{3,50}$/.test(username)) {
                e.preventDefault();
                alert('Username must be between 3-50 characters and contain only letters, numbers, and underscores.');
                return;
            }
            
            if (!email.includes('@')) {
                e.preventDefault();
                alert('Please enter a valid email address.');
                return;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters.');
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match.');
                return;
            }
            
            if (!termsAccepted || !privacyAccepted) {
                e.preventDefault();
                alert('You must accept the terms of service and privacy policy.');
                return;
            }
            
            // Loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating account...';
            submitBtn.disabled = true;
        });
        
        // Special names easter egg
        document.getElementById('username').addEventListener('input', function() {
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
        <a href="login.php" class="nav-item">
            <i class="fas fa-sign-in-alt"></i>
            <span><?php echo __('sign_in'); ?></span>
        </a>
        <a href="register.php" class="nav-item active">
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

