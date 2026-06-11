<?php
/**
 * Language Manager - Çoklu Dil Desteği
 * Chronixy için dil yönetim sistemi
 */

class LanguageManager {
    private $pdo;
    private $currentLanguage;
    private $translations = [];
    private $supportedLanguages = ['en', 'tr', 'es'];
    private $defaultLanguage = 'en';
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->initializeLanguage();
    }
    
    /**
     * Dil sistemini başlat
     */
    private function initializeLanguage() {
        // Session'dan dil tercihini al
        if (isset($_SESSION['language']) && in_array($_SESSION['language'], $this->supportedLanguages)) {
            $this->currentLanguage = $_SESSION['language'];
        } else {
            // Varsayılan dili kullan (İngilizce)
            $this->currentLanguage = $this->defaultLanguage;
        }
        
        // Dil dosyalarını yükle
        $this->loadTranslations();
    }
    
    /**
     * Browser dilini tespit et
     */
    private function detectBrowserLanguage() {
        if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $languages = explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE']);
            foreach ($languages as $lang) {
                $lang = trim(explode(';', $lang)[0]);
                $langCode = substr($lang, 0, 2);
                if (in_array($langCode, $this->supportedLanguages)) {
                    return $langCode;
                }
            }
        }
        return $this->defaultLanguage;
    }
    
    /**
     * Çeviri dosyalarını yükle
     */
    private function loadTranslations() {
        $langFile = __DIR__ . '/../lang/' . $this->currentLanguage . '.php';
        if (file_exists($langFile)) {
            $this->translations = include $langFile;
        } else {
            // Fallback olarak varsayılan dil dosyasını yükle
            $defaultFile = __DIR__ . '/../lang/' . $this->defaultLanguage . '.php';
            if (file_exists($defaultFile)) {
                $this->translations = include $defaultFile;
            }
        }
    }
    
    /**
     * Çeviri al
     */
    public function get($key, $params = []) {
        $translation = $this->translations[$key] ?? $key;
        
        // Parametreleri değiştir
        if (!empty($params)) {
            foreach ($params as $param => $value) {
                $translation = str_replace(':' . $param, $value, $translation);
            }
        }
        
        return $translation;
    }
    
    /**
     * Dil değiştir
     */
    public function setLanguage($language) {
        if (in_array($language, $this->supportedLanguages)) {
            $_SESSION['language'] = $language;
            $this->currentLanguage = $language;
            $this->loadTranslations();
            
            // Kullanıcı giriş yapmışsa veritabanında da güncelle
            if (isset($_SESSION['user_id'])) {
                $this->updateUserLanguage($_SESSION['user_id'], $language);
            }
            
            return true;
        }
        return false;
    }
    
    /**
     * Mevcut dili al
     */
    public function getCurrentLanguage() {
        return $this->currentLanguage;
    }
    
    /**
     * Desteklenen dilleri al
     */
    public function getSupportedLanguages() {
        return $this->supportedLanguages;
    }
    
    /**
     * Dil bilgilerini al
     */
    public function getLanguageInfo($code = null) {
        $code = $code ?? $this->currentLanguage;
        
        $languages = [
            'en' => [
                'code' => 'en',
                'name' => 'English',
                'native_name' => 'English',
                'flag' => '🇺🇸'
            ],
            'tr' => [
                'code' => 'tr',
                'name' => 'Turkish',
                'native_name' => 'Türkçe',
                'flag' => '🇹🇷'
            ],
            'es' => [
                'code' => 'es',
                'name' => 'Spanish',
                'native_name' => 'Español',
                'flag' => '🇪🇸'
            ]
        ];
        
        return $languages[$code] ?? $languages['en'];
    }
    
    /**
     * Kullanıcının dil tercihini veritabanında güncelle
     */
    private function updateUserLanguage($userId, $language) {
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET language = ? WHERE id = ?");
            $stmt->execute([$language, $userId]);
        } catch (PDOException $e) {
            error_log("Language update error: " . $e->getMessage());
        }
    }
    
    /**
     * Kullanıcının dil tercihini veritabanından al
     */
    public function getUserLanguage($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT language FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return $result ? $result['language'] : $this->defaultLanguage;
        } catch (PDOException $e) {
            error_log("User language fetch error: " . $e->getMessage());
            return $this->defaultLanguage;
        }
    }
    
    /**
     * Dil seçici HTML'i oluştur
     */
    public function renderLanguageSelector($class = 'language-selector', $showText = true) {
        $currentLang = $this->getLanguageInfo();
        $html = '<div class="' . $class . ' dropdown">';
        $html .= '<button class="btn btn-outline-light dropdown-toggle d-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">';
        $html .= '<span class="me-2">' . $currentLang['flag'] . '</span>';
        if ($showText) {
            $html .= '<span class="d-none d-md-inline">' . $currentLang['native_name'] . '</span>';
        }
        $html .= '</button>';
        $html .= '<ul class="dropdown-menu dropdown-menu-end">';
        
        foreach ($this->supportedLanguages as $lang) {
            $langInfo = $this->getLanguageInfo($lang);
            $active = $lang === $this->currentLanguage ? 'active' : '';
            $html .= '<li>';
            $html .= '<a class="dropdown-item ' . $active . '" href="?lang=' . $lang . '">';
            $html .= '<span class="me-2">' . $langInfo['flag'] . '</span>';
            $html .= '<span>' . $langInfo['native_name'] . '</span>';
            $html .= '</a>';
            $html .= '</li>';
        }
        
        $html .= '</ul></div>';
        return $html;
    }
    
    /**
     * Mobile dil seçici HTML'i oluştur
     */
    public function renderMobileLanguageSelector() {
        $currentLang = $this->getLanguageInfo();
        $html = '<div class="mobile-language-selector">';
        $html .= '<div class="language-current">';
        $html .= '<span class="me-2">' . $currentLang['flag'] . '</span>';
        $html .= '<span>' . $currentLang['native_name'] . '</span>';
        $html .= '</div>';
        $html .= '<div class="language-options">';
        
        foreach ($this->supportedLanguages as $lang) {
            $langInfo = $this->getLanguageInfo($lang);
            $active = $lang === $this->currentLanguage ? 'active' : '';
            $html .= '<a href="?lang=' . $lang . '" class="language-option ' . $active . '">';
            $html .= '<span class="me-2">' . $langInfo['flag'] . '</span>';
            $html .= '<span>' . $langInfo['native_name'] . '</span>';
            $html .= '</a>';
        }
        
        $html .= '</div></div>';
        return $html;
    }
    
    /**
     * Tarih formatını dile göre ayarla
     */
    public function formatDate($date, $format = null) {
        $formats = [
            'en' => 'M d, Y',
            'tr' => 'd.m.Y',
            'es' => 'd/m/Y'
        ];
        
        $format = $format ?? $formats[$this->currentLanguage] ?? 'Y-m-d';
        return date($format, strtotime($date));
    }
    
    /**
     * Sayı formatını dile göre ayarla
     */
    public function formatNumber($number) {
        $formats = [
            'en' => ['.', ','],
            'tr' => [',', '.'],
            'es' => ['.', ',']
        ];
        
        $format = $formats[$this->currentLanguage] ?? $formats['en'];
        return number_format($number, 0, $format[1], $format[0]);
    }
}

// Global çeviri fonksiyonu
function __($key, $params = []) {
    global $languageManager;
    return $languageManager->get($key, $params);
}

// Dil seçici fonksiyonu
function renderLanguageSelector($class = 'language-selector', $showText = true) {
    global $languageManager;
    return $languageManager->renderLanguageSelector($class, $showText);
}

// Mobile dil seçici fonksiyonu
function renderMobileLanguageSelector() {
    global $languageManager;
    return $languageManager->renderMobileLanguageSelector();
}
?>
