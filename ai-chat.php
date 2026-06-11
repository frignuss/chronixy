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

$error = '';
$success = '';
$aiResponse = '';

// AJAX isteği kontrolü
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // JSON verilerini oku
    $input = file_get_contents('php://input');
    $jsonData = json_decode($input, true);
    
    // POST veya JSON verilerini kullan
    $action = $_POST['action'] ?? $jsonData['action'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? $jsonData['csrf_token'] ?? '';
    
    error_log("AI Chat Debug - Request method: " . $_SERVER['REQUEST_METHOD']);
    error_log("AI Chat Debug - Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'not set'));
    error_log("AI Chat Debug - Raw input: " . $input);
    error_log("AI Chat Debug - JSON data: " . print_r($jsonData, true));
    error_log("AI Chat Debug - POST data: " . print_r($_POST, true));
    
    if (!$action) {
        echo json_encode(['success' => false, 'error' => 'Geçersiz istek.']);
        exit;
    }
    
    if (!$security->verifyCSRFToken($csrf_token)) {
        echo json_encode(['success' => false, 'error' => 'Geçersiz form gönderimi.']);
        exit;
    }
    
    switch ($action) {
        case 'send_message':
            // Debug logging - POST ve JSON verilerini kontrol et
            error_log("AI Chat Debug - POST data: " . print_r($_POST, true));
            error_log("AI Chat Debug - JSON data: " . print_r($jsonData, true));
            
            $message = trim($_POST['message'] ?? $jsonData['message'] ?? '');
            $conversation_id = $_POST['conversation_id'] ?? $jsonData['conversation_id'] ?? uniqid('chat_');
            
            // Debug logging
            error_log("AI Chat Debug - Message received: '" . $message . "'");
            error_log("AI Chat Debug - Message length: " . strlen($message));
            error_log("AI Chat Debug - Message empty check: " . (empty($message) ? 'TRUE' : 'FALSE'));
            
            if (empty($message)) {
                error_log("AI Chat Debug - Empty message error - POST data: " . print_r($_POST, true));
                echo json_encode(['success' => false, 'error' => 'Mesaj boş olamaz. Lütfen bir mesaj yazın.']);
                exit;
            }
            
            try {
                // Debug logging
                error_log("AI Chat Debug - Starting AI processing for user: " . $user['id']);
                
                // Geçmiş günlükleri getir (bağlam için)
                $stmt = $pdo->prepare("
                    SELECT entry_text, entry_date, mood, ai_analysis 
                    FROM journal_entries 
                    WHERE user_id = ? 
                    ORDER BY entry_date DESC 
                    LIMIT 10
                ");
                $stmt->execute([$user['id']]);
                $recentEntries = $stmt->fetchAll();
                
                error_log("AI Chat Debug - Found " . count($recentEntries) . " recent entries");
                
                // Bağlam oluştur
                $context = "Kullanıcının son günlük girişleri:\n\n";
                foreach ($recentEntries as $entry) {
                    $context .= "Tarih: " . $entry['entry_date'] . "\n";
                    if ($entry['mood']) {
                        $context .= "Ruh Hali: " . $entry['mood'] . "\n";
                    }
                    $context .= "Metin: " . substr($entry['entry_text'], 0, 200) . "...\n\n";
                }
                
                error_log("AI Chat Debug - Context created, length: " . strlen($context));
                
                // AI yanıtı al
                error_log("AI Chat Debug - Calling AI service...");
                $currentLanguage = $languageManager->getCurrentLanguage();
                $aiResult = $aiService->chatAboutJournals($message, $context, $currentLanguage);
                
                error_log("AI Chat Debug - AI result: " . json_encode($aiResult));
                
                if ($aiResult['success']) {
                    $aiResponse = $aiResult['data']['response'] ?? $aiResult['raw_response'];
                    error_log("AI Chat Debug - AI response extracted: " . substr($aiResponse, 0, 100) . "...");
                } else {
                    error_log("AI Chat Debug - AI failed, using fallback");
                    // AI çalışmıyorsa fallback yanıt ver
                    $aiResponse = generateFallbackResponse($message, $recentEntries);
                }
                
                // AI yanıtını kaydetme - sohbetler kaydedilmesin
                
                echo json_encode([
                    'success' => true,
                    'response' => $aiResponse,
                    'conversation_id' => $conversation_id
                ]);
                
                // API kullanımını logla
                $aiService->logAPIUsage('ai_chat', $user['id']);
                
            } catch (PDOException $e) {
                error_log("AI chat error: " . $e->getMessage());
                $debugInfo = '';
                if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                    $debugInfo = ' | Debug: ' . $e->getMessage();
                }
                echo json_encode(['success' => false, 'error' => 'Veritabanı hatası oluştu.' . $debugInfo]);
            } catch (Exception $e) {
                error_log("AI chat general error: " . $e->getMessage());
                $debugInfo = '';
                if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                    $debugInfo = ' | Debug: ' . $e->getMessage();
                }
                echo json_encode(['success' => false, 'error' => 'Genel hata oluştu.' . $debugInfo]);
            }
            exit;
            
        case 'get_conversation':
            $conversation_id = $_POST['conversation_id'] ?? $jsonData['conversation_id'] ?? '';
            
            if (empty($conversation_id)) {
                echo json_encode(['success' => false, 'error' => 'Geçersiz konuşma ID.']);
                exit;
            }
            
            try {
                $stmt = $pdo->prepare("
                    SELECT * FROM ai_conversations 
                    WHERE user_id = ? AND conversation_id = ? 
                    ORDER BY created_at ASC
                ");
                $stmt->execute([$user['id'], $conversation_id]);
                $messages = $stmt->fetchAll();
                
                echo json_encode(['success' => true, 'messages' => $messages]);
            } catch (PDOException $e) {
                error_log("Get conversation error: " . $e->getMessage());
                echo json_encode(['success' => false, 'error' => 'Konuşma getirilemedi.']);
            }
            exit;
    }
}

// Geçmiş konuşmaları getirme - sohbetler kaydedilmesin
$conversations = [];

$csrf_token = $security->generateCSRFToken();

/**
 * AI çalışmadığında fallback yanıt üret
 */
function generateFallbackResponse($message, $recentEntries) {
    global $languageManager;
    $currentLanguage = $languageManager->getCurrentLanguage();
    $messageLower = strtolower($message);
    
    error_log("AI Chat Debug - Generating fallback response for: " . $message);
    
    // Language-specific fallback responses
    if ($currentLanguage === 'tr') {
        // Turkish responses
        if (strpos($messageLower, 'nasıl') !== false || strpos($messageLower, 'how') !== false) {
            return "Günlüklerinize baktığımda, kişisel gelişim yolculuğunuzda ilerleme kaydettiğinizi görebiliyorum. Kendinize zaman ayırmaya devam edin ve pozitif düşünceleri besleyin.";
        }
        
        if (strpos($messageLower, 'duygu') !== false || strpos($messageLower, 'emotion') !== false || strpos($messageLower, 'ruh') !== false) {
            return "Duygularınızı ifade etmek çok değerli. Günlük yazmak duygusal zekanızı geliştirir ve kendinizi daha iyi anlamanızı sağlar.";
        }
        
        if (strpos($messageLower, 'gelişim') !== false || strpos($messageLower, 'growth') !== false || strpos($messageLower, 'geliş') !== false) {
            return "Kişisel gelişim bir yolculuktur. Günlüklerinizde gördüğüm kadarıyla, kendinizi geliştirmeye odaklanıyorsunuz. Bu harika!";
        }
        
        if (strpos($messageLower, 'öneri') !== false || strpos($messageLower, 'suggestion') !== false || strpos($messageLower, 'tavsiye') !== false) {
            return "Size şu önerileri verebilirim:\n• Her gün minnettar olduğunuz 3 şeyi yazın\n• Duygularınızı daha detaylı ifade edin\n• Hedeflerinizi günlüklerinize ekleyin\n• Pozitif deneyimlerinizi kaydedin";
        }
        
        if (strpos($messageLower, 'analiz') !== false || strpos($messageLower, 'analyze') !== false || strpos($messageLower, 'incele') !== false) {
            $entryCount = count($recentEntries);
            if ($entryCount > 0) {
                return "Son günlük girişlerinize baktığımda {$entryCount} giriş görüyorum. Günlük yazma alışkanlığınızı sürdürmeniz harika! Her giriş kişisel gelişiminizde bir adım.";
            } else {
                return "Henüz günlük girişiniz yok. İlk günlük girişinizi yazmaya başlayarak bu yolculuğa adım atabilirsiniz!";
            }
        }
        
        if (strpos($messageLower, 'hafta') !== false || strpos($messageLower, 'week') !== false) {
            return "Bu hafta nasıl geçtiğinizi merak ediyorum! Günlüklerinizde haftalık değerlendirmeler yaparak ilerlemenizi takip edebilirsiniz.";
        }
        
        if (strpos($messageLower, 'hedef') !== false || strpos($messageLower, 'goal') !== false || strpos($messageLower, 'amaç') !== false) {
            return "Hedeflerinizi günlüklerinize yazarak onlara odaklanmanızı sağlayabilirsiniz. Küçük adımlarla büyük değişimler yaratabilirsiniz.";
        }
        
        if (strpos($messageLower, 'stres') !== false || strpos($messageLower, 'stress') !== false || strpos($messageLower, 'kaygı') !== false) {
            return "Stres ve kaygı normal duygulardır. Günlük yazarak bu duygularınızı daha iyi anlayabilir ve yönetebilirsiniz.";
        }
        
        if (strpos($messageLower, 'mutlu') !== false || strpos($messageLower, 'happy') !== false || strpos($messageLower, 'neşe') !== false) {
            return "Mutluluk anlarınızı günlüklerinizde kaydetmek harika! Pozitif deneyimlerinizi hatırlamak size güç verir.";
        }
        
        if (strpos($messageLower, 'alışkanlık') !== false || strpos($messageLower, 'habit') !== false) {
            return "Yeni alışkanlıklar oluşturmak zaman alır. Günlük yazmak da bir alışkanlıktır ve sizi daha bilinçli hale getirir.";
        }
        
        // Genel yanıt - daha kişisel ve yardımcı
        $entryCount = count($recentEntries);
        if ($entryCount > 0) {
            return "Günlükleriniz hakkında konuşmak harika! {$entryCount} günlük girişinizi görüyorum ve kişisel gelişim yolculuğunuzda size yardımcı olmaya çalışıyorum. Daha spesifik sorular sorarsanız size daha iyi yardımcı olabilirim.";
        } else {
            return "Günlükleriniz hakkında konuşmak harika! Henüz günlük girişiniz yok ama bu yolculuğa başlamak için harika bir zaman. İlk günlük girişinizi yazarak başlayabilirsiniz!";
        }
    } elseif ($currentLanguage === 'es') {
        // Spanish responses
        if (strpos($messageLower, 'cómo') !== false || strpos($messageLower, 'how') !== false) {
            return "Al revisar tus diarios, puedo ver que estás progresando en tu viaje de desarrollo personal. Continúa dedicándote tiempo y nutre pensamientos positivos.";
        }
        
        if (strpos($messageLower, 'emoción') !== false || strpos($messageLower, 'emotion') !== false || strpos($messageLower, 'sentimiento') !== false) {
            return "Expresar tus emociones es muy valioso. Escribir un diario desarrolla tu inteligencia emocional y te ayuda a conocerte mejor.";
        }
        
        if (strpos($messageLower, 'desarrollo') !== false || strpos($messageLower, 'growth') !== false || strpos($messageLower, 'crecimiento') !== false) {
            return "El desarrollo personal es un viaje. Por lo que veo en tus diarios, te enfocas en mejorarte a ti mismo. ¡Eso es genial!";
        }
        
        if (strpos($messageLower, 'sugerencia') !== false || strpos($messageLower, 'suggestion') !== false || strpos($messageLower, 'consejo') !== false) {
            return "Puedo darte estas sugerencias:\n• Escribe 3 cosas por las que estés agradecido cada día\n• Expresa tus emociones con más detalle\n• Agrega tus metas a tu diario\n• Registra tus experiencias positivas";
        }
        
        if (strpos($messageLower, 'análisis') !== false || strpos($messageLower, 'analyze') !== false || strpos($messageLower, 'revisar') !== false) {
            $entryCount = count($recentEntries);
            if ($entryCount > 0) {
                return "Al revisar tus últimas entradas de diario, veo {$entryCount} entradas. ¡Es genial que mantengas el hábito de escribir un diario! Cada entrada es un paso en tu desarrollo personal.";
            } else {
                return "Aún no tienes entradas de diario. ¡Puedes comenzar este viaje escribiendo tu primera entrada de diario!";
            }
        }
        
        if (strpos($messageLower, 'semana') !== false || strpos($messageLower, 'week') !== false) {
            return "Me pregunto cómo te ha ido esta semana. Puedes hacer evaluaciones semanales en tu diario para seguir tu progreso.";
        }
        
        if (strpos($messageLower, 'meta') !== false || strpos($messageLower, 'goal') !== false || strpos($messageLower, 'objetivo') !== false) {
            return "Puedes enfocarte en tus metas escribiéndolas en tu diario. Puedes crear grandes cambios con pequeños pasos.";
        }
        
        if (strpos($messageLower, 'estrés') !== false || strpos($messageLower, 'stress') !== false || strpos($messageLower, 'ansiedad') !== false) {
            return "El estrés y la ansiedad son emociones normales. Escribir un diario te ayuda a entender y manejar mejor estas emociones.";
        }
        
        if (strpos($messageLower, 'feliz') !== false || strpos($messageLower, 'happy') !== false || strpos($messageLower, 'alegría') !== false) {
            return "¡Es genial registrar momentos de felicidad en tu diario! Recordar experiencias positivas te da fuerza.";
        }
        
        if (strpos($messageLower, 'hábito') !== false || strpos($messageLower, 'habit') !== false) {
            return "Crear nuevos hábitos toma tiempo. Escribir un diario también es un hábito y te hace más consciente.";
        }
        
        // General response
        $entryCount = count($recentEntries);
        if ($entryCount > 0) {
            return "¡Es genial hablar sobre tus diarios! Veo {$entryCount} entradas de diario y estoy tratando de ayudarte en tu viaje de desarrollo personal. Si haces preguntas más específicas, puedo ayudarte mejor.";
        } else {
            return "¡Es genial hablar sobre tus diarios! Aún no tienes entradas de diario, pero es un momento perfecto para comenzar este viaje. ¡Puedes comenzar escribiendo tu primera entrada de diario!";
        }
    } else {
        // English responses
        if (strpos($messageLower, 'how') !== false) {
            return "Looking at your journals, I can see you're making progress on your personal development journey. Keep taking time for yourself and nurture positive thoughts.";
        }
        
        if (strpos($messageLower, 'emotion') !== false || strpos($messageLower, 'feeling') !== false) {
            return "Expressing your emotions is very valuable. Journaling develops your emotional intelligence and helps you understand yourself better.";
        }
        
        if (strpos($messageLower, 'growth') !== false || strpos($messageLower, 'development') !== false) {
            return "Personal development is a journey. From what I see in your journals, you're focused on improving yourself. That's great!";
        }
        
        if (strpos($messageLower, 'suggestion') !== false || strpos($messageLower, 'advice') !== false) {
            return "I can give you these suggestions:\n• Write 3 things you're grateful for each day\n• Express your emotions in more detail\n• Add your goals to your journal\n• Record your positive experiences";
        }
        
        if (strpos($messageLower, 'analyze') !== false || strpos($messageLower, 'review') !== false) {
            $entryCount = count($recentEntries);
            if ($entryCount > 0) {
                return "Looking at your recent journal entries, I see {$entryCount} entries. It's great that you're maintaining the journaling habit! Each entry is a step in your personal development.";
            } else {
                return "You don't have journal entries yet. You can start this journey by writing your first journal entry!";
            }
        }
        
        if (strpos($messageLower, 'week') !== false) {
            return "I wonder how your week has been going. You can do weekly evaluations in your journal to track your progress.";
        }
        
        if (strpos($messageLower, 'goal') !== false || strpos($messageLower, 'objective') !== false) {
            return "You can focus on your goals by writing them in your journal. You can create big changes with small steps.";
        }
        
        if (strpos($messageLower, 'stress') !== false || strpos($messageLower, 'anxiety') !== false) {
            return "Stress and anxiety are normal emotions. Journaling helps you understand and manage these emotions better.";
        }
        
        if (strpos($messageLower, 'happy') !== false || strpos($messageLower, 'joy') !== false) {
            return "It's great to record moments of happiness in your journal! Remembering positive experiences gives you strength.";
        }
        
        if (strpos($messageLower, 'habit') !== false) {
            return "Creating new habits takes time. Journaling is also a habit and makes you more conscious.";
        }
        
        // General response
        $entryCount = count($recentEntries);
        if ($entryCount > 0) {
            return "It's great to talk about your journals! I see {$entryCount} journal entries and I'm trying to help you on your personal development journey. If you ask more specific questions, I can help you better.";
        } else {
            return "It's great to talk about your journals! You don't have journal entries yet, but it's a perfect time to start this journey. You can start by writing your first journal entry!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo $languageManager->getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Sohbet - Dayflux</title>
    
    <!-- SEO Meta Tags -->
    <meta name="title" content="AI Sohbet - Dayflux | Günlük Analizi" />
    <meta name="description" content="AI ile günlükleriniz hakkında sohbet edin ve kişisel gelişim önerileri alın." />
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
    
    <!-- Custom Chat CSS -->
    <style>
        :root {
            --chat-bg: var(--gradient-background);
            --chat-card: var(--card-color);
            --chat-border: var(--border-color);
            --chat-text: var(--heading-color);
            --chat-accent: var(--accent-color);
            --chat-surface: var(--surface-color);
            --chat-shadow: var(--shadow-color);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-primary);
            background: var(--chat-bg);
            color: var(--chat-text);
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }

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

        .chat-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-top: 60px;
            position: relative;
        }
        
        /* Sidebar */
        .sidebar {
            background: var(--chat-card);
            border-right: 1px solid var(--chat-border);
            min-height: calc(100vh - 60px);
            position: fixed;
            width: 280px;
            left: 0;
            top: 60px;
            z-index: 100;
            backdrop-filter: blur(20px);
            border-radius: 0 20px 20px 0;
            box-shadow: 0 10px 30px var(--chat-shadow);
        }
        
        .sidebar-header {
            padding: 1.5rem 1rem 1rem;
            border-bottom: 1px solid var(--chat-border);
        }

        .sidebar-header h5 {
            color: var(--chat-text);
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .sidebar-header p {
            color: var(--chat-text);
            opacity: 0.7;
            margin: 0;
            font-size: 0.9rem;
        }

        /* Clean User Profile Section */
        .user-profile-section {
            padding: 1rem;
            border-bottom: 1px solid var(--chat-border);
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
            color: var(--chat-text);
            font-weight: 600;
            margin: 0;
            font-size: 0.95rem;
        }

        .user-status {
            color: var(--chat-text);
            opacity: 0.6;
            margin: 0;
            font-size: 0.8rem;
        }

        .profile-actions {
            display: flex;
            gap: 0.5rem;
        }

        .profile-action {
            color: var(--chat-text);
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
            color: var(--chat-accent);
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
            margin: 0 1rem;
        }
        
        .nav-item {
            margin-bottom: 0.5rem;
        }
        
        .nav-link {
            color: var(--chat-text);
            padding: 0.75rem 1.5rem;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.3s ease;
            border-radius: 0 25px 25px 0;
            margin-right: 1rem;
        }
        
        .nav-link:hover,
        .nav-link.active {
            background: var(--gradient-primary);
            color: var(--heading-color);
            box-shadow: 0 4px 15px var(--chat-shadow);
        }
        
        .conversation-sidebar {
            padding: 1rem;
            overflow-y: auto;
            flex: 1;
        }
        
        .conversation-item {
            background: var(--chat-surface);
            border: 1px solid var(--chat-border);
            border-radius: 15px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .conversation-item:hover {
            border-color: var(--chat-accent);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px var(--chat-shadow);
        }
        
        .conversation-item.active {
            background: rgba(255, 107, 179, 0.1);
            border-color: var(--chat-accent);
            box-shadow: 0 5px 15px var(--chat-shadow);
        }
        
        .conversation-title {
            font-weight: 600;
            color: var(--chat-text);
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
        }
        
        .conversation-meta {
            font-size: 0.75rem;
            color: var(--chat-text);
            opacity: 0.8;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 0;
            height: calc(100vh - 60px);
            display: flex;
            flex-direction: column;
        }
        
        /* Mobile-First Layout */
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 60px);
            position: relative;
            margin-left: 0;
        }

        /* Mobile Chat Layout */
        @media (max-width: 768px) {
            .chat-main {
                height: calc(100vh - 60px);
                padding-top: 0;
                margin-left: 0;
            }
        }
        

        .chat-header {
            background: var(--chat-card);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--chat-border);
            padding: 1rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .chat-messages-container {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            background: var(--gradient-card);
            -webkit-overflow-scrolling: touch;
        }

        .chat-input-area {
            background: var(--chat-card);
            backdrop-filter: blur(20px);
            border-top: 1px solid var(--chat-border);
            padding: 1rem;
            position: sticky;
            bottom: 0;
            z-index: 200;
        }
        
        /* Message Styling */
        .message {
            display: flex;
            margin-bottom: 0.5rem;
            animation: fadeInUp 0.3s ease;
        }
        
        .message.user {
            justify-content: flex-end;
        }

        .message.ai {
            justify-content: flex-start;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message-content {
            max-width: 80%;
            padding: 1rem 1.25rem;
            border-radius: 20px;
            position: relative;
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }
        
        .message.user .message-content {
            background: var(--gradient-primary);
            color: var(--heading-color);
            border-bottom-right-radius: 5px;
            box-shadow: 0 4px 15px var(--chat-shadow);
        }
        
        .message.ai .message-content {
            background: var(--chat-surface);
            border: 1px solid var(--chat-border);
            color: var(--chat-text);
            border-bottom-left-radius: 5px;
        }

        .message-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 0.75rem;
            flex-shrink: 0;
        }

        .message.user .message-avatar {
            background: var(--gradient-primary);
            order: 2;
        }

        .message.ai .message-avatar {
            background: var(--chat-surface);
            border: 2px solid var(--chat-accent);
            color: var(--chat-accent);
        }
        
        /* Input Area */
        .chat-input-form {
            display: flex;
            gap: 0.75rem;
            align-items: flex-end;
            max-width: 100%;
        }
        
        .chat-input-form textarea {
            flex: 1;
            background: var(--chat-surface);
            border: 1px solid var(--chat-border);
            border-radius: 25px;
            padding: 0.875rem 1.25rem;
            color: var(--chat-text);
            resize: none;
            min-height: 50px;
            max-height: 120px;
            font-size: 16px;
            line-height: 1.4;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .chat-input-form textarea:focus {
            outline: none;
            border-color: var(--chat-accent);
            box-shadow: 0 0 0 3px rgba(255, 107, 179, 0.2);
            background: var(--chat-card);
        }

        .chat-input-form textarea::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .send-btn {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border: none;
            border-radius: 50%;
            color: var(--heading-color);
            font-size: 1.1rem;
            cursor: pointer;
            transition: var(--transition-normal);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 15px var(--chat-shadow);
        }

        .send-btn:hover:not(:disabled) {
            transform: scale(1.05);
            box-shadow: 0 6px 20px var(--shadow-glow);
        }

        .send-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Premium Quick Questions Design */
        .premium-quick-questions {
            background: linear-gradient(135deg, rgba(255, 107, 179, 0.1) 0%, rgba(255, 107, 179, 0.05) 100%);
            border-bottom: 1px solid var(--chat-border);
            padding: 1.5rem 1rem;
            margin-bottom: 1rem;
            position: sticky;
            top: 0;
            z-index: 150;
            backdrop-filter: blur(20px);
        }
        
        .quick-questions-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .quick-questions-header h5 {
            color: var(--chat-text);
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .quick-questions-header h5 i {
            color: var(--chat-accent);
            margin-right: 0.5rem;
        }
        
        .quick-questions-header p {
            color: var(--chat-text);
            opacity: 0.7;
            font-size: 0.9rem;
            margin: 0;
        }
        
        .quick-questions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .quick-question-card {
            background: var(--chat-card);
            border: 1px solid var(--chat-border);
            border-radius: 20px;
            padding: 1.25rem;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            gap: 1rem;
            min-height: 80px;
        }
        
        .quick-question-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-primary);
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: 1;
        }
        
        .quick-question-card:hover::before {
            opacity: 0.1;
        }
        
        .quick-question-card:hover {
            transform: translateY(-4px) scale(1.02);
            border-color: var(--chat-accent);
            box-shadow: 0 10px 30px rgba(255, 107, 179, 0.3);
        }
        
        .question-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--heading-color);
            font-size: 1.2rem;
            flex-shrink: 0;
            position: relative;
            z-index: 2;
        }
        
        .question-text {
            flex: 1;
            position: relative;
            z-index: 2;
        }
        
        .question-title {
            display: block;
            color: var(--chat-text);
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 0.25rem;
            line-height: 1.3;
        }
        
        .question-subtitle {
            display: block;
            color: var(--chat-text);
            opacity: 0.7;
            font-size: 0.85rem;
            font-weight: 400;
        }
        
        .quick-question-card:hover .question-title {
            color: var(--chat-text);
        }
        
        .quick-question-card:hover .question-subtitle {
            opacity: 0.9;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .chat-container {
                padding-top: 60px;
                padding-bottom: 0;
            }

            .sidebar {
                position: fixed;
                top: 60px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 60px);
                z-index: 1000;
                background: var(--chat-card);
                transition: left 0.3s ease;
                overflow-y: auto;
            }
            
            .sidebar.open {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
                height: calc(100vh - 60px);
                padding: 0;
            }

            .chat-main {
                height: calc(100vh - 60px);
                display: flex;
                flex-direction: column;
                margin-top: 0;
                padding-top: 0;
            }

            /* Mobile Profile Section */
            .user-profile-section {
                padding: 0.75rem;
            }

            .user-profile {
                margin-bottom: 0.5rem;
            }

            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }

            .user-name {
                font-size: 0.9rem;
            }

            .user-status {
                font-size: 0.75rem;
            }

            .profile-actions {
                gap: 0.25rem;
            }

            .profile-action {
                padding: 0.3rem 0.5rem;
                font-size: 0.75rem;
            }

            /* Premium Quick Questions - Mobile */
            .premium-quick-questions {
                padding: 0.5rem 0.75rem;
                margin-bottom: 0.25rem;
                position: sticky;
                top: 0;
                z-index: 150;
            }
            
            .quick-questions-header {
                margin-bottom: 0.5rem;
            }
            
            .quick-questions-header h5 {
                font-size: 0.9rem;
                margin-bottom: 0.15rem;
            }
            
            .quick-questions-header p {
                font-size: 0.7rem;
            }
            
            .quick-questions-grid {
                display: flex;
                gap: 0.4rem;
                overflow-x: auto;
                padding-bottom: 0.25rem;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }
            
            .quick-questions-grid::-webkit-scrollbar {
                display: none;
            }
            
            .quick-question-card {
                flex: 0 0 200px;
                min-width: 200px;
                padding: 0.6rem;
                min-height: 50px;
                gap: 0.5rem;
            }
            
            .question-icon {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
            }
            
            .question-title {
                font-size: 0.8rem;
            }
            
            .question-subtitle {
                font-size: 0.65rem;
            }

            /* Chat Messages Container - Adjusted for quick questions */
            .chat-messages-container {
                flex: 1;
                padding: 0.25rem;
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
                background: var(--gradient-card);
                margin-top: 0;
                padding-top: 0.5rem;
            }

            .message {
                margin-bottom: 0.25rem;
            }

            .message-content {
                max-width: 85%;
                padding: 0.5rem 0.75rem;
                font-size: 0.9rem;
            }

            .message-avatar {
                width: 32px;
                height: 32px;
                margin: 0 0.25rem;
            }

            /* Chat Input Area - Fixed positioning */
            .chat-input-area {
                padding: 0.5rem;
                background: var(--chat-card);
                backdrop-filter: blur(20px);
                border-top: 1px solid var(--chat-border);
                position: sticky;
                bottom: 0;
                z-index: 200;
                margin-top: auto;
            }

            .chat-input-form textarea {
                min-height: 40px;
                padding: 0.5rem 0.75rem;
                font-size: 16px;
            }

            .send-btn {
                width: 40px;
                height: 40px;
                font-size: 0.9rem;
            }

            .welcome-message {
                padding: 0.5rem 0.25rem;
            }

            .welcome-message i {
                font-size: 2rem;
                margin-bottom: 0.5rem;
            }

            .welcome-message h4 {
                font-size: 1rem;
                margin-bottom: 0.5rem;
            }

            .welcome-message p {
                font-size: 0.8rem;
                margin-bottom: 1rem;
            }

            /* Prevent zoom on input focus */
            input, textarea, select {
                font-size: 16px !important;
            }
        }

        @media (max-width: 480px) {
            .chat-container {
                padding-top: 60px;
                padding-bottom: 0;
            }

            .chat-main {
                height: calc(100vh - 60px);
                margin-top: 0;
                padding-top: 0;
            }

            /* Premium Quick Questions - Small Mobile */
            .premium-quick-questions {
                padding: 0.4rem 0.5rem;
                margin-bottom: 0.15rem;
            }
            
            .quick-questions-header {
                margin-bottom: 0.4rem;
            }
            
            .quick-questions-header h5 {
                font-size: 0.8rem;
                margin-bottom: 0.1rem;
            }
            
            .quick-questions-header p {
                font-size: 0.65rem;
            }
            
            .quick-questions-grid {
                display: flex;
                gap: 0.3rem;
                overflow-x: auto;
                padding-bottom: 0.2rem;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }
            
            .quick-questions-grid::-webkit-scrollbar {
                display: none;
            }
            
            .quick-question-card {
                flex: 0 0 180px;
                min-width: 180px;
                padding: 0.5rem;
                min-height: 45px;
                gap: 0.4rem;
            }
            
            .question-icon {
                width: 30px;
                height: 30px;
                font-size: 0.8rem;
            }
            
            .question-title {
                font-size: 0.75rem;
            }
            
            .question-subtitle {
                font-size: 0.6rem;
            }

            /* Chat Messages Container */
            .chat-messages-container {
                padding: 0.1rem;
                margin-top: 0;
                padding-top: 0.25rem;
            }

            .message {
                margin-bottom: 0.15rem;
            }

            .message-content {
                max-width: 90%;
                padding: 0.4rem 0.6rem;
                font-size: 0.8rem;
            }

            .message-avatar {
                width: 28px;
                height: 28px;
                margin: 0 0.15rem;
            }

            /* Chat Input Area - Fixed positioning */
            .chat-input-area {
                padding: 0.25rem;
                background: var(--chat-card);
                backdrop-filter: blur(20px);
                border-top: 1px solid var(--chat-border);
                position: sticky;
                bottom: 0;
                z-index: 200;
                margin-top: auto;
            }

            .chat-input-form textarea {
                min-height: 35px;
                padding: 0.4rem 0.6rem;
                font-size: 16px;
            }

            .send-btn {
                width: 35px;
                height: 35px;
                font-size: 0.8rem;
            }

            .welcome-message {
                padding: 0.25rem 0.1rem;
            }

            .welcome-message i {
                font-size: 1.5rem;
                margin-bottom: 0.25rem;
            }

            .welcome-message h4 {
                font-size: 0.9rem;
                margin-bottom: 0.25rem;
            }

            .welcome-message p {
                font-size: 0.7rem;
                margin-bottom: 0.5rem;
            }
        }

        /* Typing Indicator */
        .typing-indicator {
            display: none;
            padding: 1rem;
            color: var(--chat-text);
            font-style: italic;
            text-align: center;
            animation: pulse 1.5s ease-in-out infinite;
        }

        .typing-indicator.show {
            display: block;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.6; }
            50% { opacity: 1; }
        }

        /* Welcome Message */
        .welcome-message {
            text-align: center;
            padding: 1rem 0.5rem;
            color: var(--chat-text);
        }

        .welcome-message i {
            font-size: 3rem;
            color: var(--chat-accent);
            margin-bottom: 1rem;
        }

        .welcome-message h4 {
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .welcome-message p {
            opacity: 0.8;
            margin-bottom: 2rem;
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
    
    <div class="chat-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h5>AI Sohbet</h5>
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
                    <a href="ai-chat.php" class="nav-link active">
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
            
            <!-- Conversation History - Disabled -->
            <div class="conversation-sidebar">
                <div class="text-center py-3">
                    <i class="fas fa-comments fa-2x text-white mb-2" style="opacity: 0.7;"></i>
                    <p class="text-white small mb-0" style="opacity: 0.8;">Sohbetler kaydedilmiyor</p>
                </div>
            </div>
        </div>
        
        <!-- Main Content Area -->
        <div class="main-content">
            <!-- Main Chat Area -->
            <div class="chat-main">
                
                <!-- Premium Quick Questions Section -->
                <div class="premium-quick-questions">
                    <div class="quick-questions-header">
                        <h5><i class="fas fa-lightbulb"></i> Hızlı Sorular</h5>
                        <p>Size özel hazırlanmış sorular</p>
                    </div>
                    <div class="quick-questions-grid">
                        <div class="quick-question-card" onclick="askQuestion('Bu hafta nasıl geçiyor?')">
                            <div class="question-icon">
                                <i class="fas fa-calendar-week"></i>
                            </div>
                            <div class="question-text">
                                <span class="question-title">Bu hafta nasıl geçiyor?</span>
                                <span class="question-subtitle">Haftalık değerlendirme</span>
                            </div>
                        </div>
                        
                        <div class="quick-question-card" onclick="askQuestion('Hangi konularda gelişmem gerekiyor?')">
                            <div class="question-icon">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="question-text">
                                <span class="question-title">Gelişim alanlarım</span>
                                <span class="question-subtitle">Kişisel analiz</span>
                            </div>
                        </div>
                        
                        <div class="quick-question-card" onclick="askQuestion('Ruh halimdeki değişimleri analiz et')">
                            <div class="question-icon">
                                <i class="fas fa-heart"></i>
                            </div>
                            <div class="question-text">
                                <span class="question-title">Ruh hali analizi</span>
                                <span class="question-subtitle">Duygusal durum</span>
                            </div>
                        </div>
                        
                        <div class="quick-question-card" onclick="askQuestion('Bana özel öneriler ver')">
                            <div class="question-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="question-text">
                                <span class="question-title">Kişisel öneriler</span>
                                <span class="question-subtitle">Özel tavsiyeler</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="chat-messages-container" id="chatMessages">
                    <div class="welcome-message">
                        <i class="fas fa-robot"></i>
                        <h4>AI Asistan ile sohbet başlayın!</h4>
                        <p>Günlükleriniz hakkında sorular sorun veya yukarıdaki hızlı sorulardan birini seçin.</p>
                    </div>
                </div>
                
                <!-- Typing Indicator -->
                <div class="typing-indicator" id="typingIndicator">
                    <i class="fas fa-robot me-2"></i>
                    AI düşünüyor...
                </div>
                
                <!-- Chat Input -->
                <div class="chat-input-area">
                    <form id="chatForm" class="chat-input-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="action" value="send_message">
                        <input type="hidden" name="conversation_id" value="" id="conversationId">
                        
                        <textarea name="message" id="messageInput" placeholder="Günlükleriniz hakkında bir soru sorun..." rows="1"></textarea>
                        <button type="submit" class="send-btn" id="sendButton">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        let currentConversationId = '';
        
        // Initialize chat
        document.addEventListener('DOMContentLoaded', () => {
            const saved = localStorage.getItem('currentConversationId');
            if (saved) {
                currentConversationId = saved;
                document.getElementById('conversationId').value = currentConversationId;
                loadConversation(currentConversationId);
            }
        });
        
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('open');
        });
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');
            
            if (window.innerWidth <= 768 && 
                sidebar.classList.contains('open') && 
                !sidebar.contains(e.target) && 
                !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
        
        // Auto-resize textarea
        const messageInput = document.getElementById('messageInput');
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            const maxHeight = window.innerWidth <= 768 ? 100 : 150;
            this.style.height = Math.min(this.scrollHeight, maxHeight) + 'px';
        });
        
        // Focus message input on mobile when keyboard appears
        if (window.innerWidth <= 768) {
            messageInput.addEventListener('focus', function() {
                setTimeout(() => {
                    this.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 300);
            });
        }
        
        // Send message on Enter (but allow Shift+Enter for new line)
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                document.getElementById('chatForm').dispatchEvent(new Event('submit'));
            }
        });
        
        // Send message
        document.getElementById('chatForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const message = messageInput.value.trim();
            console.log('AI Chat Debug - Message to send:', message);
            console.log('AI Chat Debug - Message length:', message.length);
            
            if (!message) {
                console.log('AI Chat Debug - Empty message prevented');
                return;
            }
            
            // Add user message to chat
            addMessage('user', message);
            
            // Clear input
            messageInput.value = '';
            messageInput.style.height = 'auto';
            
            // Show typing indicator
            showTypingIndicator();
            
            // Disable send button
            const sendButton = document.getElementById('sendButton');
            sendButton.disabled = true;
            sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            // Send to server - Try both FormData and JSON approaches
            const formData = new FormData(this);
            
            // Debug logging
            console.log('AI Chat Debug - FormData contents:');
            for (let [key, value] of formData.entries()) {
                console.log(key + ': ' + value);
            }
            
            // Alternative JSON approach
            const jsonData = {
                csrf_token: document.querySelector('input[name="csrf_token"]').value,
                action: 'send_message',
                message: message,
                conversation_id: currentConversationId || ''
            };
            
            console.log('AI Chat Debug - JSON data:', jsonData);
            
            fetch('ai-chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(jsonData)
            })
            .then(response => response.json())
            .then(data => {
                hideTypingIndicator();
                
                console.log('AI Chat Response:', data);
                
                if (data.success) {
                    addMessage('ai', data.response);
                    currentConversationId = data.conversation_id;
                    document.getElementById('conversationId').value = currentConversationId;
                    try { localStorage.setItem('currentConversationId', currentConversationId); } catch(e) {}
                } else {
                    console.error('AI Chat Error:', data.error);
                    addMessage('ai', 'Üzgünüm, bir hata oluştu: ' + (data.error || 'Bilinmeyen hata'));
                }
            })
            .catch(error => {
                hideTypingIndicator();
                console.error('Error:', error);
                
                // Fallback yanıt göster
                addMessage('ai', 'Şu anda AI servisimiz geçici olarak kullanılamıyor. Size şu genel önerileri verebilirim:\n\n• Günlük yazma alışkanlığınızı sürdürün\n• Duygularınızı daha detaylı ifade edin\n• Pozitif deneyimlerinizi kaydedin\n• Hedeflerinizi günlüklerinize ekleyin\n\nTekrar denemek için lütfen sayfayı yenileyin.');
            })
            .finally(() => {
                // Re-enable send button
                sendButton.disabled = false;
                sendButton.innerHTML = '<i class="fas fa-paper-plane"></i>';
            });
        });
        
        // Add message to chat
        function addMessage(type, content) {
            const chatMessages = document.getElementById('chatMessages');
            
            // Remove welcome message if exists
            const welcomeMessage = chatMessages.querySelector('.welcome-message');
            if (welcomeMessage) {
                welcomeMessage.remove();
            }
            
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${type}`;
            
            const avatar = document.createElement('div');
            avatar.className = 'message-avatar';
            avatar.innerHTML = type === 'user' ? '<i class="fas fa-user"></i>' : '<i class="fas fa-robot"></i>';
            
            const messageContent = document.createElement('div');
            messageContent.className = 'message-content';
            messageContent.innerHTML = renderLightMarkdown(content);
            
            messageDiv.appendChild(avatar);
            messageDiv.appendChild(messageContent);
            
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Lightweight Markdown renderer: supports #, ## headings and * bullets
        function renderLightMarkdown(text) {
            // Escape HTML first
            const escaped = text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            const lines = escaped.split(/\n/);
            const out = [];
            let inList = false;
            for (let i = 0; i < lines.length; i++) {
                let line = lines[i];
                if (/^\s*#\s+/.test(line)) {
                    if (inList) { out.push('</ul>'); inList = false; }
                    out.push('<h1>' + line.replace(/^\s*#\s+/, '') + '</h1>');
                } else if (/^\s*##\s+/.test(line)) {
                    if (inList) { out.push('</ul>'); inList = false; }
                    out.push('<h2>' + line.replace(/^\s*##\s+/, '') + '</h2>');
                } else if (/^\s*\*\s+/.test(line)) {
                    if (!inList) { out.push('<ul>'); inList = true; }
                    out.push('<li>' + line.replace(/^\s*\*\s+/, '') + '</li>');
                } else if (line.trim() === '') {
                    if (inList) { out.push('</ul>'); inList = false; }
                    // blank line -> paragraph break
                    out.push('');
                } else {
                    if (inList) { out.push('</ul>'); inList = false; }
                    out.push('<p>' + line + '</p>');
                }
            }
            if (inList) { out.push('</ul>'); }
            // Join and normalize extra paragraph breaks
            return out.join('\n').replace(/(\n){2,}/g, '\n');
        }
        
        // Show typing indicator
        function showTypingIndicator() {
            document.getElementById('typingIndicator').classList.add('show');
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        // Hide typing indicator
        function hideTypingIndicator() {
            document.getElementById('typingIndicator').classList.remove('show');
        }
        
        // Ask quick question
        function askQuestion(question) {
            // Set message directly
            messageInput.value = question;
            
            // Auto-resize textarea
            messageInput.style.height = 'auto';
            const maxHeight = window.innerWidth <= 768 ? 100 : 150;
            messageInput.style.height = Math.min(messageInput.scrollHeight, maxHeight) + 'px';
            
            // Manually trigger the form submission logic
            const message = messageInput.value.trim();
            console.log('AI Chat Debug - Quick question message:', message);
            console.log('AI Chat Debug - Quick question length:', message.length);
            
            if (!message) {
                console.log('AI Chat Debug - Empty quick question prevented');
                return;
            }
            
            // Add user message to chat
            addMessage('user', message);
            
            // Clear input
            messageInput.value = '';
            messageInput.style.height = 'auto';
            
            // Show typing indicator
            showTypingIndicator();
            
            // Disable send button
            const sendButton = document.getElementById('sendButton');
            sendButton.disabled = true;
            sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            // Send to server
            const jsonData = {
                csrf_token: document.querySelector('input[name="csrf_token"]').value,
                action: 'send_message',
                message: message,
                conversation_id: currentConversationId || ''
            };
            
            // Debug logging
            console.log('AI Chat Debug - Quick Question JSON data:', jsonData);
            
            fetch('ai-chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(jsonData)
            })
            .then(response => response.json())
            .then(data => {
                hideTypingIndicator();
                
                console.log('AI Chat Response:', data);
                
                if (data.success) {
                    addMessage('ai', data.response);
                    currentConversationId = data.conversation_id;
                    document.getElementById('conversationId').value = currentConversationId;
                    try { localStorage.setItem('currentConversationId', currentConversationId); } catch(e) {}
                } else {
                    console.error('AI Chat Error:', data.error);
                    addMessage('ai', 'Üzgünüm, bir hata oluştu: ' + (data.error || 'Bilinmeyen hata'));
                }
            })
            .catch(error => {
                hideTypingIndicator();
                console.error('Error:', error);
                
                // Fallback yanıt göster
                addMessage('ai', 'Şu anda AI servisimiz geçici olarak kullanılamıyor. Size şu genel önerileri verebilirim:\n\n• Günlük yazma alışkanlığınızı sürdürün\n• Duygularınızı daha detaylı ifade edin\n• Pozitif deneyimlerinizi kaydedin\n• Hedeflerinizi günlüklerinize ekleyin\n\nTekrar denemek için lütfen sayfayı yenileyin.');
            })
            .finally(() => {
                // Re-enable send button
                sendButton.disabled = false;
                sendButton.innerHTML = '<i class="fas fa-paper-plane"></i>';
            });
            
            // Close sidebar on mobile after asking question
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.remove('open');
            }
        }
        
        // Start new conversation
        function startNewConversation() {
            currentConversationId = '';
            document.getElementById('conversationId').value = '';
            try { localStorage.removeItem('currentConversationId'); } catch(e) {}
            
            // Clear chat messages
            document.getElementById('chatMessages').innerHTML = `
                <div class="welcome-message">
                    <i class="fas fa-robot"></i>
                    <h4>Yeni konuşma başladı!</h4>
                    <p>AI Asistan ile sohbet başlayın.</p>
                </div>
            `;
            
            // Update active conversation in sidebar
            document.querySelectorAll('.conversation-item').forEach(item => {
                item.classList.remove('active');
            });
        }
        
        // Load conversation
        function loadConversation(conversationId) {
            currentConversationId = conversationId;
            document.getElementById('conversationId').value = conversationId;
            try { localStorage.setItem('currentConversationId', currentConversationId); } catch(e) {}
            
            // Update active conversation in sidebar
            document.querySelectorAll('.conversation-item').forEach(item => item.classList.remove('active'));
            const activeEl = document.querySelector(`.conversation-item[data-conv-id="${conversationId}"]`);
            if (activeEl) activeEl.classList.add('active');
            
            // Fetch conversation messages
            const jsonData = {
                action: 'get_conversation',
                conversation_id: conversationId,
                csrf_token: document.querySelector('input[name="csrf_token"]').value
            };
            
            fetch('ai-chat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(jsonData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Clear current messages
                    document.getElementById('chatMessages').innerHTML = '';
                    
                    // Add messages from conversation
                    data.messages.forEach(message => {
                        addMessage(message.message_type, message.message_content);
                    });
                    
                    // Scroll to bottom
                    const chatMessages = document.getElementById('chatMessages');
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                } else {
                    console.error('Error loading conversation:', data.error);
                    alert('Konuşma yüklenirken hata oluştu: ' + (data.error || 'Bilinmeyen hata'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Konuşma yüklenirken hata oluştu. Lütfen tekrar deneyin.');
            });
        }

        // Clear chat view without deleting history
        function clearChatView() {
            try { localStorage.removeItem('currentConversationId'); } catch(e) {}
            currentConversationId = '';
            document.getElementById('conversationId').value = '';
            document.getElementById('chatMessages').innerHTML = `
                <div class="welcome-message">
                    <i class="fas fa-robot"></i>
                    <h4>Sohbet temizlendi</h4>
                    <p>Yeni bir mesaj yazarak devam edebilirsiniz.</p>
                </div>
            `;
            // Remove active highlight
            document.querySelectorAll('.conversation-item').forEach(item => item.classList.remove('active'));
        }
    </script>
</body>
</html>

