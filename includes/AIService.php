<?php
/**
 * Chronixy AI Service
 * OpenRouter API ile AI entegrasyonu
 */

class AIService {
    private $apiKey;
    private $model;
    private $baseUrl = 'https://openrouter.ai/api/v1';
    
    public function __construct() {
        $this->apiKey = OPENROUTER_API_KEY;
        $this->model = OPENROUTER_MODEL;
    }
    
    /**
     * Günlük analizi yap
     */
    public function analyzeJournalEntry($text, $language = null) {
        global $languageManager;
        $language = $language ?? $languageManager->getCurrentLanguage();
        $prompt = $this->buildAnalysisPrompt($text, $language);
        return $this->makeAPICall($prompt);
    }
    
    /**
     * Fotoğraf metnini analiz et
     */
    public function analyzePhotoText($text, $language = null) {
        global $languageManager;
        $language = $language ?? $languageManager->getCurrentLanguage();
        $prompt = $this->buildPhotoAnalysisPrompt($text, $language);
        return $this->makeAPICall($prompt);
    }
    
    /**
     * Günlük sohbeti için yanıt üret
     */
    public function chatAboutJournals($question, $journalContext, $language = null) {
        global $languageManager;
        $language = $language ?? $languageManager->getCurrentLanguage();
        $prompt = $this->buildChatPrompt($question, $journalContext, $language);
        return $this->makeAPICall($prompt);
    }
    
    /**
     * Günlük önerileri üret
     */
    public function generateJournalSuggestions($userHistory, $language = null) {
        global $languageManager;
        $language = $language ?? $languageManager->getCurrentLanguage();
        $prompt = $this->buildSuggestionsPrompt($userHistory, $language);
        return $this->makeAPICall($prompt);
    }
    
    /**
     * Duygu analizi yap
     */
    public function analyzeEmotions($text, $language = null) {
        global $languageManager;
        $language = $language ?? $languageManager->getCurrentLanguage();
        $prompt = $this->buildEmotionAnalysisPrompt($text, $language);
        return $this->makeAPICall($prompt);
    }
    
    /**
     * Analiz prompt'u oluştur
     */
    private function buildAnalysisPrompt($text, $language) {
        if ($language === 'tr') {
            return "Sen bir uzman psikolog ve kişisel gelişim koçusun. Aşağıdaki günlük girişini analiz et ve şu konularda değerlendirme yap:

Günlük Metni: \"$text\"

Lütfen aşağıdaki formatta JSON yanıtı ver:

{
  \"emotions\": [\"duygu1\", \"duygu2\", \"duygu3\"],
  \"mood_score\": 1-10,
  \"key_themes\": [\"tema1\", \"tema2\", \"tema3\"],
  \"insights\": \"Derinlemesine analiz ve öngörüler\",
  \"suggestions\": [\"öneri1\", \"öneri2\", \"öneri3\"],
  \"positive_aspects\": [\"pozitif1\", \"pozitif2\"],
  \"growth_areas\": [\"gelişim1\", \"gelişim2\"]
}

Analizini Türkçe yap ve kullanıcıya yardımcı olacak şekilde yapıcı öneriler sun.";
        } elseif ($language === 'es') {
            return "Eres un psicólogo experto y coach de desarrollo personal. Analiza la siguiente entrada de diario y proporciona evaluación en:

Texto del Diario: \"$text\"

Por favor responde en el siguiente formato JSON:

{
  \"emotions\": [\"emoción1\", \"emoción2\", \"emoción3\"],
  \"mood_score\": 1-10,
  \"key_themes\": [\"tema1\", \"tema2\", \"tema3\"],
  \"insights\": \"Análisis profundo y perspectivas\",
  \"suggestions\": [\"sugerencia1\", \"sugerencia2\", \"sugerencia3\"],
  \"positive_aspects\": [\"aspecto_positivo1\", \"aspecto_positivo2\"],
  \"growth_areas\": [\"área_crecimiento1\", \"área_crecimiento2\"]
}

Realiza el análisis en español y proporciona sugerencias constructivas que ayuden al usuario.";
        } else {
            return "You are an expert psychologist and personal development coach. Analyze the following journal entry and provide evaluation on:

Journal Text: \"$text\"

Please respond in the following JSON format:

{
  \"emotions\": [\"emotion1\", \"emotion2\", \"emotion3\"],
  \"mood_score\": 1-10,
  \"key_themes\": [\"theme1\", \"theme2\", \"theme3\"],
  \"insights\": \"In-depth analysis and insights\",
  \"suggestions\": [\"suggestion1\", \"suggestion2\", \"suggestion3\"],
  \"positive_aspects\": [\"positive1\", \"positive2\"],
  \"growth_areas\": [\"growth1\", \"growth2\"]
}

Provide constructive suggestions that will help the user.";
        }
    }
    
    /**
     * Fotoğraf analizi prompt'u oluştur
     */
    private function buildPhotoAnalysisPrompt($text, $language) {
        if ($language === 'tr') {
            return "Sen bir uzman analistsin. Aşağıdaki fotoğraftan çıkarılan metni analiz et ve günlük girişi olarak değerlendir:

Fotoğraf Metni: \"$text\"

Bu metni günlük girişi olarak analiz et ve şu formatta JSON yanıtı ver:

{
  \"is_journal_entry\": true/false,
  \"confidence\": 0-100,
  \"suggested_improvements\": [\"iyileştirme1\", \"iyileştirme2\"],
  \"extracted_date\": \"YYYY-MM-DD\" (eğer varsa),
  \"extracted_location\": \"konum\" (eğer varsa),
  \"summary\": \"Metin özeti\",
  \"recommended_actions\": [\"aksiyon1\", \"aksiyon2\"]
}

Türkçe yanıt ver ve kullanıcıya yardımcı ol.";
        } elseif ($language === 'es') {
            return "Eres un analista experto. Analiza el siguiente texto extraído de una foto y evalúalo como una entrada de diario:

Texto de la Foto: \"$text\"

Analiza este texto como una entrada de diario y responde en el siguiente formato JSON:

{
  \"is_journal_entry\": true/false,
  \"confidence\": 0-100,
  \"suggested_improvements\": [\"mejora1\", \"mejora2\"],
  \"extracted_date\": \"YYYY-MM-DD\" (si está disponible),
  \"extracted_location\": \"ubicación\" (si está disponible),
  \"summary\": \"Resumen del texto\",
  \"recommended_actions\": [\"acción1\", \"acción2\"]
}

Responde en español y proporciona sugerencias útiles al usuario.";
        } else {
            return "You are an expert analyst. Analyze the following text extracted from a photo and evaluate it as a journal entry:

Photo Text: \"$text\"

Analyze this text as a journal entry and respond in the following JSON format:

{
  \"is_journal_entry\": true/false,
  \"confidence\": 0-100,
  \"suggested_improvements\": [\"improvement1\", \"improvement2\"],
  \"extracted_date\": \"YYYY-MM-DD\" (if available),
  \"extracted_location\": \"location\" (if available),
  \"summary\": \"Text summary\",
  \"recommended_actions\": [\"action1\", \"action2\"]
}

Provide helpful suggestions to the user.";
        }
    }
    
    /**
     * Sohbet prompt'u oluştur
     */
    private function buildChatPrompt($question, $journalContext, $language) {
        if ($language === 'tr') {
            return "Sen Chronixy'nin AI asistanısın. Kullanıcının geçmiş günlükleri hakkında sorularını yanıtlayacaksın.

Kullanıcının Sorusu: \"$question\"

Geçmiş Günlük Bağlamı:
$journalContext

Yanıt stili:
- Kısa, net ve sohbet gibi yaz (en fazla 1-3 cümle).
- Kullanıcı özellikle isterse veya \"detay\", \"açıkla\" gibi kelimeler kullanırsa ayrıntıya gir.
- Gerekiyorsa madde işaretleri kullan (\"* \" ile basit listeler).
- Başlık gerekiyorsa \"#\" veya \"##\" ile kısa başlık ekle.
- Yargılayıcı olma; destekleyici ve pratik öneriler ver.

Her zaman Türkçe ve samimi bir dil kullan.";
        } elseif ($language === 'es') {
            return "Eres el asistente de IA de Chronixy. Responderás preguntas sobre las entradas de diario pasadas del usuario.

Pregunta del Usuario: \"$question\"

Contexto de Diarios Pasados:
$journalContext

Estilo de respuesta:
- Mantén la respuesta corta y conversacional (máximo 1-3 oraciones).
- Solo expande si el usuario pide detalles (ej., dice \"detalles\", \"explica\").
- Usa viñetas simples (\"* \") cuando sea útil.
- Usa títulos cortos \"#\" o \"##\" si un título ayuda.
- Sé comprensivo y práctico, nunca crítico.

Siempre usa un tono amigable y responde en español.";
        } else {
            return "You are Chronixy's AI assistant. You will answer questions about the user's past journal entries.

User's Question: \"$question\"

Past Journal Context:
$journalContext

Response style:
- Keep it short and conversational (1-3 sentences max).
- Only expand if the user asks for details (e.g., says \"details\", \"explain\").
- Use simple bullets (\"* \") when useful.
- Use short \"#\" or \"##\" headings if a title helps.
- Be supportive and practical, never judgmental.

Always use a friendly tone and respond in English.";
        }
    }
    
    /**
     * Öneriler prompt'u oluştur
     */
    private function buildSuggestionsPrompt($userHistory, $language) {
        if ($language === 'tr') {
            return "Sen bir kişisel gelişim uzmanısın. Kullanıcının günlük geçmişini analiz ederek öneriler sunacaksın.

Kullanıcı Geçmişi:
$userHistory

Lütfen şu formatta JSON yanıtı ver:

{
  \"journal_prompts\": [\"günlük sorusu1\", \"günlük sorusu2\", \"günlük sorusu3\"],
  \"reflection_topics\": [\"düşünme konusu1\", \"düşünme konusu2\"],
  \"habit_suggestions\": [\"alışkanlık1\", \"alışkanlık2\"],
  \"growth_challenges\": [\"gelişim görevi1\", \"gelişim görevi2\"],
  \"weekly_focus\": \"Bu haftanın odak noktası\",
  \"monthly_goal\": \"Bu ayın hedefi\"
}

Kullanıcının gelişimine odaklan ve pratik öneriler sun.";
        } elseif ($language === 'es') {
            return "Eres un experto en desarrollo personal. Analizarás el historial de diarios del usuario y proporcionarás sugerencias.

Historial del Usuario:
$userHistory

Por favor responde en el siguiente formato JSON:

{
  \"journal_prompts\": [\"pregunta_diario1\", \"pregunta_diario2\", \"pregunta_diario3\"],
  \"reflection_topics\": [\"tema_reflexión1\", \"tema_reflexión2\"],
  \"habit_suggestions\": [\"hábito1\", \"hábito2\"],
  \"growth_challenges\": [\"desafío_crecimiento1\", \"desafío_crecimiento2\"],
  \"weekly_focus\": \"Enfoque de esta semana\",
  \"monthly_goal\": \"Meta de este mes\"
}

Enfócate en el desarrollo del usuario y proporciona sugerencias prácticas.";
        } else {
            return "You are a personal development expert. You will analyze the user's journal history and provide suggestions.

User History:
$userHistory

Please respond in the following JSON format:

{
  \"journal_prompts\": [\"journal question1\", \"journal question2\", \"journal question3\"],
  \"reflection_topics\": [\"reflection topic1\", \"reflection topic2\"],
  \"habit_suggestions\": [\"habit1\", \"habit2\"],
  \"growth_challenges\": [\"growth challenge1\", \"growth challenge2\"],
  \"weekly_focus\": \"This week's focus\",
  \"monthly_goal\": \"This month's goal\"
}

Focus on user development and provide practical suggestions.";
        }
    }
    
    /**
     * Duygu analizi prompt'u oluştur
     */
    private function buildEmotionAnalysisPrompt($text, $language) {
        if ($language === 'tr') {
            return "Sen bir duygu analizi uzmanısın. Aşağıdaki metindeki duyguları analiz et:

Metin: \"$text\"

Lütfen şu formatta JSON yanıtı ver:

{
  \"primary_emotion\": \"ana duygu\",
  \"emotions\": [
    {\"emotion\": \"duygu adı\", \"intensity\": 0-100, \"positive\": true/false}
  ],
  \"emotional_tone\": \"pozitif/negatif/nötr\",
  \"stress_level\": 0-100,
  \"energy_level\": 0-100,
  \"overall_mood\": \"genel ruh hali\",
  \"emotional_trends\": [\"trend1\", \"trend2\"],
  \"recommendations\": [\"öneri1\", \"öneri2\"]
}

Duygusal analizi detaylı ve doğru yap.";
        } elseif ($language === 'es') {
            return "Eres un experto en análisis de emociones. Analiza las emociones en el siguiente texto:

Texto: \"$text\"

Por favor responde en el siguiente formato JSON:

{
  \"primary_emotion\": \"emoción_principal\",
  \"emotions\": [
    {\"emotion\": \"nombre_emoción\", \"intensity\": 0-100, \"positive\": true/false}
  ],
  \"emotional_tone\": \"positivo/negativo/neutral\",
  \"stress_level\": 0-100,
  \"energy_level\": 0-100,
  \"overall_mood\": \"estado_ánimo_general\",
  \"emotional_trends\": [\"tendencia1\", \"tendencia2\"],
  \"recommendations\": [\"recomendación1\", \"recomendación2\"]
}

Realiza un análisis emocional detallado y preciso.";
        } else {
            return "You are an emotion analysis expert. Analyze the emotions in the following text:

Text: \"$text\"

Please respond in the following JSON format:

{
  \"primary_emotion\": \"primary emotion\",
  \"emotions\": [
    {\"emotion\": \"emotion name\", \"intensity\": 0-100, \"positive\": true/false}
  ],
  \"emotional_tone\": \"positive/negative/neutral\",
  \"stress_level\": 0-100,
  \"energy_level\": 0-100,
  \"overall_mood\": \"overall mood\",
  \"emotional_trends\": [\"trend1\", \"trend2\"],
  \"recommendations\": [\"recommendation1\", \"recommendation2\"]
}

Provide detailed and accurate emotional analysis.";
        }
    }
    
    /**
     * API çağrısı yap
     */
    private function makeAPICall($prompt) {
        // Debug logging
        error_log("AIService Debug - API Key: " . (empty($this->apiKey) ? 'EMPTY' : 'SET'));
        error_log("AIService Debug - Model: " . $this->model);
        error_log("AIService Debug - Prompt length: " . strlen($prompt));
        
        $data = [
            'model' => $this->model,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'max_tokens' => AI_RESPONSE_MAX_TOKENS,
            'temperature' => 0.7,
            'top_p' => 0.9
        ];
        
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'HTTP-Referer: ' . APP_URL,
            'X-Title: Chronixy Journal App'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . '/chat/completions');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            error_log("AIService Debug - cURL Error: " . $error);
            return [
                'success' => false,
                'error' => 'API bağlantı hatası: ' . $error
            ];
        }
        
        if ($httpCode !== 200) {
            error_log("AIService Debug - HTTP Error: " . $httpCode . " - Response: " . $response);
            return [
                'success' => false,
                'error' => 'API yanıt hatası (HTTP ' . $httpCode . ')'
            ];
        }
        
        $decodedResponse = json_decode($response, true);
        
        if (!$decodedResponse || !isset($decodedResponse['choices'][0]['message']['content'])) {
            error_log("AIService Debug - Invalid Response: " . $response);
            return [
                'success' => false,
                'error' => 'Geçersiz API yanıtı'
            ];
        }
        
        $content = $decodedResponse['choices'][0]['message']['content'];
        
        // JSON yanıtı parse etmeye çalış
        $jsonStart = strpos($content, '{');
        $jsonEnd = strrpos($content, '}') + 1;
        
        if ($jsonStart !== false && $jsonEnd !== false) {
            $jsonContent = substr($content, $jsonStart, $jsonEnd - $jsonStart);
            $parsedData = json_decode($jsonContent, true);
            
            if ($parsedData) {
                return [
                    'success' => true,
                    'data' => $parsedData,
                    'raw_response' => $content
                ];
            }
        }
        
        // JSON parse edilemezse ham yanıtı döndür
        return [
            'success' => true,
            'data' => [
                'response' => $content
            ],
            'raw_response' => $content
        ];
    }
    
    /**
     * API kullanımını logla
     */
    public function logAPIUsage($endpoint, $userId = null, $responseTime = null, $statusCode = 200) {
        global $pdo;
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO api_usage_logs (user_id, api_endpoint, response_time, status_code) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $endpoint, $responseTime, $statusCode]);
        } catch (PDOException $e) {
            error_log("API usage log error: " . $e->getMessage());
        }
    }
    
    /**
     * Fotoğraf metnini temizle ve iyileştir
     */
    public function cleanPhotoText($text) {
        // OCR hatalarını düzelt
        $corrections = [
            '0' => 'O', // Rakam 0'ı O harfine çevir (bağlam bağlı)
            '1' => 'I', // Rakam 1'i I harfine çevir (bağlam bağlı)
            '5' => 'S', // Rakam 5'i S harfine çevir (bağlam bağlı)
            '8' => 'B', // Rakam 8'i B harfine çevir (bağlam bağlı)
        ];
        
        // Temel temizlik
        $text = trim($text);
        $text = preg_replace('/\s+/', ' ', $text); // Çoklu boşlukları tek boşluğa çevir
        $text = preg_replace('/[^\w\s\.\,\!\?\-]/', '', $text); // Özel karakterleri temizle
        
        return $text;
    }
    
    /**
     * Metni dil algılama
     */
    public function detectLanguage($text) {
        // Basit dil algılama
        $turkishChars = ['ç', 'ğ', 'ı', 'ö', 'ş', 'ü', 'Ç', 'Ğ', 'I', 'İ', 'Ö', 'Ş', 'Ü'];
        $hasTurkishChars = false;
        
        foreach ($turkishChars as $char) {
            if (strpos($text, $char) !== false) {
                $hasTurkishChars = true;
                break;
            }
        }
        
        return $hasTurkishChars ? 'tr' : 'en';
    }
}
?>

