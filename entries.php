<?php
require_once 'config.php';
require_once 'includes/ChronixySecurity.php';

$security = new ChronixySecurity($pdo);
$security->applySecurityHeaders();

// Giriş kontrolü
if (!$security->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $security->getUser();

// Günlük girişi silme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!$security->verifyCSRFToken($csrf_token)) {
        $error = 'Geçersiz form gönderimi.';
    } else {
        switch ($_POST['action']) {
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

// Filtreleme ve sayfalama
$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$mood_filter = $_GET['mood'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Günlük girişlerini getir
$entries = [];
$total_entries = 0;

try {
    $where_conditions = ["user_id = ?"];
    $params = [$user['id']];
    
    if (!empty($search)) {
        $where_conditions[] = "entry_text LIKE ?";
        $params[] = "%$search%";
    }
    
    if (!empty($mood_filter)) {
        $where_conditions[] = "mood = ?";
        $params[] = $mood_filter;
    }
    
    if (!empty($date_from)) {
        $where_conditions[] = "entry_date >= ?";
        $params[] = $date_from;
    }
    
    if (!empty($date_to)) {
        $where_conditions[] = "entry_date <= ?";
        $params[] = $date_to;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Toplam sayı
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM journal_entries WHERE $where_clause");
    $stmt->execute($params);
    $total_entries = $stmt->fetch()['total'];
    
    // Girişleri getir
    $stmt = $pdo->prepare("
        SELECT * FROM journal_entries 
        WHERE $where_clause 
        ORDER BY entry_date DESC, created_at DESC 
        LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($params);
    $entries = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Journal entries fetch error: " . $e->getMessage());
}

$total_pages = ceil($total_entries / $limit);
$csrf_token = $security->generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="<?php echo $languageManager->getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $languageManager->t('my_journals'); ?> - Dayflux</title>
    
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

        .entries-container {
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
        
        .filter-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .form-control, .form-select {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            color: var(--heading-color);
            border-radius: 15px;
            padding: 10px 16px;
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
        
        .entry-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .entry-card:hover {
            border-color: var(--accent-color);
            box-shadow: 0 5px 15px rgba(255, 105, 180, 0.1);
        }
        
        .entry-header {
            display: flex;
            justify-content: space-between;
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
        
        .entry-tags {
            margin-bottom: 1rem;
        }
        
        .tag {
            background: var(--surface-color);
            color: var(--accent-color);
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            display: inline-block;
        }
        
        .entry-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: flex-end;
        }
        
        .ai-analysis {
            background: rgba(255, 105, 180, 0.1);
            border: 1px solid rgba(255, 105, 180, 0.3);
            border-radius: 15px;
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .ai-analysis h6 {
            color: var(--accent-color);
            margin-bottom: 0.5rem;
        }
        
        .pagination {
            justify-content: center;
            margin-top: 2rem;
        }
        
        .page-link {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            color: var(--default-color);
        }
        
        .page-link:hover {
            background: var(--accent-color);
            border-color: var(--accent-color);
            color: white;
        }
        
        .page-item.active .page-link {
            background: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--default-color);
            opacity: 0.5;
            margin-bottom: 1rem;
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
            
            .entries-container {
                padding-bottom: 100px;
            }
            
            .filter-card {
                padding: 1rem;
            }
            
            .entry-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .entry-actions {
                justify-content: flex-start;
                margin-top: 1rem;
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
                <img src="assets/logo.svg" alt="Dayflux" class="logo">
                <span class="brand-text">
                    <span class="white">DAY</span><span class="pink">FLUX</span>
                </span>
            </a>
        </div>
    </nav>
    
    <div class="entries-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h5><?php echo $languageManager->t('my_journals'); ?></h5>
                <p><?php echo $languageManager->t('welcome'); ?>, <?php echo htmlspecialchars($user['username']); ?>!</p>
            </div>
            
            <!-- User Profile Section -->
            <div class="user-profile-section">
                <div class="user-profile">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="user-info">
                        <h6 class="user-name"><?php echo htmlspecialchars($user['username']); ?></h6>
                        <p class="user-status"><?php echo $languageManager->t('active'); ?></p>
                    </div>
                </div>
                <div class="profile-actions">
                    <a href="profile.php" class="profile-action">
                        <i class="fas fa-user"></i>
                        <?php echo $languageManager->t('profile'); ?>
                    </a>
                    <a href="logout.php" class="profile-action logout-action">
                        <i class="fas fa-sign-out-alt"></i>
                        <?php echo $languageManager->t('logout'); ?>
                    </a>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-item">
                    <a href="dashboard.php" class="nav-link">
                        <i class="fas fa-home"></i>
                        Ana Sayfa
                    </a>
                </div>
                <div class="nav-item">
                    <a href="journal.php" class="nav-link">
                        <i class="fas fa-book"></i>
                        Günlük Yaz
                    </a>
                </div>
                <div class="nav-item">
                    <a href="entries.php" class="nav-link active">
                        <i class="fas fa-list"></i>
                        <?php echo $languageManager->t('my_journals'); ?>
                    </a>
                </div>
                <div class="nav-item">
                    <a href="ai-chat.php" class="nav-link">
                        <i class="fas fa-robot"></i>
                        AI Sohbet
                    </a>
                </div>
                <div class="nav-item">
                    <a href="analytics.php" class="nav-link">
                        <i class="fas fa-chart-line"></i>
                        Analizler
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
            
            <h1 class="mb-4">
                <i class="fas fa-list me-2"></i>
                <?php echo $languageManager->t('my_journals'); ?>
                <small class="text-muted">(<?php echo $total_entries; ?> giriş)</small>
            </h1>
            
            <!-- Filter Form -->
            <div class="filter-card">
                <form method="GET" action="">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label"><?php echo $languageManager->t('search'); ?></label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" placeholder="<?php echo $languageManager->t('search_placeholder'); ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="mood" class="form-label"><?php echo $languageManager->t('mood'); ?></label>
                            <select class="form-select" id="mood" name="mood">
                                <option value=""><?php echo $languageManager->t('all'); ?></option>
                                <option value="çok mutlu" <?php echo $mood_filter === 'çok mutlu' ? 'selected' : ''; ?>><?php echo $languageManager->t('mood_very_happy'); ?></option>
                                <option value="mutlu" <?php echo $mood_filter === 'mutlu' ? 'selected' : ''; ?>><?php echo $languageManager->t('mood_happy'); ?></option>
                                <option value="normal" <?php echo $mood_filter === 'normal' ? 'selected' : ''; ?>><?php echo $languageManager->t('mood_normal'); ?></option>
                                <option value="üzgün" <?php echo $mood_filter === 'üzgün' ? 'selected' : ''; ?>><?php echo $languageManager->t('mood_sad'); ?></option>
                                <option value="çok üzgün" <?php echo $mood_filter === 'çok üzgün' ? 'selected' : ''; ?>><?php echo $languageManager->t('mood_very_sad'); ?></option>
                                <option value="endişeli" <?php echo $mood_filter === 'endişeli' ? 'selected' : ''; ?>><?php echo $languageManager->t('mood_anxious'); ?></option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="date_from" class="form-label"><?php echo $languageManager->t('date_from'); ?></label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="date_to" class="form-label"><?php echo $languageManager->t('date_to'); ?></label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-pink">
                                    <i class="fas fa-search me-2"></i><?php echo $languageManager->t('filter'); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Entries List -->
            <?php if (empty($entries)): ?>
                <div class="empty-state text-white">
                    <i class="fas fa-book-open"></i>
                    <h4>Günlük girişi bulunamadı</h4>
                    <p>Henüz günlük girişi yok veya arama kriterlerinize uygun giriş bulunamadı.</p>
                    <a href="journal.php" class="btn btn-pink">
                        <i class="fas fa-plus me-2"></i>İlk Günlüğünü Yaz
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($entries as $entry): ?>
                    <div class="entry-card">
                        <div class="entry-header">
                            <div class="entry-date">
                                <?php echo date('d.m.Y', strtotime($entry['entry_date'])); ?>
                            </div>
                            <?php if ($entry['mood']): ?>
                                <div class="entry-mood">
                                    <?php echo htmlspecialchars($entry['mood']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="entry-text">
                            <?php echo nl2br(htmlspecialchars($entry['entry_text'])); ?>
                        </div>
                        
                        <?php if ($entry['tags']): ?>
                            <div class="entry-tags">
                                <?php 
                                $tags = explode(',', $entry['tags']);
                                foreach ($tags as $tag): 
                                    $tag = trim($tag);
                                    if ($tag):
                                ?>
                                    <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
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
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="text-muted small">
                                <i class="fas fa-clock me-1"></i>
                                <?php echo date('H:i', strtotime($entry['created_at'])); ?>
                                <?php if ($entry['word_count']): ?>
                                    • <i class="fas fa-font me-1"></i>
                                    <?php echo $entry['word_count']; ?> kelime
                                <?php endif; ?>
                            </div>
                            
                            <div class="entry-actions">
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
                    </div>
                <?php endforeach; ?>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Günlük sayfalama">
                        <ul class="pagination">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&mood=<?php echo urlencode($mood_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&mood=<?php echo urlencode($mood_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&mood=<?php echo urlencode($mood_filter); ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        </div>
    </div>
    
    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="dashboard.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Ana Sayfa</span>
        </a>
        <a href="journal.php" class="nav-item">
            <i class="fas fa-pen-fancy"></i>
            <span>Günlük Yaz</span>
        </a>
        <a href="entries.php" class="nav-item active">
            <i class="fas fa-list"></i>
            <span><?php echo $languageManager->t('my_journals'); ?></span>
        </a>
        <a href="ai-chat.php" class="nav-item">
            <i class="fas fa-robot"></i>
            <span>AI Sohbet</span>
        </a>
        <a href="analytics.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span>Analizler</span>
        </a>
    </nav>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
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
