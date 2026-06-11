<?php
/**
 * Chronixy Security Class
 * Dreamlock'dan dönüştürülmüştür
 */

class ChronixySecurity {
    private $pdo;
    private $maxAttempts;
    private $lockoutTime;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->maxAttempts = MAX_LOGIN_ATTEMPTS;
        $this->lockoutTime = LOGIN_LOCKOUT_TIME;
    }
    
    /**
     * Güvenlik başlıklarını uygula
     */
    public function applySecurityHeaders() {
        if (ENVIRONMENT === 'production') {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: DENY');
            header('X-XSS-Protection: 1; mode=block');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' https://www.google-analytics.com https://www.googletagmanager.com; style-src \'self\' \'unsafe-inline\' https://fonts.googleapis.com; font-src \'self\' https://fonts.gstatic.com; img-src \'self\' data: https:; connect-src \'self\' https://openrouter.ai;');
        }
    }
    
    /**
     * CSRF token oluştur
     */
    public function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * CSRF token doğrula
     */
    public function verifyCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }
        
        // Token süresi kontrolü
        if (time() - $_SESSION['csrf_token_time'] > CSRF_TOKEN_EXPIRE) {
            unset($_SESSION['csrf_token']);
            unset($_SESSION['csrf_token_time']);
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Giriş yapılmış mı kontrol et
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Kullanıcı ID'sini al
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Kullanıcı bilgilerini al
     */
    public function getUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
            $stmt->execute([$this->getUserId()]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get user error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Remember me token kontrolü
     */
    public function checkRememberToken() {
        if (isset($_COOKIE['remember_token'])) {
            try {
                $stmt = $this->pdo->prepare("
                    SELECT u.* FROM users u 
                    JOIN remember_tokens rt ON u.id = rt.user_id 
                    WHERE rt.token = ? AND rt.expires_at > NOW() AND u.is_active = 1
                ");
                $stmt->execute([$_COOKIE['remember_token']]);
                $user = $stmt->fetch();
                
                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $this->updateLastLogin($user['id']);
                    return true;
                }
            } catch (PDOException $e) {
                error_log("Remember token check error: " . $e->getMessage());
            }
        }
        return false;
    }
    
    /**
     * Şifre hash'le
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    /**
     * Şifre doğrula
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Rate limiting kontrolü
     */
    public function checkRateLimit($action, $identifier, $maxAttempts = 10, $timeWindow = 3600) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*) as attempts 
                FROM activity_log 
                WHERE action = ? AND ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
            ");
            $stmt->execute([$action, $identifier, $timeWindow]);
            $result = $stmt->fetch();
            
            return $result['attempts'] < $maxAttempts;
        } catch (PDOException $e) {
            error_log("Rate limit check error: " . $e->getMessage());
            return true; // Hata durumunda izin ver
        }
    }
    
    /**
     * Giriş denemesi kaydet
     */
    public function recordLoginAttempt($email, $success = false) {
        try {
            $user = $this->getUserByEmail($email);
            $userId = $user ? $user['id'] : null;
            
            if (!$success && $userId) {
                // Başarısız giriş denemesi sayısını artır
                $stmt = $this->pdo->prepare("
                    UPDATE users 
                    SET failed_login_attempts = failed_login_attempts + 1 
                    WHERE id = ?
                ");
                $stmt->execute([$userId]);
                
                // Kilitli mi kontrol et
                $user = $this->getUserById($userId);
                if ($user['failed_login_attempts'] >= $this->maxAttempts) {
                    $this->lockAccount($userId);
                }
            } else if ($success && $userId) {
                // Başarılı giriş - deneme sayısını sıfırla
                $stmt = $this->pdo->prepare("
                    UPDATE users 
                    SET failed_login_attempts = 0, last_login = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$userId]);
            }
            
            // Activity log'a kaydet
            $this->logActivity($userId, $success ? 'login_success' : 'login_failed', [
                'email' => $email,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
        } catch (PDOException $e) {
            error_log("Login attempt record error: " . $e->getMessage());
        }
    }
    
    /**
     * Hesap kilitle
     */
    private function lockAccount($userId) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET failed_login_attempts = ?, last_login = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$this->maxAttempts, $userId]);
            
            $this->logActivity($userId, 'account_locked', [
                'reason' => 'too_many_failed_attempts'
            ]);
            
        } catch (PDOException $e) {
            error_log("Account lock error: " . $e->getMessage());
        }
    }
    
    /**
     * Hesap kilidi kontrolü
     */
    public function isAccountLocked($email) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT failed_login_attempts, last_login 
                FROM users 
                WHERE email = ? AND is_active = 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) return false;
            
            if ($user['failed_login_attempts'] >= $this->maxAttempts) {
                $lastLogin = strtotime($user['last_login']);
                return (time() - $lastLogin) < $this->lockoutTime;
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Account lock check error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Dosya yükleme güvenliği
     */
    public function validateFileUpload($file, $allowedTypes = null, $maxSize = null) {
        $allowedTypes = $allowedTypes ?? ALLOWED_IMAGE_TYPES;
        $maxSize = $maxSize ?? MAX_FILE_SIZE;
        
        $errors = [];
        
        // Dosya var mı kontrol et
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'Geçersiz dosya yükleme';
            return $errors;
        }
        
        // Boyut kontrolü
        if ($file['size'] > $maxSize) {
            $errors[] = 'Dosya boyutu çok büyük (Max: ' . ($maxSize / 1024 / 1024) . 'MB)';
        }
        
        // Tip kontrolü
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExtension, $allowedTypes)) {
            $errors[] = 'Geçersiz dosya türü. İzin verilen türler: ' . implode(', ', $allowedTypes);
        }
        
        // MIME type kontrolü
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowedMimeTypes = [
            'image/jpeg',
            'image/jpg', 
            'image/png',
            'image/gif',
            'image/webp'
        ];
        
        if (!in_array($mimeType, $allowedMimeTypes)) {
            $errors[] = 'Geçersiz dosya içeriği';
        }
        
        return $errors;
    }
    
    /**
     * Güvenli dosya adı oluştur
     */
    public function generateSecureFileName($originalName) {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $secureName = bin2hex(random_bytes(16)) . '.' . $extension;
        return $secureName;
    }
    
    /**
     * Activity log kaydet
     */
    public function logActivity($userId, $action, $details = null) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO activity_log (user_id, action, details, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId,
                $action,
                $details ? json_encode($details) : null,
                $_SERVER['REMOTE_ADDR'] ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (PDOException $e) {
            error_log("Activity log error: " . $e->getMessage());
        }
    }
    
    /**
     * Güvenli çıkış
     */
    public function logout() {
        // Remember me token'ı sil
        if (isset($_COOKIE['remember_token'])) {
            try {
                $stmt = $this->pdo->prepare("DELETE FROM remember_tokens WHERE token = ?");
                $stmt->execute([$_COOKIE['remember_token']]);
            } catch (PDOException $e) {
                error_log("Remember token delete error: " . $e->getMessage());
            }
            
            setcookie('remember_token', '', time() - 3600, '/', '', true, true);
        }
        
        // Session temizle
        $_SESSION = array();
        session_destroy();
        
        // Yeni session başlat
        session_start();
        session_regenerate_id(true);
    }
    
    /**
     * Email ile kullanıcı bul
     */
    private function getUserByEmail($email) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get user by email error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * ID ile kullanıcı bul
     */
    private function getUserById($id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get user by id error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Son giriş zamanını güncelle
     */
    private function updateLastLogin($userId) {
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$userId]);
        } catch (PDOException $e) {
            error_log("Update last login error: " . $e->getMessage());
        }
    }
    
    /**
     * Input sanitization
     */
    public function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([$this, 'sanitizeInput'], $input);
        }
        
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * XSS koruması
     */
    public function preventXSS($input) {
        return htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    /**
     * SQL injection koruması için prepared statement kullan
     */
    public function safeQuery($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Safe query error: " . $e->getMessage());
            return false;
        }
    }
}
?>

