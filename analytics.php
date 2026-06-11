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

// İstatistikleri getir
$stats = [];
$mood_data = [];
$monthly_data = [];
$word_count_data = [];

try {
    // Genel istatistikler
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM journal_entries WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $stats['total_entries'] = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT SUM(word_count) as total_words FROM journal_entries WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $stats['total_words'] = $stmt->fetch()['total_words'] ?? 0;
    
    $stmt = $pdo->prepare("SELECT AVG(word_count) as avg_words FROM journal_entries WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $stats['avg_words'] = round($stmt->fetch()['avg_words'] ?? 0);
    
    // Ruh hali dağılımı
    $stmt = $pdo->prepare("
        SELECT mood, COUNT(*) as count 
        FROM journal_entries 
        WHERE user_id = ? AND mood IS NOT NULL 
        GROUP BY mood 
        ORDER BY count DESC
    ");
    $stmt->execute([$user['id']]);
    $mood_data = $stmt->fetchAll();
    
    // Son 12 ay verileri
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(entry_date, '%Y-%m') as month,
            COUNT(*) as entries,
            SUM(word_count) as words
        FROM journal_entries 
        WHERE user_id = ? 
        AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(entry_date, '%Y-%m')
        ORDER BY month
    ");
    $stmt->execute([$user['id']]);
    $monthly_data = $stmt->fetchAll();
    
    // En çok yazılan günler
    $stmt = $pdo->prepare("
        SELECT 
            DAYNAME(entry_date) as day_name,
            COUNT(*) as count
        FROM journal_entries 
        WHERE user_id = ? 
        GROUP BY DAYNAME(entry_date)
        ORDER BY count DESC
    ");
    $stmt->execute([$user['id']]);
    $day_stats = $stmt->fetchAll();
    
    // En uzun günlük
    $stmt = $pdo->prepare("
        SELECT entry_text, word_count, entry_date
        FROM journal_entries 
        WHERE user_id = ? 
        ORDER BY word_count DESC 
        LIMIT 1
    ");
    $stmt->execute([$user['id']]);
    $longest_entry = $stmt->fetch();
    
    // En kısa günlük
    $stmt = $pdo->prepare("
        SELECT entry_text, word_count, entry_date
        FROM journal_entries 
        WHERE user_id = ? AND word_count > 0
        ORDER BY word_count ASC 
        LIMIT 1
    ");
    $stmt->execute([$user['id']]);
    $shortest_entry = $stmt->fetch();
    
    // Son 30 gün aktivite
    $stmt = $pdo->prepare("
        SELECT 
            DATE(entry_date) as date,
            COUNT(*) as entries
        FROM journal_entries 
        WHERE user_id = ? 
        AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(entry_date)
        ORDER BY date
    ");
    $stmt->execute([$user['id']]);
    $activity_data = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Analytics fetch error: " . $e->getMessage());
}

$csrf_token = $security->generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="<?php echo $languageManager->getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analizler - Dayflux</title>
    
    <!-- Favicon -->
    <link href="assets/logo.svg" rel="icon">
    
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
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

        .analytics-container {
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        
        .stat-card:hover {
            border-color: var(--accent-color);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(255, 105, 180, 0.2);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #ff69b4, #ff1493);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--accent-color);
            font-family: 'Inter', sans-serif;
        }
        
        .stat-label {
            color: var(--default-color);
            opacity: 0.7;
            font-size: 0.9rem;
        }
        
        .chart-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .chart-card:hover {
            border-color: var(--accent-color);
            box-shadow: 0 10px 30px rgba(255, 105, 180, 0.1);
        }
        
        .chart-title {
            color: var(--heading-color);
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 1rem;
        }
        
        .insight-card {
            background: var(--card-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .insight-card:hover {
            border-color: var(--accent-color);
            box-shadow: 0 10px 30px rgba(255, 105, 180, 0.1);
        }
        
        .insight-title {
            color: var(--accent-color);
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .insight-content {
            color: var(--default-color);
            line-height: 1.6;
        }
        
        .entry-preview {
            background: var(--surface-color);
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
            font-style: italic;
            color: var(--default-color);
            opacity: 0.8;
        }
        
        .mood-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .mood-item:last-child {
            border-bottom: none;
        }
        
        .mood-name {
            color: var(--default-color);
            font-weight: 500;
        }
        
        .mood-count {
            color: var(--accent-color);
            font-weight: 600;
        }
        
        .mood-bar {
            background: var(--surface-color);
            height: 8px;
            border-radius: 4px;
            margin: 0.5rem 0;
            overflow: hidden;
        }
        
        .mood-fill {
            background: linear-gradient(90deg, #ff69b4, #ff1493);
            height: 100%;
            border-radius: 4px;
            transition: width 0.3s ease;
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
            
            .analytics-container {
                padding-bottom: 100px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            .chart-card {
                padding: 1.5rem;
            }
            
            .chart-container {
                height: 250px;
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
    
    <div class="analytics-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h5>Analizler</h5>
                <p>Hoş geldin, <?php echo htmlspecialchars($user['username']); ?>!</p>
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
                        Profil
                    </a>
                    <a href="logout.php" class="profile-action logout-action">
                        <i class="fas fa-sign-out-alt"></i>
                        Çıkış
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
                    <a href="entries.php" class="nav-link">
                        <i class="fas fa-list"></i>
                        Günlüklerim
                    </a>
                </div>
                <div class="nav-item">
                    <a href="ai-chat.php" class="nav-link">
                        <i class="fas fa-robot"></i>
                        AI Sohbet
                    </a>
                </div>
                <div class="nav-item">
                    <a href="analytics.php" class="nav-link active">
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
            <div class="text-center mb-5">
                <h1 class="display-4 fw-bold text-white mb-3">
                    <i class="fas fa-chart-line me-3"></i>
                    Analizler
                </h1>
                <p class="lead text-white-50">Günlük verilerinizi analiz edin ve kişisel gelişiminizi takip edin</p>
            </div>
            
            <?php if ($stats['total_entries'] == 0): ?>
                <div class="empty-state">
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="fas fa-chart-bar" style="font-size: 5rem; color: var(--accent-color); opacity: 0.7;"></i>
                        </div>
                        <h3 class="text-white mb-3">Henüz analiz edilecek veri yok</h3>
                        <p class="text-white-50 mb-4">Günlük yazmaya başladığınızda burada detaylı analizlerinizi görebileceksiniz.</p>
                        <a href="journal.php" class="btn btn-pink btn-lg">
                            <i class="fas fa-plus me-2"></i>İlk Günlüğünü Yaz
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($stats['total_entries']); ?></div>
                        <div class="stat-label">Toplam Günlük</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-font"></i>
                        </div>
                        <div class="stat-number"><?php echo number_format($stats['total_words']); ?></div>
                        <div class="stat-label">Toplam Kelime</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-calculator"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['avg_words']; ?></div>
                        <div class="stat-label">Ortalama Kelime</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="stat-number"><?php echo count($activity_data); ?></div>
                        <div class="stat-label">Aktif Gün (30 gün)</div>
                    </div>
                </div>
                
                <!-- Mood Distribution Chart -->
                <?php if (!empty($mood_data)): ?>
                    <div class="chart-card">
                        <h3 class="chart-title">Ruh Hali Dağılımı</h3>
                        <div class="chart-container">
                            <canvas id="moodChart"></canvas>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Monthly Activity Chart -->
                <?php if (!empty($monthly_data)): ?>
                    <div class="chart-card">
                        <h3 class="chart-title">Aylık Aktivite</h3>
                        <div class="chart-container">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Insights -->
                <div class="row">
                    <div class="col-lg-6">
                        <?php if (!empty($mood_data)): ?>
                            <div class="insight-card">
                                <h4 class="insight-title">
                                    <i class="fas fa-heart me-2"></i>
                                    Ruh Hali Analizi
                                </h4>
                                <div class="insight-content">
                                    <?php 
                                    $total_moods = array_sum(array_column($mood_data, 'count'));
                                    $top_mood = $mood_data[0];
                                    $top_percentage = round(($top_mood['count'] / $total_moods) * 100);
                                    ?>
                                    <p>En sık hissettiğiniz ruh hali <strong><?php echo htmlspecialchars($top_mood['mood']); ?></strong> (%<?php echo $top_percentage; ?>).</p>
                                    
                                    <div class="mt-3">
                                        <?php foreach ($mood_data as $mood): ?>
                                            <?php $percentage = round(($mood['count'] / $total_moods) * 100); ?>
                                            <div class="mood-item">
                                                <span class="mood-name"><?php echo htmlspecialchars($mood['mood']); ?></span>
                                                <span class="mood-count"><?php echo $mood['count']; ?> (%<?php echo $percentage; ?>)</span>
                                            </div>
                                            <div class="mood-bar">
                                                <div class="mood-fill" style="width: <?php echo $percentage; ?>%"></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-lg-6">
                        <?php if (!empty($day_stats)): ?>
                            <div class="insight-card">
                                <h4 class="insight-title">
                                    <i class="fas fa-calendar-week me-2"></i>
                                    En Aktif Günler
                                </h4>
                                <div class="insight-content">
                                    <p>En çok günlük yazdığınız günler:</p>
                                    <ul class="list-unstyled">
                                        <?php foreach (array_slice($day_stats, 0, 3) as $day): ?>
                                            <li class="mb-2">
                                                <i class="fas fa-circle text-pink me-2" style="font-size: 0.5rem;"></i>
                                                <?php echo htmlspecialchars($day['day_name']); ?>: <?php echo $day['count']; ?> günlük
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Entry Records -->
                <div class="row">
                    <?php if ($longest_entry): ?>
                        <div class="col-lg-6">
                            <div class="insight-card">
                                <h4 class="insight-title">
                                    <i class="fas fa-trophy me-2"></i>
                                    En Uzun Günlük
                                </h4>
                                <div class="insight-content">
                                    <p><strong><?php echo $longest_entry['word_count']; ?> kelime</strong> - <?php echo date('d.m.Y', strtotime($longest_entry['entry_date'])); ?></p>
                                    <div class="entry-preview">
                                        "<?php echo htmlspecialchars(substr($longest_entry['entry_text'], 0, 150)); ?>..."
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($shortest_entry): ?>
                        <div class="col-lg-6">
                            <div class="insight-card">
                                <h4 class="insight-title">
                                    <i class="fas fa-feather me-2"></i>
                                    En Kısa Günlük
                                </h4>
                                <div class="insight-content">
                                    <p><strong><?php echo $shortest_entry['word_count']; ?> kelime</strong> - <?php echo date('d.m.Y', strtotime($shortest_entry['entry_date'])); ?></p>
                                    <div class="entry-preview">
                                        "<?php echo htmlspecialchars(substr($shortest_entry['entry_text'], 0, 150)); ?>..."
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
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
        <a href="entries.php" class="nav-item">
            <i class="fas fa-list"></i>
            <span>Günlüklerim</span>
        </a>
        <a href="ai-chat.php" class="nav-item">
            <i class="fas fa-robot"></i>
            <span>AI Sohbet</span>
        </a>
        <a href="analytics.php" class="nav-item active">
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
        
        // Mood Chart
        <?php if (!empty($mood_data)): ?>
        const moodCtx = document.getElementById('moodChart').getContext('2d');
        new Chart(moodCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php echo implode(',', array_map(function($mood) { return '"' . htmlspecialchars($mood['mood']) . '"'; }, $mood_data)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($mood_data, 'count')); ?>],
                    backgroundColor: [
                        '#ff69b4',
                        '#ff1493',
                        '#ffc0cb',
                        '#ffb6c1',
                        '#ffa0b4',
                        '#ff8fa3'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#e0e0e0',
                            padding: 20
                        }
                    }
                }
            }
        });
        <?php endif; ?>
        
        // Monthly Chart
        <?php if (!empty($monthly_data)): ?>
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(function($month) { return '"' . date('M Y', strtotime($month['month'] . '-01')) . '"'; }, $monthly_data)); ?>],
                datasets: [{
                    label: 'Günlük Sayısı',
                    data: [<?php echo implode(',', array_column($monthly_data, 'entries')); ?>],
                    borderColor: '#ff69b4',
                    backgroundColor: 'rgba(255, 105, 180, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        labels: {
                            color: '#e0e0e0'
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            color: '#e0e0e0'
                        },
                        grid: {
                            color: '#333333'
                        }
                    },
                    y: {
                        ticks: {
                            color: '#e0e0e0'
                        },
                        grid: {
                            color: '#333333'
                        }
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
