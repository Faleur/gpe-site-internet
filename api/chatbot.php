<?php
/**
 * API Chatbot Intelligent "Assistant GPE"
 * Recherche dans chatbot_faq et enregistre dans chatbot_logs
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();

$input = readInput();
$message = trim($input['message'] ?? '');
$lang = strtolower(trim($input['lang'] ?? 'fr'));
$sessionId = trim($input['session_id'] ?? uniqid('gpe_chat_', true));

if (empty($message)) {
    sendResponse(false, "Message vide.", null, 400);
}

// Détection de la langue du message
$isEnglish = false;
$lowerMessage = strtolower($message);
if ($lang === 'en' || preg_match('/\b(the|is|are|how|what|when|where|do|does|can|english|who|fees|admission|program)\b/i', $lowerMessage)) {
    $isEnglish = true;
}

$botReply = "";
$actionButtons = [];

// Analyse de l'intention et recherche dans la base de connaissances (gpe_data ou fallback intelligent)
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM chatbot_faq");
        $faqs = $stmt->fetchAll();

        foreach ($faqs as $faq) {
            $keywords = array_map('trim', explode(',', strtolower($faq['mots_cles'])));
            foreach ($keywords as $kw) {
                if (!empty($kw) && strpos($lowerMessage, $kw) !== false) {
                    $botReply = $isEnglish ? $faq['reponse_en'] : $faq['reponse_fr'];
                    if (!empty($faq['action_label_fr'])) {
                        $actionButtons[] = [
                            'label' => $isEnglish ? $faq['action_label_en'] : $faq['action_label_fr'],
                            'type' => $faq['action_type'],
                            'target' => $faq['action_cible']
                        ];
                    }
                    break 2;
                }
            }
        }
    } catch (PDOException $e) {
        // En cas de problème PDO, on bascule sur la logique intégrée
    }
}

// Logique basée sur les scénarios officiels de la documentation (Page 41-43)
if (empty($botReply)) {
    if (preg_match('/(budget|finances?\s+publiques?|dépenses?)/i', $lowerMessage)) {
        if ($isEnglish) {
            $botReply = "Track 2, Public Finance and Programme-based Budgeting, is tailored for your career: MTEF, performance budgeting, and expenditure controls. Track 3, Public Procurement, may also be of great interest.";
            $actionButtons[] = ['label' => 'View Track 2', 'type' => 'track', 'target' => '2'];
            $actionButtons[] = ['label' => 'Apply', 'type' => 'link', 'target' => '#admissions'];
        } else {
            $botReply = "Le parcours 2, Finances publiques et gestion budgétaire par programme, correspond exactement à votre métier : budget-programme, PAP-CDMT, exécution et contrôle budgétaires. Le parcours 3, Passation des marchés publics, peut aussi vous intéresser.";
            $actionButtons[] = ['label' => 'Voir le parcours 2', 'type' => 'track', 'target' => '2'];
            $actionButtons[] = ['label' => 'Candidater', 'type' => 'link', 'target' => '#admissions'];
        }
    } elseif (preg_match('/(dess|ancien|passerelle|equivalence|équivalence)/i', $lowerMessage)) {
        if ($isEnglish) {
            $botReply = "Yes. DESS holders can obtain the Master's degree through an academic bridge: credit validation, notably in AI and digital governance, or recognition of prior experience.";
            $actionButtons[] = ['label' => 'View bridge path', 'type' => 'link', 'target' => '#admissions-frais'];
            $actionButtons[] = ['label' => 'Write to admissions', 'type' => 'contact', 'target' => 'admission@gpekinshasa.cd'];
        } else {
            $botReply = "Oui. Les titulaires du DESS peuvent obtenir le grade de master par une passerelle : un complément de crédits, notamment en IA et numérique, ou une validation des acquis de l'expérience.";
            $actionButtons[] = ['label' => 'Voir la passerelle', 'type' => 'link', 'target' => '#admissions-frais'];
            $actionButtons[] = ['label' => 'Écrire aux admissions', 'type' => 'contact', 'target' => 'admission@gpekinshasa.cd'];
        }
    } elseif (preg_match('/(co[uû]t|prix|frais|tarif|combien|payer|bourses?|fees|cost|tuition|scholarship)/i', $lowerMessage)) {
        if ($isEnglish) {
            $botReply = "The fee schedule will be published upon application opening, featuring differentiated rates for public sector, corporate, and international applicants. Merit and partner scholarships are available.";
            $actionButtons[] = ['label' => 'Notify me', 'type' => 'link', 'target' => '#newsletter'];
            $actionButtons[] = ['label' => 'View scholarships', 'type' => 'link', 'target' => '#admissions-frais'];
        } else {
            $botReply = "La grille des frais sera publiée à l'ouverture des candidatures, avec des tarifs différenciés pour le secteur public, le secteur privé et les candidats internationaux. Voulez-vous être prévenu dès sa publication ?";
            $actionButtons[] = ['label' => 'Oui, me prévenir', 'type' => 'link', 'target' => '#newsletter'];
            $actionButtons[] = ['label' => 'Voir les bourses', 'type' => 'link', 'target' => '#admissions-frais'];
        }
    } elseif (preg_match('/(entreprise|acheteurs?|march[eé]s?\s+publics?|formation\s+sur\s+mesure|corporate)/i', $lowerMessage)) {
        if ($isEnglish) {
            $botReply = "The executive certificate in 'Public Procurement: Procedures and Electronic Tools' meets this requirement directly. The GPE also designs custom corporate programs for your staff.";
            $actionButtons[] = ['label' => 'Submit request', 'type' => 'contact', 'target' => 'direction@gpekinshasa.cd'];
            $actionButtons[] = ['label' => 'View certificates', 'type' => 'link', 'target' => '#formations-certificats'];
        } else {
            $botReply = "Le certificat exécutif « Passation des marchés publics : procédures et outils électroniques » répond à ce besoin, et le GPE conçoit aussi des formations sur mesure. Puis-je transmettre votre demande au secrétariat ?";
            $actionButtons[] = ['label' => 'Transmettre ma demande', 'type' => 'contact', 'target' => 'direction@gpekinshasa.cd'];
            $actionButtons[] = ['label' => 'Voir les certificats', 'type' => 'link', 'target' => '#formations-certificats'];
        }
    } elseif (preg_match('/(english|anglais|teach|course|language)/i', $lowerMessage)) {
        $botReply = "Courses are taught mainly in French, with English modules every semester and a progressive move to bilingual teaching. All programme details are available in English.";
        $actionButtons[] = ['label' => 'Programmes in English', 'type' => 'link', 'target' => '#formations'];
    } elseif (preg_match('/(parler|quelqu[\' ]un|humain|contact|t[eé]l[eé]phone|appeler|speak|human)/i', $lowerMessage)) {
        if ($isEnglish) {
            $botReply = "Certainly. The secretariat is available Monday through Friday during office hours at +243 816 920 221 or via secretariat@gpekinshasa.cd. I can also forward your message.";
            $actionButtons[] = ['label' => 'Send my message', 'type' => 'link', 'target' => '#contact'];
            $actionButtons[] = ['label' => 'Call +243 816 920 221', 'type' => 'tel', 'target' => '+243816920221'];
        } else {
            $botReply = "Bien sûr. Le secrétariat répond du lundi au vendredi, aux heures de bureau, au +243 816 920 221 ou à secretariat@gpekinshasa.cd. Je peux aussi transmettre votre message avec le résumé de notre échange.";
            $actionButtons[] = ['label' => 'Transmettre mon message', 'type' => 'link', 'target' => '#contact'];
            $actionButtons[] = ['label' => 'Appeler', 'type' => 'tel', 'target' => '+243816920221'];
        }
    } elseif (preg_match('/(mine|minerais|batterie|cobalt|cuivre)/i', $lowerMessage)) {
        if ($isEnglish) {
            $botReply = "Track 8 focuses on Mining Economics, Critical Minerals and Industrialization (SEZ, local content, battery value chains).";
            $actionButtons[] = ['label' => 'View Track 8', 'type' => 'track', 'target' => '8'];
        } else {
            $botReply = "Le parcours 8 est spécialement dédié à l'Économie minière, aux minerais critiques et à l'industrialisation (fiscalité, contrats, contenu local et chaînes de valeur des batteries).";
            $actionButtons[] = ['label' => 'Voir le parcours 8', 'type' => 'track', 'target' => '8'];
        }
    } elseif (preg_match('/(num[eé]rique|ia|intelligence\s+artificielle|digital)/i', $lowerMessage)) {
        if ($isEnglish) {
            $botReply = "Track 7 trains leaders in Digital Technologies, AI and Public Sector Transformation, paired with the AI and Public Data Lab.";
            $actionButtons[] = ['label' => 'View Track 7', 'type' => 'track', 'target' => '7'];
        } else {
            $botReply = "Le parcours 7 forme les cadres au Numérique, à l'IA et à la transformation de l'administration publique, adossé au Laboratoire IA et données publiques.";
            $actionButtons[] = ['label' => 'Voir le parcours 7', 'type' => 'track', 'target' => '7'];
        }
    } elseif (preg_match('/(ppp|infrastructure|partenariat)/i', $lowerMessage)) {
        if ($isEnglish) {
            $botReply = "Track 4 specializes in Public-Private Partnerships (PPPs) and Infrastructure Financing (Grand Inga, Lobito, Banana).";
            $actionButtons[] = ['label' => 'View Track 4', 'type' => 'track', 'target' => '4'];
        } else {
            $botReply = "Le parcours 4 est dédié aux Partenariats Public-Privé et au financement des infrastructures majeures (Grand Inga, corridor de Lobito, port de Banana).";
            $actionButtons[] = ['label' => 'Voir le parcours 4', 'type' => 'track', 'target' => '4'];
        }
    } else {
        if ($isEnglish) {
            $botReply = "I am the GPE Assistant. I can assist you with our 10 Master tracks, executive certificates, admission criteria, and partnerships. How may I guide you today?";
            $actionButtons[] = ['label' => 'Explore 10 tracks', 'type' => 'link', 'target' => '#formations'];
            $actionButtons[] = ['label' => 'Admissions guide', 'type' => 'link', 'target' => '#admissions'];
        } else {
            $botReply = "Bonjour, je suis l'assistant du GPE. Je réponds à vos questions sur les formations, les admissions et les partenariats, en français ou en anglais. Comment puis-je vous aider ?";
            $actionButtons[] = ['label' => 'Les 10 parcours', 'type' => 'link', 'target' => '#formations'];
            $actionButtons[] = ['label' => 'Candidater', 'type' => 'link', 'target' => '#admissions'];
            $actionButtons[] = ['label' => 'Parler à une personne', 'type' => 'link', 'target' => '#contact'];
        }
    }
}

// Enregistrement dans les logs de gpe_data si la connexion existe
if ($pdo) {
    try {
        $stmt = $pdo->prepare("INSERT INTO chatbot_logs (session_id, question_utilisateur, reponse_donnee, langue) VALUES (?, ?, ?, ?)");
        $stmt->execute([$sessionId, $message, $botReply, $isEnglish ? 'en' : 'fr']);
    } catch (PDOException $e) {
        // Enregistrement silencieux
    }
}

sendResponse(true, "Réponse générée", [
    'session_id' => $sessionId,
    'reply' => $botReply,
    'lang' => $isEnglish ? 'en' : 'fr',
    'actions' => $actionButtons
]);
