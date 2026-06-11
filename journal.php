<?php
require_once 'config.php';
require_once 'includes/ChronixySecurity.php';
require_once 'includes/AIService.php';

$security = new ChronixySecurity($pdo);
$security->applySecurityHeaders();

// Giriş kontrolü
if (!$security->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $security->getUser();
$aiService = new AIService();

// Günlük girişi ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!$security->verifyCSRFToken($csrf_token)) {
        $error = 'Geçersiz form gönderimi.';
    } else {
        switch ($_POST['action']) {
            case 'add_entry':
                $entry_text = trim($_POST['entry_text'] ?? '');
                $entry_date = $_POST['entry_date'] ?? date('Y-m-d');
                $mood = $_POST['mood'] ?? null;
                $tags = $_POST['tags'] ?? null;
                
                if (!empty($entry_text)) {
                    try {
                        $stmt = $pdo->prepare("
                            INSERT INTO journal_entries (user_id, entry_text, entry_date, mood, tags, word_count, created_at, updated_at) 
                            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
                        ");
                        $word_count = str_word_count($entry_text);
                        $stmt->execute([$user['id'], $entry_text, $entry_date, $mood, $tags, $word_count]);
                        
                        $entry_id = $pdo->lastInsertId();
                        
                        // AI analizi yap
                        if (AI_ANALYSIS_ENABLED) {
                            $analysis = $aiService->analyzeJournalEntry($entry_text);
                            if ($analysis['success']) {
                                $stmt = $pdo->prepare("UPDATE journal_entries SET ai_analysis = ? WHERE id = ?");
                                $stmt->execute([json_encode($analysis['data']), $entry_id]);
                            }
                        }
                        
                        $security->logActivity($user['id'], 'journal_entry_added');
                        $success = 'Günlük girişi başarıyla eklendi!';
                    } catch (PDOException $e) {
                        error_log("Journal entry error: " . $e->getMessage());
                        $error = 'Günlük girişi eklenirken hata oluştu.';
                    }
                } else {
                    $error = 'Günlük metni boş olamaz.';
                }
                break;
            
            case 'upload_photo':
                // Fotoğraftan metin çıkar (OCR stub) ve formu ön-doldur
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['photo'];
                    
                    // Dosya validasyonu
                    $validationErrors = $security->validateFileUpload($file);
                    if (empty($validationErrors)) {
                        try {
                            // Güvenli dosya adı oluştur
                            $secureFileName = $security->generateSecureFileName($file['name']);
                            $uploadPath = UPLOAD_DIR . $secureFileName;
                            
                            // Upload dizinini oluştur
                            if (!file_exists(UPLOAD_DIR)) {
                                mkdir(UPLOAD_DIR, 0755, true);
                            }
                            
                            // Dosyayı taşı
                            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                                // TODO: Gerçek OCR entegrasyonu (Google Vision, Tesseract vb.)
                                $extractedText = "Bu bir örnek OCR sonucudur. Gerçek uygulamada Google Vision API, Tesseract OCR veya başka bir OCR servisi kullanılabilir.";
                                
                                // AI analizi isteğe bağlı
                                if (AI_ANALYSIS_ENABLED && !empty($extractedText)) {
                                    $analysis = $aiService->analyzePhotoText($extractedText);
                                    // Analiz sonucu şu an ekranda gösterilmiyor; ileride kullanılabilir
                                }
                                
                                // İsteğe bağlı: Fotoğraf kaydını daha sonra günlükle ilişkilendirmek için saklamak
                                try {
                                    $stmt = $pdo->prepare("
                                        INSERT INTO journal_photos (user_id, photo_path, photo_text, file_size, mime_type, created_at) 
                                        VALUES (?, ?, ?, ?, ?, NOW())
                                    ");
                                    $stmt->execute([
                                        $user['id'],
                                        $secureFileName,
                                        $extractedText,
                                        $file['size'],
                                        $file['type']
                                    ]);
                                } catch (PDOException $e) {
                                    // Sessizce geç; tablo şeması farklı olabilir
                                    error_log('journal.php photo insert warning: ' . $e->getMessage());
                                }
                                
                                $success = 'Fotoğraf başarıyla yüklendi. Çıkarılan metni düzenleyebilir ve kaydedebilirsiniz.';
                            } else {
                                $error = 'Dosya yüklenirken hata oluştu.';
                            }
                        } catch (Exception $e) {
                            error_log("Journal upload photo error: " . $e->getMessage());
                            $error = 'Dosya işlenirken hata oluştu.';
                        }
                    } else {
                        $error = implode(', ', $validationErrors);
                    }
                } else {
                    $error = 'Lütfen geçerli bir fotoğraf seçin.';
                }
                break;
        }
    }
}

$csrf_token = $security->generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="<?php echo $languageManager->getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('write_journal'); ?> - <?php echo __('app_name'); ?></title>
    
    <!-- Favicon -->
    <link href="assets/logo.svg" rel="icon">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="assets/css/main.css" rel="stylesheet">
    
    <style>
        /* Slimmer Navbar */
        .navbar {
            height: 60px;
            padding: 0.5rem 0;
        }

        .navbar-brand {
            font-size: 1.1rem;
        }

        .navbar-brand .logo {
            width: 30px;
            height: 30px;
        }

        .brand-text {
            font-size: 1.1rem;
        }

        .journal-container {
            min-height: 100vh;
            background: var(--gradient-background);
            background-attachment: fixed;
            padding-top: 60px;
            padding-bottom: 100px; /* Bottom nav space */
        }
        
        .sidebar {
            background: var(--card-color);
            border-right: 1px solid var(--border-color);
            min-height: calc(100vh - 60px);
            position: fixed;
            width: 250px;
            left: 0;
            top: 60px;
            z-index: 100;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }
        
        .sidebar-header {
            padding: 1.5rem 1rem 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        .sidebar-header h5 {
            color: var(--heading-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .sidebar-header p {
            color: var(--heading-color);
            opacity: 0.7;
            margin: 0;
            font-size: 0.9rem;
        }

        /* Clean User Profile Section */
        .user-profile-section {
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            background: rgba(255, 107, 179, 0.05);
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 0.75rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--heading-color);
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            color: var(--heading-color);
            font-weight: 600;
            margin: 0;
            font-size: 0.95rem;
        }

        .user-status {
            color: var(--heading-color);
            opacity: 0.6;
            margin: 0;
            font-size: 0.8rem;
        }

        .profile-actions {
            display: flex;
            gap: 0.5rem;
        }

        .profile-action {
            color: var(--heading-color);
            text-decoration: none;
            padding: 0.4rem 0.6rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.3s ease;
            font-size: 0.8rem;
            background: rgba(255, 107, 179, 0.1);
            border: 1px solid rgba(255, 107, 179, 0.2);
        }

        .profile-action:hover {
            background: rgba(255, 107, 179, 0.2);
            color: var(--accent-color);
        }

        .profile-action i {
            font-size: 0.8rem;
        }

        .logout-action {
            background: rgba(255, 107, 107, 0.1) !important;
            border-color: rgba(255, 107, 107, 0.2) !important;
            color: #ff6b6b !important;
        }

        .logout-action:hover {
            background: rgba(255, 107, 107, 0.2) !important;
            color: #ff6b6b !important;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .nav-item {
            margin-bottom: 0.5rem;
        }
        
        .nav-link {
            color: var(--default-color);
            padding: 0.75rem 1.5rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: var(--transition-fast);
            border-radius: 0 25px 25px 0;
            margin-right: 1rem;
        }
        
        .nav-link:hover,
        .nav-link.active {
            background: var(--gradient-primary);
            color: var(--heading-color);
        }
        
        .journal-form {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .form-control, .form-select {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            color: var(--heading-color);
            border-radius: 15px;
            padding: 12px 16px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 105, 180, 0.25);
            background: var(--surface-color);
        }
        
        .form-label {
            color: var(--heading-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .mood-selector {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .mood-option {
            background: var(--surface-color);
            border: 2px solid var(--border-color);
            border-radius: 15px;
            padding: 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .mood-option:hover,
        .mood-option.selected {
            border-color: var(--accent-color);
            background: rgba(255, 105, 180, 0.1);
        }
        
        .mood-emoji {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .mood-label {
            font-size: 0.9rem;
            color: var(--default-color);
        }
        
        .word-count {
            text-align: right;
            color: var(--default-color);
            opacity: 0.7;
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        .ai-suggestions {
            background: rgba(255, 105, 180, 0.1);
            border: 1px solid rgba(255, 105, 180, 0.3);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .ai-suggestions h6 {
            color: var(--accent-color);
            margin-bottom: 1rem;
        }
        
        .suggestion-item {
            background: var(--surface-color);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .suggestion-item:hover {
            background: var(--card-color);
            transform: translateX(5px);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-bottom: 100px;
            }
            
            .journal-container {
                padding-bottom: 100px;
            }
            
            .journal-form {
                padding: 1.5rem;
            }
            
            .mood-selector {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        /* Hide bottom nav on desktop */
        @media (min-width: 992px) {
            .bottom-nav {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark fixed-top">
        <div class="container-fluid">
            <button class="btn btn-link text-white d-md-none" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <a class="navbar-brand" href="dashboard.php">
                <img src="assets/logo.svg" alt="<?php echo __('app_name'); ?>" class="logo">
                <span class="brand-text">
                    <span class="white">DAY</span><span class="pink">FLUX</span>
                </span>
            </a>
            <div class="ms-auto">
                <?php echo renderLanguageSelector('language-selector-nav'); ?>
            </div>
        </div>
    </nav>
    
    <div class="journal-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h5><?php echo __('write_journal'); ?></h5>
                <p><?php echo __('welcome'); ?>, <?php echo htmlspecialchars($user['username']); ?>!</p>
            </div>
            
            <!-- User Profile Section -->
            <div class="user-profile-section">
                <div class="user-profile">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="user-info">
                        <h6 class="user-name"><?php echo htmlspecialchars($user['username']); ?></h6>
                        <p class="user-status">Aktif</p>
                    </div>
                </div>
                <div class="profile-actions">
                    <a href="profile.php" class="profile-action">
                        <i class="fas fa-user"></i>
                        <?php echo __('profile'); ?>
                    </a>
                    <a href="logout.php" class="profile-action logout-action">
                        <i class="fas fa-sign-out-alt"></i>
                        <?php echo __('logout'); ?>
                    </a>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        <?php echo __('home'); ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="journal.php" class="nav-link active">
                        <i class="fas fa-book"></i>
                        <?php echo __('write_journal'); ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="entries.php" class="nav-link">
                        <i class="fas fa-list"></i>
                        <?php echo __('my_entries'); ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="ai-chat.php" class="nav-link">
                        <i class="fas fa-robot"></i>
                        <?php echo __('ai_chat'); ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="analytics.php" class="nav-link">
                        <i class="fas fa-chart-line"></i>
                        <?php echo __('analytics'); ?>
                    </a>
                </div>
                
                <!-- Language Selector for Mobile -->
                <div class="nav-item mobile-language-nav d-lg-none">
                    <div class="language-selector-mobile">
                        <?php echo renderLanguageSelector('language-selector-mobile', false); ?>
                    </div>
                </div>
                
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <div class="journal-form">
                <h2 class="mb-4">
                    <i class="fas fa-pen-fancy me-2"></i>
                    <?php echo __('new_entry'); ?>
                </h2>
                
                <form method="POST" action="" id="journalForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="add_entry">
                    
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="mb-3">
                                <label for="entry_text" class="form-label"><?php echo __('entry_text_placeholder'); ?></label>
                                <textarea class="form-control" id="entry_text" name="entry_text" rows="8" 
                                          placeholder="<?php echo __('entry_text_placeholder'); ?>" required></textarea>
                                <div class="word-count" id="wordCount">0 <?php echo __('word_count'); ?></div>
                            </div>
                            
                            <!-- Fotoğraftan metne alanı (doğrudan günlük sayfasında) -->
                            <?php if (!empty($extractedText ?? '')): ?>
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <h6 class="mb-0"><i class="fas fa-file-text me-2"></i><?php echo __('extracted_text'); ?></h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-3" style="white-space: pre-wrap;"><?php echo htmlspecialchars($extractedText); ?></p>
                                        <button type="button" class="btn btn-outline-pink btn-sm" id="insertExtractedText">
                                            <i class="fas fa-arrow-down me-1"></i><?php echo __('insert_text'); ?>
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-lg-4">
                            <div class="mb-3">
                                <label for="entry_date" class="form-label"><?php echo __('entry_date'); ?></label>
                                <input type="date" class="form-control" id="entry_date" name="entry_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label"><?php echo __('mood'); ?></label>
                                <div class="mood-selector">
                                    <div class="mood-option" data-mood="çok mutlu">
                                    <div class="mood-emoji"><i class="fas fa-face-grin-beam"></i></div>
                                        <div class="mood-label"><?php echo __('mood_very_happy'); ?></div>
                                    </div>
                                    <div class="mood-option" data-mood="mutlu">
                                    <div class="mood-emoji"><i class="fas fa-face-smile"></i></div>
                                        <div class="mood-label"><?php echo __('mood_happy'); ?></div>
                                    </div>
                                    <div class="mood-option" data-mood="normal">
                                    <div class="mood-emoji"><i class="fas fa-meh"></i></div>
                                        <div class="mood-label"><?php echo __('mood_normal'); ?></div>
                                    </div>
                                    <div class="mood-option" data-mood="üzgün">
                                    <div class="mood-emoji"><i class="fas fa-face-frown"></i></div>
                                        <div class="mood-label"><?php echo __('mood_sad'); ?></div>
                                    </div>
                                    <div class="mood-option" data-mood="çok üzgün">
                                    <div class="mood-emoji"><i class="fas fa-face-sad-tear"></i></div>
                                        <div class="mood-label"><?php echo __('mood_very_sad'); ?></div>
                                    </div>
                                    <div class="mood-option" data-mood="endişeli">
                                    <div class="mood-emoji"><i class="fas fa-face-flushed"></i></div>
                                        <div class="mood-label"><?php echo __('mood_anxious'); ?></div>
                                    </div>
                                </div>
                                <input type="hidden" id="mood" name="mood">
                            </div>
                            
                            
                            <!-- Fotoğraf yükleme butonu (OCR) -->
                            <div class="mb-3">
                                <button type="button" class="btn btn-outline-pink w-100" id="photoToTextBtn">
                                    <i class="fas fa-camera me-2"></i><?php echo __('photo_to_text'); ?>
                                </button>
                                <div class="small text-muted mt-2" id="photoProcessing" style="display: none;">
                                    <i class="fas fa-spinner fa-spin me-2"></i><?php echo __('photo_processing'); ?>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-pink w-100">
                                <i class="fas fa-save me-2"></i>
                                <?php echo __('save_entry'); ?>
                            </button>
                        </div>
                    </div>
                </form>
                
                <!-- Gizli fotoğraf yükleme formu -->
                <form id="photoUploadForm" method="POST" action="" enctype="multipart/form-data" style="display: none;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="upload_photo">
                    <input type="file" name="photo" id="photoInput" accept="image/*" capture="environment">
                </form>
                
                <!-- AI Suggestions -->
                <div class="ai-suggestions" id="aiSuggestions" style="display: none;">
                    <h6><i class="fas fa-lightbulb me-2"></i><?php echo __('ai_suggestions'); ?></h6>
                    <div id="suggestionsList"></div>
                </div>
            </div>
        </div>
        </div>
    </div>
    
    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span><?php echo __('home'); ?></span>
        </a>
        <a href="journal.php" class="nav-item active">
            <i class="fas fa-pen-fancy"></i>
            <span><?php echo __('write_journal'); ?></span>
        </a>
        <a href="entries.php" class="nav-item">
            <i class="fas fa-list"></i>
            <span><?php echo __('my_entries'); ?></span>
        </a>
        <a href="ai-chat.php" class="nav-item">
            <i class="fas fa-robot"></i>
            <span><?php echo __('ai_chat'); ?></span>
        </a>
        <a href="analytics.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span><?php echo __('analytics'); ?></span>
        </a>
    </nav>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
        });
        
        // Mood selection
        document.querySelectorAll('.mood-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.mood-option').forEach(opt => opt.classList.remove('selected'));
                this.classList.add('selected');
                document.getElementById('mood').value = this.dataset.mood;
            });
        });
        
        // Word count
        document.getElementById('entry_text').addEventListener('input', function() {
            const wordCount = this.value.trim().split(/\s+/).filter(word => word.length > 0).length;
            document.getElementById('wordCount').textContent = wordCount + ' kelime';
            
            // Auto-resize textarea
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
        
        // Insert extracted text into textarea (if available)
        document.getElementById('insertExtractedText')?.addEventListener('click', function() {
            const extracted = <?php echo json_encode($extractedText ?? ''); ?>;
            if (extracted) {
                const textarea = document.getElementById('entry_text');
                const existing = textarea.value.trim();
                textarea.value = existing ? (existing + "\n\n" + extracted) : extracted;
                textarea.dispatchEvent(new Event('input'));
                // Scroll to textarea
                textarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        // Photo to text upload trigger
        document.getElementById('photoToTextBtn')?.addEventListener('click', function() {
            const input = document.getElementById('photoInput');
            if (!input) return;
            input.click();
        });
        
        // Handle file input change and submit hidden form
        document.getElementById('photoInput')?.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                document.getElementById('photoProcessing').style.display = 'block';
                document.getElementById('photoUploadForm').submit();
            }
        });

        // Form validation
        document.getElementById('journalForm').addEventListener('submit', function(e) {
            const entryText = document.getElementById('entry_text').value.trim();
            
            if (!entryText) {
                e.preventDefault();
                alert('Lütfen günlük metnini girin.');
                return;
            }
            
            if (entryText.length < 10) {
                e.preventDefault();
                alert('Günlük metni en az 10 karakter olmalıdır.');
                return;
            }
            
            // Loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Kaydediliyor...';
            submitBtn.disabled = true;
        });
        
        // Auto-hide alerts
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>
