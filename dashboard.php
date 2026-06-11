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
                
            case 'delete_entry':
                $entry_id = (int)($_POST['entry_id'] ?? 0);
                if ($entry_id > 0) {
                    try {
                        $stmt = $pdo->prepare("DELETE FROM journal_entries WHERE id = ? AND user_id = ?");
                        $stmt->execute([$entry_id, $user['id']]);
                        $security->logActivity($user['id'], 'journal_entry_deleted');
                        $success = 'Günlük girişi silindi.';
                    } catch (PDOException $e) {
                        error_log("Journal delete error: " . $e->getMessage());
                        $error = 'Günlük girişi silinirken hata oluştu.';
                    }
                }
                break;
        }
    }
}

// Günlük girişlerini getir
$entries = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM journal_entries 
        WHERE user_id = ? 
        ORDER BY entry_date DESC, created_at DESC 
        LIMIT 20
    ");
    $stmt->execute([$user['id']]);
    $entries = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Journal entries fetch error: " . $e->getMessage());
}

// İstatistikleri getir
$stats = [];
try {
    // Toplam günlük sayısı
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM journal_entries WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $stats['total_entries'] = $stmt->fetch()['total'];
    
    // Bu ay günlük sayısı
    $stmt = $pdo->prepare("SELECT COUNT(*) as monthly FROM journal_entries WHERE user_id = ? AND MONTH(entry_date) = MONTH(NOW()) AND YEAR(entry_date) = YEAR(NOW())");
    $stmt->execute([$user['id']]);
    $stats['monthly_entries'] = $stmt->fetch()['monthly'];
    
    // Toplam kelime sayısı
    $stmt = $pdo->prepare("SELECT SUM(word_count) as total_words FROM journal_entries WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $stats['total_words'] = $stmt->fetch()['total_words'] ?? 0;
    
    // En çok kullanılan ruh hali
    $stmt = $pdo->prepare("SELECT mood, COUNT(*) as count FROM journal_entries WHERE user_id = ? AND mood IS NOT NULL GROUP BY mood ORDER BY count DESC LIMIT 1");
    $stmt->execute([$user['id']]);
    $mood_result = $stmt->fetch();
    $stats['top_mood'] = $mood_result ? $mood_result['mood'] : 'Belirsiz';
    
} catch (PDOException $e) {
    error_log("Stats fetch error: " . $e->getMessage());
}

$csrf_token = $security->generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="<?php echo $languageManager->getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('dashboard'); ?> - <?php echo __('app_name'); ?></title>
    
    <!-- SEO Meta Tags -->
    <meta name="title" content="Dashboard - Dayflux | Günlük Takibi" />
    <meta name="description" content="Günlüklerinizi yönetin, AI analizi görün ve kişisel gelişiminizi takip edin." />
    <meta name="robots" content="noindex, nofollow" />
    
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
    
    <!-- Custom Dashboard CSS -->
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

        .dashboard-container {
            min-height: 100vh;
            background: var(--background-color);
            padding-top: 60px;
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
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition-normal);
        }
        
        .stat-card:hover {
            border-color: var(--accent-color);
            transform: translateY(-2px);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--accent-color);
            font-family: var(--font-secondary);
        }
        
        .stat-label {
            color: var(--default-color);
            opacity: 0.7;
            font-size: 0.9rem;
        }
        
        .journal-entry-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: var(--transition-normal);
        }
        
        .journal-entry-card:hover {
            border-color: var(--accent-color);
            box-shadow: 0 5px 15px var(--shadow-color);
        }
        
        .entry-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .entry-date {
            color: var(--accent-color);
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .entry-mood {
            background: var(--surface-color);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            color: var(--default-color);
        }
        
        .entry-text {
            color: var(--default-color);
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .entry-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-sm {
            padding: 0.25rem 0.75rem;
            font-size: 0.8rem;
        }
        
        .new-entry-form {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .form-control,
        .form-select {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            color: var(--heading-color);
            border-radius: 10px;
        }
        
        .form-control:focus,
        .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 105, 180, 0.25);
            background: var(--surface-color);
        }
        
        .form-label {
            color: var(--heading-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .ai-analysis {
            background: rgba(255, 105, 180, 0.1);
            border: 1px solid rgba(255, 105, 180, 0.3);
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .ai-analysis h6 {
            color: var(--accent-color);
            margin-bottom: 0.5rem;
        }
        
        .ai-analysis p {
            color: var(--default-color);
            font-size: 0.9rem;
            margin-bottom: 0;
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
                padding-bottom: 100px; /* Bottom nav space */
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .dashboard-container {
                padding-bottom: 100px; /* Bottom nav space */
            }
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
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark fixed-top">
        <div class="container-fluid">
            <button class="btn btn-link text-white d-md-none" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <a class="navbar-brand" href="index.php">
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
    
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h5><?php echo __('dashboard'); ?></h5>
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
                    <a href="dashboard.php" class="nav-link active">
                        <i class="fas fa-home"></i>
                        <?php echo __('home'); ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="journal.php" class="nav-link">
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
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['total_entries'] ?? 0; ?></div>
                    <div class="stat-label"><?php echo __('total_entries'); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['monthly_entries'] ?? 0; ?></div>
                    <div class="stat-label"><?php echo __('monthly_entries'); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-font"></i>
                    </div>
                    <div class="stat-number"><?php echo number_format($stats['total_words'] ?? 0); ?></div>
                    <div class="stat-label"><?php echo __('total_words'); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="stat-number"><?php echo htmlspecialchars($stats['top_mood'] ?? 'Belirsiz'); ?></div>
                    <div class="stat-label"><?php echo __('top_mood'); ?></div>
                </div>
            </div>
            
            <!-- New Entry Form -->
            <div class="new-entry-form">
                <h4 class="mb-3">
                    <i class="fas fa-plus-circle me-2"></i>
                    <?php echo __('new_entry'); ?>
                </h4>
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="add_entry">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="entry_text" class="form-label"><?php echo __('entry_text'); ?></label>
                                <textarea class="form-control" id="entry_text" name="entry_text" rows="4" 
                                          placeholder="<?php echo __('entry_text_placeholder'); ?>" required></textarea>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="entry_date" class="form-label"><?php echo __('entry_date'); ?></label>
                                <input type="date" class="form-control" id="entry_date" name="entry_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="mood" class="form-label"><?php echo __('mood'); ?></label>
                                <select class="form-select" id="mood" name="mood">
                                    <option value=""><?php echo __('mood_select'); ?></option>
                                    <option value="çok mutlu"><?php echo __('mood_very_happy'); ?></option>
                                    <option value="mutlu"><?php echo __('mood_happy'); ?></option>
                                    <option value="normal"><?php echo __('mood_normal'); ?></option>
                                    <option value="üzgün"><?php echo __('mood_sad'); ?></option>
                                    <option value="çok üzgün"><?php echo __('mood_very_sad'); ?></option>
                                    <option value="endişeli"><?php echo __('mood_anxious'); ?></option>
                                    <option value="sinirli"><?php echo __('mood_angry'); ?></option>
                                    <option value="enerjik"><?php echo __('mood_energetic'); ?></option>
                                    <option value="yorgun"><?php echo __('mood_tired'); ?></option>
                                </select>
                            </div>
                            
                            
                            <button type="submit" class="btn btn-pink w-100">
                                <i class="fas fa-save me-2"></i>
                                <?php echo __('save_entry'); ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Recent Entries -->
            <div class="mb-4">
                <h4 class="mb-3">
                    <i class="fas fa-history me-2"></i>
                    <?php echo __('recent_entries'); ?>
                </h4>
                
                <?php if (empty($entries)): ?>
                    <div class="text-center py-5 text-white">
                        <i class="fas fa-book-open fa-3x mb-3"></i>
                        <h5><?php echo __('no_entries'); ?></h5>
                        <p><?php echo __('no_entries_desc'); ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($entries as $entry): ?>
                        <div class="journal-entry-card">
                            <div class="entry-header">
                                <div class="entry-date">
                                    <?php echo date('d.m.Y', strtotime($entry['entry_date'])); ?>
                                </div>
                                <?php if ($entry['mood']): ?>
                                    <div class="entry-mood">
                                        <?php echo htmlspecialchars($entry['mood']); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="ms-auto">
                                    <form method="POST" action="" style="display: inline;" 
                                          onsubmit="return confirm('Bu günlük girişini silmek istediğinizden emin misiniz?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                        <input type="hidden" name="action" value="delete_entry">
                                        <input type="hidden" name="entry_id" value="<?php echo $entry['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="entry-text">
                                <?php echo nl2br(htmlspecialchars($entry['entry_text'])); ?>
                            </div>
                            
                            <?php if ($entry['tags']): ?>
                                <div class="mb-2">
                                    <?php 
                                    $tags = explode(',', $entry['tags']);
                                    foreach ($tags as $tag): 
                                        $tag = trim($tag);
                                        if ($tag):
                                    ?>
                                        <span class="badge bg-secondary me-1"><?php echo htmlspecialchars($tag); ?></span>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($entry['ai_analysis']): ?>
                                <?php 
                                $analysis = json_decode($entry['ai_analysis'], true);
                                if ($analysis && isset($analysis['insights'])):
                                ?>
                                    <div class="ai-analysis">
                                        <h6><i class="fas fa-brain me-2"></i>AI Analizi</h6>
                                        <p><?php echo htmlspecialchars($analysis['insights']); ?></p>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <div class="text-muted small">
                                <i class="fas fa-clock me-1"></i>
                                <?php echo date('H:i', strtotime($entry['created_at'])); ?>
                                <?php if ($entry['word_count']): ?>
                                    • <i class="fas fa-font me-1"></i>
                                    <?php echo $entry['word_count']; ?> kelime
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="dashboard.php" class="nav-item active">
            <i class="fas fa-home"></i>
            <span><?php echo __('home'); ?></span>
        </a>
        <a href="journal.php" class="nav-item">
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
    
    <!-- Custom JS -->
    <script>
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
        });
        
        // Auto-resize textarea
        document.getElementById('entry_text').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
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

