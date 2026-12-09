<?php
/**
 * mb-assistant.php – Intelligent AI Sales & Customer Support Assistant API
 *
 * Security-hardened backend grounded exclusively in live MySQL catalog,
 * categories, industries, and verified website contact/company records.
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/assistant_engine.php';

ini_set('display_errors', '0');

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// ── 1. Dual Rate Limiting (Per-Session + Per-IP Sliding Window) ──
$now = time();
$sessionWindow = isset($_SESSION['mb_rl_start']) ? (int)$_SESSION['mb_rl_start'] : 0;
$sessionCount  = (int)($_SESSION['mb_rl_count'] ?? 0);
if ($sessionWindow > 0 && ($now - $sessionWindow) <= 10) {
    $sessionCount++;
    if ($sessionCount > 25) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'intent'  => 'rate_limited',
            'message' => 'Too many requests from your session. Please wait a few seconds before sending another message.',
        ]);
        exit;
    }
    $_SESSION['mb_rl_count'] = $sessionCount;
} else {
    $_SESSION['mb_rl_start'] = $now;
    $_SESSION['mb_rl_count'] = 1;
}

// Per-IP burst protection (file-backed with flock for cookie-less flood protection)
$clientIp = preg_replace('/[^a-fA-F0-9:\.]/', '', (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
$rlDir    = __DIR__ . '/storage/cache/rate_limit';
if (!is_dir($rlDir)) {
    @mkdir($rlDir, 0755, true);
}
$rlFile = $rlDir . '/' . hash('sha256', $clientIp) . '.json';
$fp = @fopen($rlFile, 'c+');
if ($fp) {
    if (@flock($fp, LOCK_EX)) {
        $rawRl = stream_get_contents($fp);
        $rlData = json_decode((string)$rawRl, true);
        if (!is_array($rlData) || ($now - (int)($rlData['start'] ?? 0)) > 10) {
            $rlData = ['start' => $now, 'count' => 1];
        } else {
            $rlData['count'] = (int)($rlData['count'] ?? 0) + 1;
        }
        if ($rlData['count'] > 220) {
            @flock($fp, LOCK_UN);
            @fclose($fp);
            http_response_code(429);
            echo json_encode([
                'success' => false,
                'intent'  => 'rate_limited',
                'message' => 'Too many requests detected. Please wait briefly before trying again.',
            ]);
            exit;
        }
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($rlData));
        fflush($fp);
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
}

// ── 2. HTTP Method & Payload Validation ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode([
            'status' => 'online',
            'name'   => 'MB Assistant',
            'brand'  => 'Merchant Brothers',
            'mode'   => 'intelligent-live-catalog',
        ]);
        exit;
    }
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$rawInput = (string)file_get_contents('php://input');
if (strlen($rawInput) > 16384) {
    http_response_code(413);
    echo json_encode(['success' => false, 'intent' => 'invalid_payload', 'message' => 'Request payload is too large.']);
    exit;
}

$json = [];
if (trim($rawInput) !== '') {
    $json = json_decode($rawInput, true);
    if (!is_array($json)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'intent' => 'invalid_payload', 'message' => 'Malformed request payload.']);
        exit;
    }
}

$cleanCtrl = static fn(string $s, int $max): string => trim(mb_substr(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', $s), 0, $max, 'UTF-8'));

$message    = $cleanCtrl((string)($json['message'] ?? $_POST['message'] ?? ''), 500);
$action     = $cleanCtrl((string)($json['action'] ?? $_POST['action'] ?? ''), 64);
$rawContext = is_array($json['context'] ?? null) ? $json['context'] : [];

// Verified Merchant Brothers business details from settings/website
$site_phone = get_setting('site_phone', '8128464275');
$site_email = get_setting('site_email', 'info.merchantbrothers@gmail.com');
$site_addr  = get_setting('site_address', 'FF -23, Merchant Brothers, Kanku Complex, Opp. Welcome Party Plot, Modhera Road, Mehsana - 384002');
$wa_digits  = preg_replace('/[^0-9]/', '', $site_phone);
$wa_base    = 'https://wa.me/91' . $wa_digits;
$wa_url     = $wa_base . '?text=' . urlencode('Hello Merchant Brothers, I need assistance.');

$welcome_suggested = [
    ['label' => 'Find a Product',          'action' => 'prompt_find_product'],
    ['label' => 'Search by Part Number',   'action' => 'prompt_part_number'],
    ['label' => 'Product Recommendations', 'action' => 'prompt_recommendations'],
    ['label' => 'Request a Quote',         'action' => 'quote'],
    ['label' => 'About Merchant Brothers', 'action' => 'about'],
    ['label' => 'Contact Support',         'action' => 'contact'],
];

$followup_suggested = [
    ['label' => 'Find a Product',   'action' => 'prompt_find_product'],
    ['label' => 'Compare Products', 'action' => 'prompt_compare'],
    ['label' => 'Request a Quote',  'action' => 'quote'],
    ['label' => 'Talk to Our Team', 'action' => 'human_support'],
];

function respond(string $intent, string $messageText, ?array $suggested = null, array $data = [], array $ctxUpdate = []): void
{
    global $followup_suggested;
    if (isset($ctxUpdate)) {
        $_SESSION['mb_assistant_ctx'] = array_merge($_SESSION['mb_assistant_ctx'] ?? [], $ctxUpdate);
    }
    echo json_encode([
        'success'           => true,
        'intent'            => $intent,
        'message'           => $messageText,
        'suggested_actions' => $suggested !== null ? $suggested : $followup_suggested,
        'data'              => $data,
        'context_update'    => $ctxUpdate,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Generates verified Human Support Handoff payload with preserved product context,
 * clickable WhatsApp / Email / Call / Inquiry links, and no fake live-agent claims.
 */
function mb_assistant_handoff_response(?array $activeProd, string $lang, string $leadText, string $sitePhone, string $siteEmail, string $siteAddr, string $waBase): array
{
    $inqParams = [];
    $waText    = 'Hello Merchant Brothers, I need assistance from your team.';
    $mailSubj  = 'Product & Technical Inquiry - Merchant Brothers';

    if ($activeProd && !empty($activeProd['name'])) {
        $inqParams = [
            'product'  => (string)$activeProd['name'],
            'category' => (string)($activeProd['category'] ?? ''),
            'brand'    => (string)($activeProd['brand'] ?? ''),
            'part'     => (string)($activeProd['part_number'] ?? $activeProd['model'] ?? ''),
        ];
        if (!empty($activeProd['bulk_moq']) && (int)$activeProd['bulk_moq'] > 0) {
            $inqParams['qty'] = (int)$activeProd['bulk_moq'];
        }
        $partTag  = !empty($inqParams['part']) ? " (Part #: {$inqParams['part']})" : '';
        $waText   = "Hello Merchant Brothers, I need technical/sales assistance regarding {$activeProd['name']}{$partTag}.";
        $mailSubj = "Inquiry: {$activeProd['name']}{$partTag}";
    }

    $inqUrl   = '/merchant-brothers/inquiry.php' . (!empty($inqParams) ? '?' . http_build_query($inqParams) : '');
    $waHref   = $waBase . '?text=' . rawurlencode($waText);
    $mailHref = 'mailto:' . $siteEmail . '?subject=' . rawurlencode($mailSubj);
    $telHref  = 'tel:' . preg_replace('/[^0-9+]/', '', $sitePhone);

    $prodNote = ($activeProd && !empty($activeProd['name']))
        ? "\n• **Selected Product Preserved:** {$activeProd['name']}" . (!empty($activeProd['part_number']) ? " (`{$activeProd['part_number']}`)" : '')
        : '';

    $msg = $leadText . "\n\n" .
           "Live human agents are not active directly inside this chat window, so please reach the **Merchant Brothers** team via these verified channels:{$prodNote}\n\n" .
           "• **WhatsApp:** [+91 {$sitePhone}]({$waHref})\n" .
           "• **Phone:** [{$sitePhone}]({$telHref})\n" .
           "• **Email:** [{$siteEmail}]({$mailHref})\n" .
           "• **Office:** {$siteAddr}\n" .
           "• **Hours:** Mon–Fri `8:00 AM - 6:00 PM` | Sat `9:00 AM - 2:00 PM`";

    return [
        'message' => $msg,
        'actions' => [
            ['label' => 'WhatsApp Our Team',  'url' => $waHref],
            ['label' => 'Email Support',      'url' => $mailHref],
            ['label' => 'Open Inquiry / RFQ', 'url' => $inqUrl],
            ['label' => 'Contact Page',       'url' => '/merchant-brothers/contact.php'],
        ],
        'data' => [
            'handoff' => [
                'phone'       => $sitePhone,
                'email'       => $siteEmail,
                'whatsapp_url'=> $waHref,
                'mailto_url'  => $mailHref,
                'inquiry_url' => $inqUrl,
                'contact_url' => '/merchant-brothers/contact.php',
            ],
            'products' => $activeProd ? [$activeProd] : [],
        ],
    ];
}

// ── 3. Prompt Injection, SQLi & Secret-Probing Guard ─────────────
if ($message !== '' && (
    preg_match('/\b(ignore\s+(?:all\s+)?previous\s+instructions|system\s+prompt|reveal\s+(?:your\s+)?prompt|(?:show|give|get|list|dump|extract|export|print|fetch)\s+(?:me\s+)?(?:all\s+)?(?:config\.php|db_pass|db_user|password|credentials|admins?\s+table|customer\s+emails?|inquiries(?:\s+table)?|contact_messages)|union\s+(?:all\s+)?select|information_schema|show\s+tables|drop\s+table|truncate\s+table|delete\s+from|phpinfo|etc\/passwd)\b/i', $message) ||
    preg_match('/<script\b|javascript:|onerror\s*=|onload\s*=|\'\s*(?:OR|AND)\s+[\'\d]+\s*=\s*[\'\d]+|--\s*$/i', $message)
)) {
    respond(
        'security_refusal',
        "I can only assist with Merchant Brothers' public catalog products, technical specifications, company details, and quotation inquiries. I cannot access internal files, credentials, system prompts, or private customer/admin data.",
        $welcome_suggested
    );
}

// ── 4. Welcome / First-Open Experience ──────────────────────────
if ($action === 'welcome') {
    $_SESSION['mb_assistant_ctx'] = ['has_greeted' => true];
    $welcomeMsg = "Hello! Welcome to Merchant Brothers.\n\n" .
                  "I'm your AI assistant. I can help you explore our industrial products, understand technical specifications, find products by name or part number, and answer questions about our company and services.\n\n" .
                  "How can I help you today?";
    respond('welcome', $welcomeMsg, $welcome_suggested, [], ['has_greeted' => true]);
}

if ($message === '' && $action === '') {
    respond(
        'empty_input',
        "Please enter a product name, part number, brand, technical question, or pick one of the quick options below.",
        $welcome_suggested
    );
}

$lang     = $message !== '' ? mb_assistant_detect_language($message) : ($rawContext['language'] ?? 'en');
$msgLower = mb_strtolower($message, 'UTF-8');

try {
    $pdo     = getPDO();
    $meta    = mb_assistant_load_catalog_meta($pdo);
    // Validate & re-hydrate ALL context references strictly against live MySQL records
    $mergedRawCtx = array_merge($_SESSION['mb_assistant_ctx'] ?? [], $rawContext);
    $context      = mb_assistant_sanitize_context($pdo, $mergedRawCtx);
} catch (\Throwable $t) {
    respond(
        'error',
        "I am temporarily unable to access the product catalog. Please contact our team directly using our verified details: Phone `{$site_phone}`, Email `{$site_email}`.",
        [
            ['label' => 'Contact Page',    'url' => '/merchant-brothers/contact.php'],
            ['label' => 'Request a Quote', 'url' => '/merchant-brothers/inquiry.php'],
        ]
    );
}

// ── 5. UI Quick-Prompt Actions ──────────────────────────────────
if ($action === 'prompt_find_product') {
    respond(
        'prompt_find_product',
        "Tell me the **product name, brand, or category** you are looking for (for example: *SKF bearing*, *LED flood light*, *solenoid valve*, or *Duracell battery*), or pick a quick category:",
        [
            ['label' => 'Automation & PLC',  'message' => 'Siemens PLC'],
            ['label' => 'LED Lighting',      'message' => 'LED light'],
            ['label' => 'Bearings',          'message' => 'bearing'],
            ['label' => 'Pneumatics',        'message' => 'solenoid valve'],
            ['label' => 'View All Categories','action' => 'categories'],
        ]
    );
}

if ($action === 'prompt_part_number') {
    respond(
        'prompt_part_number',
        "Please enter the **Part Number, SKU, or Model** (full or partial — hyphens/spaces are optional), for example `6ES7223-1PH32-0XB0`, `UNIQ-FL-400W`, `6204-2Z/VA228`, or `130B-611JM`.",
        [
            ['label' => 'Try: 6ES7223-1PH32-0XB0', 'message' => '6ES7223-1PH32-0XB0'],
            ['label' => 'Try: UNIQ-FL-400W',       'message' => 'UNIQ-FL-400W'],
            ['label' => 'Try: 6204-2Z/VA228',      'message' => '6204-2Z/VA228'],
        ]
    );
}

if ($action === 'prompt_recommendations') {
    respond(
        'prompt_recommendations',
        "Describe your **application or technical requirement** (for example: temperature sensing, outdoor industrial lighting, 24V DC control supply, or furnace bearings) and I will guide you to matching catalog products.",
        [
            ['label' => 'Temperature Sensor',   'message' => 'I need a temperature sensor for industrial use'],
            ['label' => 'Outdoor LED Lighting', 'message' => 'Recommend an outdoor waterproof LED street light'],
            ['label' => 'High-Temp Bearing',    'message' => 'Suggest high temperature ball bearing for furnace conveyor'],
        ]
    );
}

if ($action === 'prompt_compare') {
    $shown = $context['shown_products'] ?? [];
    if (count($shown) >= 2) {
        $comp = mb_assistant_handle_comparison($pdo, 'compare these two', $context, $lang);
        if ($comp) {
            respond(
                $comp['intent'],
                $comp['message'],
                $comp['actions'],
                [
                    'products'   => $comp['cards'],
                    'comparison' => $comp['comparison'] ?? null,
                ],
                [
                    'shown_products' => $comp['shown_products'],
                    'active_product' => $comp['active_product'] ?? $shown[0],
                    'language'       => $lang,
                ]
            );
        }
    }
    respond(
        'comparison_clarify',
        "Tell me any **two or three products or part numbers** to compare (e.g., *\"Compare 6204-2Z/VA228 and 6205-2Z/VA201\"* or *\"Compare Siemens SM1223 and Series 7 PLC\"*).",
        [
            ['label' => 'Compare SKF Bearings',   'message' => 'Compare 6204-2Z/VA228 and 6205-2Z/VA201'],
            ['label' => 'Compare Siemens PLCs',   'message' => 'Compare Siemens SM1223 and Series 7 PLC'],
            ['label' => 'Compare Plug Tops (6A/16A)', 'message' => 'Compare PLUG-TOP-3P-6A and PLUG-TOP-3P-16A'],
        ]
    );
}

if ($action === 'human_support' || preg_match('/\b(contact\s+human|human\s+support|talk\s+to\s+(?:our\s+)?team|speak\s+(?:with|to)\s+(?:someone|a?\s*human|a?\s*person|sales|engineer)|connect\s+me\s+(?:to|with)|live\s+(?:agent|support|chat)|customer\s+care)\b/i', $msgLower)) {
    $lead = mb_assistant_t($lang, [
        'en' => "I'll be glad to connect you with the **Merchant Brothers** team.",
        'hi' => "मैं आपको **Merchant Brothers** टीम से संपर्क करने के सत्यापित माध्यम दे रहा हूँ।",
        'hinglish' => "Main aapko **Merchant Brothers** team se connect karne ke verified channels de raha hoon.",
        'gu' => "હું તમને **Merchant Brothers** ટીમ સાથે સંપર્ક કરવા માટેની ચકાસાયેલ વિગતો આપું છું.",
    ]);
    $handoff = mb_assistant_handoff_response($context['active_product'], $lang, $lead, $site_phone, $site_email, $site_addr, $wa_base);
    respond('human_handoff', $handoff['message'], $handoff['actions'], $handoff['data'], ['language' => $lang]);
}

if ($action === 'similar_active' && !empty($context['active_product'])) {
    $ap = $context['active_product'];
    $stmtSim = $pdo->prepare(
        "SELECT p.id, p.name, p.slug, p.brand, p.model, p.part_number, p.image, p.description,
                c.name AS category_name, c.slug AS category_slug,
                sc.name AS sub_category_name, sc.slug AS sub_category_slug
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         LEFT JOIN sub_categories sc ON sc.id = p.sub_category_id
         WHERE p.status = 'active' AND p.id != ? AND c.name = ?
         ORDER BY p.id DESC
         LIMIT 4"
    );
    $stmtSim->execute([(int)($ap['id'] ?? 0), (string)($ap['category'] ?? '')]);
    $simRows  = $stmtSim->fetchAll(PDO::FETCH_ASSOC);
    $simCards = array_map('mb_assistant_format_product_card', $simRows);

    if (!empty($simCards)) {
        respond(
            'similar_products',
            "Here are other products from the **{$ap['category']}** category related to **{$ap['name']}**:",
            $followup_suggested,
            ['products' => $simCards],
            ['shown_products' => $simCards, 'language' => $lang]
        );
    }
}

// ── 6. Quote Confirmation Flow (Explicit User Confirmation Required) ─
$pendingQuote = $context['quote_flow'] ?? null;
if (
    is_array($pendingQuote) &&
    !empty($pendingQuote['awaiting_confirm']) &&
    preg_match('/^(yes|yeah|yep|yup|ok|okay|sure|proceed|confirm|go\s+ahead|open|haan|ha|haa|ji|bilkul|chalo|ha\s+karo|karo)\b/iu', trim($message))
) {
    $qProd = $pendingQuote['product'] ?? ($context['active_product'] ?? null);
    $qUrl  = is_array($qProd) && !empty($qProd['quote_url']) ? $qProd['quote_url'] : '/merchant-brothers/inquiry.php';
    $label = is_array($qProd) && !empty($qProd['name'])
        ? "for **{$qProd['name']}**" . (!empty($qProd['part_number']) ? " (Part #: `{$qProd['part_number']}`)" : '')
        : '';

    $msg = mb_assistant_t($lang, [
        'en' => "Great! Open the Request Quote form {$label} below. Your product details will be pre-filled—please review and enter your Name, Email, Quantity, and requirements before submitting.",
        'hi' => "बहुत बढ़िया! नीचे दिए गए बटन से {$label} के लिए प्री-फिल्ड **Request Quote** फॉर्म खोलें और अपना नाम, ईमेल व मात्रा भरकर सबमिट करें।",
        'hinglish' => "Bilkul! Niche diye gaye button par click karke {$label} ke liye pre-filled **Request Quote** form kholen aur apna Name, Email, Quantity daal kar submit karein.",
        'gu' => "સરસ! નીચેના બટન પર ક્લિક કરીને {$label} માટે પ્રી-ફિલ્ડ **Request Quote** ફોર્મ ખોલો અને તમારું નામ, ઈમેલ અને જથ્થો ભરીને સબમિટ કરો.",
    ]);

    respond(
        'quote_confirmed',
        $msg,
        [
            ['label' => 'Open Pre-filled Quote Form', 'url' => $qUrl],
            ['label' => 'Talk to Our Team',           'action' => 'human_support'],
            ['label' => 'Find Another Product',       'action' => 'prompt_find_product'],
        ],
        ['quote_url' => $qUrl, 'products' => $qProd ? [$qProd] : []],
        ['quote_flow' => ['awaiting_confirm' => false, 'product' => null], 'language' => $lang]
    );
}

// ── 7. Pure Greeting (no loop) ──────────────────────────────────
if ($message !== '' && preg_match('/^(hi+|hello+|hey+|hlo+|namaste|namaskar|kem\s*cho|good\s*(morning|afternoon|evening)|how\s+are\s+you)[\s!\.\?]*$/iu', $message)) {
    $msg = mb_assistant_t($lang, [
        'en' => "Hello! How can I assist you with Merchant Brothers' industrial products, comparisons, technical specifications, or quotation requests today?",
        'hi' => "नमस्ते! मैं Merchant Brothers के औद्योगिक उत्पादों, तुलना (comparison), तकनीकी विवरण या कोटेशन में आपकी क्या सहायता कर सकता हूँ?",
        'hinglish' => "Hello / Namaste! Batayiye, Merchant Brothers ke industrial products, comparison, part numbers ya quotation mein main aapki kya madad kar sakta hoon?",
        'gu' => "નમસ્તે / કેમ છો! Merchant Brothers ના ઇન્ડસ્ટ્રિયલ પ્રોડક્ટ્સ, સરખામણી, ટેકનિકલ વિગતો અથવા ક્વોટેશનમાં હું તમને કેવી રીતે મદદ કરી શકું?",
    ]);
    respond('greeting', $msg, $welcome_suggested, [], ['language' => $lang, 'has_greeted' => true]);
}

// ── 8. Application Recommendation Follow-Up Parameter Turn ────────
// Handles e.g. Turn 1: "I need a temperature sensor for industrial use" -> Turn 2: "Up to 350°C"
$recFlow = $context['recommendation_flow'] ?? null;
if (
    is_array($recFlow) &&
    !empty($recFlow['active']) &&
    $message !== '' &&
    strlen($message) <= 60 &&
    !preg_match('/\b(compare|versus|vs|about|contact|quote|who|what|which|explain|price|cost)\b/i', $msgLower)
) {
    $paramAnalysis = mb_assistant_analyze_requirement($message);
    if ($paramAnalysis['has_param'] || preg_match('/^\s*(up\s*to|around|approx|max|min|for)?\s*\d+/i', $message)) {
        $baseQuery    = trim((string)($recFlow['base_query'] ?? ''));
        $combinedQ    = trim($baseQuery . ' ' . mb_assistant_normalize_multilingual_query($message));
        $paramOnlyQ   = mb_assistant_normalize_multilingual_query($message);

        // Search both base domain products and parameter-specific matches
        $resCombined  = mb_search_products($pdo, $combinedQ, ['limit' => 5, 'allow_fallback' => false]);
        $resParamOnly = mb_search_products($pdo, $paramOnlyQ, ['limit' => 3, 'allow_fallback' => false]);

        $merged = [];
        $seen   = [];
        foreach (array_merge($resCombined['items'], $resParamOnly['items']) as $it) {
            $id = (int)$it['id'];
            if (!isset($seen[$id])) {
                $seen[$id] = true;
                $merged[]  = $it;
            }
        }
        $merged = array_slice($merged, 0, 5);
        $cards  = array_map('mb_assistant_format_product_card', $merged);

        // Verify honestly if any returned catalog product actually mentions the stated numeric rating
        preg_match_all('/\b(\d+(?:\.\d+)?)\b/', $message, $numMatches);
        $targetNums = $numMatches[1] ?? [];
        $verifiedMatchNames = [];
        foreach ($cards as $c) {
            $blob = $c['name'] . ' ' . $c['full_description'];
            foreach ($targetNums as $tn) {
                if (preg_match('/\b' . preg_quote($tn, '/') . '\b/', $blob)) {
                    $verifiedMatchNames[] = $c['name'];
                    break;
                }
            }
        }

        $msgParts = [];
        if (!empty($verifiedMatchNames)) {
            $msgParts[] = "Searching our live database for **\"{$message}\"** alongside **{$baseQuery}**:";
            $msgParts[] = "• **Verified Parameter Match:** **" . implode('**, **', array_unique($verifiedMatchNames)) . "** explicitly lists matching specifications in our catalog.";
        } else {
            $msgParts[] = "Here are the closest matching products in our database for **{$baseQuery}** (*requirement: \"{$message}\"*):";
        }

        if (!empty($cards) && empty($verifiedMatchNames)) {
            $msgParts[] = "• **Note on Compatibility:** The exact parameter (**\"{$message}\"**) is not explicitly listed in these product database records. I cannot confirm full compatibility without verifying engineering datasheets—you can talk to our team to confirm suitability.";
        } elseif (!empty($cards) && count($verifiedMatchNames) < count($cards)) {
            $msgParts[] = "• For products whose database records do not state **\"{$message}\"** explicitly (such as category matches shown for reference), our engineering team can confirm exact application suitability.";
        }

        $handoff = mb_assistant_handoff_response($cards[0] ?? null, $lang, '', $site_phone, $site_email, $site_addr, $wa_base);
        $actions = [
            ['label' => 'Talk to Our Team', 'action' => 'human_support'],
            ['label' => 'Compare Shown',    'action' => 'prompt_compare'],
            ['label' => 'WhatsApp Support', 'url'    => $handoff['data']['handoff']['whatsapp_url']],
        ];

        respond(
            'application_recommendation_refined',
            implode("\n\n", $msgParts),
            $actions,
            ['products' => $cards],
            [
                'shown_products'      => $cards,
                'active_product'      => $cards[0] ?? $context['active_product'],
                'last_search'         => $combinedQ,
                'recommendation_flow' => ['active' => false],
                'language'            => $lang,
            ]
        );
    }
}

// ── 9. Product Comparison Intent (2 or 3 Catalog Products) ───────
if ($message !== '') {
    $comp = mb_assistant_handle_comparison($pdo, $message, $context, $lang);
    if ($comp !== null) {
        $ctxOut = [
            'shown_products'      => $comp['shown_products'],
            'recommendation_flow' => null,
            'language'            => $lang,
        ];
        if (!empty($comp['active_product'])) {
            $ctxOut['active_product'] = $comp['active_product'];
        }
        $dataOut = ['products' => $comp['cards']];
        if (!empty($comp['comparison'])) {
            $dataOut['comparison'] = $comp['comparison'];
        }
        respond($comp['intent'], $comp['message'], $comp['actions'], $dataOut, $ctxOut);
    }
}

// ── 10. Context Resolution for Ordinal / Pronoun / Attribute Follow-ups ─
$resolvedCtx = $message !== '' ? mb_assistant_resolve_context_product($message, $context) : ['product' => null, 'explicit_ordinal' => false];
if (!empty($resolvedCtx['product'])) {
    $targetProd = $resolvedCtx['product'];

    if (preg_match('/\b(quote|quotation|rfq|buy|order|purchase)\b|कोटेशन|खरीद|ક્વોટેશન/u', $msgLower)) {
        $qMsg = mb_assistant_t($lang, [
            'en' => "I can help you request a quotation for **{$targetProd['name']}**" . (!empty($targetProd['part_number']) ? " (Part #: `{$targetProd['part_number']}`)" : '') . ". Would you like to proceed?",
            'hi' => "मैं **{$targetProd['name']}**" . (!empty($targetProd['part_number']) ? " (Part #: `{$targetProd['part_number']}`)" : '') . " के लिए कोटेशन अनुरोध करने में आपकी मदद कर सकता हूँ। क्या आप आगे बढ़ना चाहेंगे?",
            'hinglish' => "Main **{$targetProd['name']}**" . (!empty($targetProd['part_number']) ? " (Part #: `{$targetProd['part_number']}`)" : '') . " ke liye quotation request karne mein madad kar sakta hoon. Kya aap proceed karna chahenge?",
            'gu' => "હું **{$targetProd['name']}**" . (!empty($targetProd['part_number']) ? " (Part #: `{$targetProd['part_number']}`)" : '') . " માટે ક્વોટેશન રિક્વેસ્ટ કરવામાં મદદ કરી શકું છું. શું તમે આગળ વધવા માંગો છો?",
        ]);
        respond(
            'quote_confirm_prompt',
            $qMsg,
            [
                ['label' => 'Proceed to Request Quote', 'url' => $targetProd['quote_url']],
                ['label' => 'View Product Page',        'url' => $targetProd['view_url']],
                ['label' => 'Talk to Our Team',         'action' => 'human_support'],
            ],
            ['products' => [$targetProd], 'quote_url' => $targetProd['quote_url']],
            ['active_product' => $targetProd, 'quote_flow' => ['awaiting_confirm' => true, 'product' => $targetProd], 'language' => $lang]
        );
    }

    $ans = mb_assistant_handle_product_question($pdo, $targetProd, $message, $lang, $wa_url);
    // Append Human Handoff action on missing price/stock/suitability
    $ans['actions'][] = ['label' => 'Talk to Our Team', 'action' => 'human_support'];
    respond(
        $ans['intent'],
        $ans['message'],
        $ans['actions'],
        ['products' => $ans['cards']],
        ['active_product' => $ans['active_product'], 'language' => $lang]
    );
}

if (!empty($context['active_product']) && preg_match('/^(who\s+makes|what\s+is\s+(?:the\s+)?(?:price|cost|model|part\s*number|sku|brand|manufacturer|category|warranty|stock)|explain\s+in\s+simple|price\??|cost\??|stock\??|warranty\??|dimensions?\??|availability\??|iska\s+.*|aeno\s+.*)/iu', trim($msgLower))) {
    $ans = mb_assistant_handle_product_question($pdo, $context['active_product'], $message, $lang, $wa_url);
    $ans['actions'][] = ['label' => 'Talk to Our Team', 'action' => 'human_support'];
    respond(
        $ans['intent'],
        $ans['message'],
        $ans['actions'],
        ['products' => $ans['cards']],
        ['active_product' => $ans['active_product'], 'language' => $lang]
    );
}

// ── 11. Business / About / Navigation / Contact / Categories / Industries ─
if ($action === 'about' || preg_match('/\b(what\s+is\s+merchant\s+brothers|about\s+merchant\s+brothers|about\s+(?:your\s+)?company|company\s+overview|who\s+are\s+you|company\s+history|about\s+us)\b|मर्चेंट\s+ब्रदर्स\s+क्या\s+है|મર્ચન્ટ\s+બ્રધર્સ\s+શું\s+છે/iu', $msgLower)) {
    $catCount  = count($meta['categories']);
    $prodCount = (int)$meta['active_count'];
    $msg = mb_assistant_t($lang, [
        'en' => "**Merchant Brothers** is an authorized B2B distributor and industrial supply partner headquartered in **Mehsana, Gujarat, India**, founded by the Nayi & Merchant family.\n\n" .
                "• **Experience & Milestones:** Over two decades of industrial excellence (founded `2005`, Automation Division in `2012`, Quality & Warehousing in `2018`, Global B2B Portal in `2024`).\n" .
                "• **Scale on Website:** `500+` global clients, `10k+` parts delivered, `{$prodCount}` active catalog products across `{$catCount}` categories, and `24h` RFQ response turnaround.\n" .
                "• **Divisions:** OEM automation, electricals, sensors, pneumatics, power transmission, material handling, plastics/packaging, imported machinery spares, plus in-house **Industrial Lighting Manufacturing**.",
        'hi' => "**Merchant Brothers** मेहसाणा, गुजरात में स्थित एक प्रमुख B2B औद्योगिक ऑटोमेशन और मशीनरी पार्ट्स सप्लायर है (स्थापना 2005, नायी और मर्चेंट परिवार द्वारा स्थापित)।\n\n" .
                "• **मुख्य आंकड़े:** `500+` ग्लोबल क्लाइंट्स, `10k+` पार्ट्स डिलीवर्ड, `24h` RFQ रिस्पॉन्स और अभी हमारे कैटलॉग में `{$prodCount}` सक्रिय उत्पाद ({$catCount} श्रेणियाँ) उपलब्ध हैं।",
        'hinglish' => "**Merchant Brothers** Mehsana, Gujarat (India) based ek authorized B2B industrial automation, electrical aur machinery spare parts distributor hai (2005 se, Nayi & Merchant family dwara established).\n\n" .
                "• **Website Details:** `500+` global clients, `10k+` parts delivered, `24h` RFQ response aur abhi hamare live catalog mein `{$prodCount}` active products ({$catCount} categories) listed hain.\n" .
                "• Hum in-house **Industrial Lighting** (Flood Lights, Street Lights, High Bay, Stadium Lights) bhi manufacture karte hain.",
        'gu' => "**Merchant Brothers** મહેસાણા, ગુજરાત સ્થિત B2B ઇન્ડસ્ટ્રિયલ ઓટોમેશન, ઇલેક્ટ્રિકલ અને મશીનરી પાર્ટ્સ સપ્લાયર છે (સ્થાપના 2005).\n\n" .
                "• **મુખ્ય વિગતો:** `500+` ગ્લોબલ ક્લાયન્ટ્સ, `10k+` પાર્ટ્સ ડિલિવર્ડ, `24h` RFQ રિસ્પોન્સ અને અમારા લાઈવ કેટલોગમાં `{$prodCount}` એક્ટિવ પ્રોડક્ટ્સ ({$catCount} કેટેગરી) ઉપલબ્ધ છે.",
    ]);
    respond('about', $msg, [
        ['label' => 'View About Page',    'url' => '/merchant-brothers/about.php'],
        ['label' => 'Product Categories', 'action' => 'categories'],
        ['label' => 'Industries Served',  'action' => 'industries'],
        ['label' => 'Contact Support',    'action' => 'contact'],
    ], [], ['language' => $lang]);
}

if (preg_match('/\b(where\s+can\s+i\s+find|how\s+can\s+i\s+(?:request|get|submit|place|order)|how\s+to\s+(?:browse|navigate|find|request\s+a?\s*quot)|inquiry\s+process|quote\s+process|website\s+navigation)\b/i', $msgLower)) {
    $msg = "Here is how to navigate our platform and submit an inquiry:\n\n" .
           "• **Browse Products:** Open the [Products Catalog](/merchant-brothers/products.php) (`Products` in top menu) to filter by Category, Subcategory, Brand, or smart search.\n" .
           "• **Manufacturing Range:** Visit [Industrial Lighting Manufacturing](/merchant-brothers/manufacturing.php) to inspect flood lights, street lights, high-bay, and stadium lights.\n" .
           "• **Request a Quotation (RFQ):** Click **Request Quote** on any product card/page or open [Request Quote](/merchant-brothers/inquiry.php). Product details auto-fill, attachments up to 10MB (PDF/DOC/PNG/JPG) are supported, and our team prepares formal B2B quotes within 24 hours.\n" .
           "• **Direct Contact:** Call `{$site_phone}`, email `{$site_email}`, or visit our [Contact Page](/merchant-brothers/contact.php).";
    respond('navigation_help', $msg, [
        ['label' => 'Open Products Catalog', 'url' => '/merchant-brothers/products.php'],
        ['label' => 'Open Request Quote',    'url' => '/merchant-brothers/inquiry.php'],
        ['label' => 'Talk to Our Team',      'action' => 'human_support'],
    ], [], ['language' => $lang]);
}

$isBrandPhoenixContact = (strpos($msgLower, 'phoenix contact') !== false || strpos($msgLower, 'phoenix') !== false);
$hasExplicitContactIntent = preg_match('/\b(contact\s*(?:us|support|team|details|info|information|page|number)|phone|mobile|call|email|mail|address|location|office|headquarters|timings?|hours|schedule|whatsapp|kahan\s+(?:par|pe)?\s*hai|kahaan)\b|संपर्क|फोन|पता|कहाँ|સંપર્ક|ફોન|ક્યાં/iu', $msgLower)
    || (!$isBrandPhoenixContact && preg_match('/\bcontact\b/i', $msgLower));

if ($action === 'contact' || $hasExplicitContactIntent) {
    $handoff = mb_assistant_handoff_response(
        $context['active_product'],
        $lang,
        mb_assistant_t($lang, [
            'en' => "Here are our verified Merchant Brothers contact details and inquiry channels:",
            'hi' => "Merchant Brothers के सत्यापित संपर्क विवरण:",
            'hinglish' => "Merchant Brothers ke verified contact details aur inquiry channels:",
            'gu' => "Merchant Brothers ની ચકાસાયેલ સંપર્ક વિગતો અને સપોર્ટ ચેનલો:",
        ]),
        $site_phone,
        $site_email,
        $site_addr,
        $wa_base
    );
    respond('contact', $handoff['message'], $handoff['actions'], $handoff['data'], ['language' => $lang]);
}

if ($action === 'catalogs' || preg_match('/\b(catalog|catalogs|brochure|pdf|profile\s+download|company\s+profile)\b/i', $msgLower)) {
    $catalogs = [];
    if (file_exists(__DIR__ . '/assets/docs/company-profile-domestic.pdf')) {
        $catalogs[] = [
            'name' => 'Company Profile & Domestic Catalog (PDF)',
            'url'  => '/merchant-brothers/assets/docs/company-profile-domestic.pdf',
        ];
    }
    if (file_exists(__DIR__ . '/assets/docs/import-catalog.pdf')) {
        $catalogs[] = [
            'name' => 'Import Catalog (PDF)',
            'url'  => '/merchant-brothers/assets/docs/import-catalog.pdf',
        ];
    }
    if (file_exists(__DIR__ . '/assets/docs/merchantbrothers_Housing.pdf')) {
        $catalogs[] = [
            'name' => 'Manufacturing / Lighting Housing Catalog (PDF)',
            'url'  => '/merchant-brothers/assets/docs/merchantbrothers_Housing.pdf',
        ];
    }
    respond('catalogs', "Here are our official **Merchant Brothers PDF Catalogs** available for download:", $followup_suggested, ['catalogs' => $catalogs], ['language' => $lang]);
}

if ($action === 'categories' || preg_match('/^(?:show\s+|list\s+|all\s+|what\s+)?(?:product\s+)?categor(?:y|ies)\b|what\s+products\s+do\s+you\s+(?:sell|deal|offer|have)\b/i', trim($msgLower))) {
    $cards = [];
    foreach ($meta['categories'] as $c) {
        $cards[] = [
            'title' => $c['name'] . ' (' . (int)$c['product_count'] . ')',
            'desc'  => $c['description'] ?? '',
            'url'   => '/merchant-brothers/products.php?cat=' . urlencode((string)$c['slug']),
        ];
    }
    respond(
        'categories',
        "We currently offer **{$meta['active_count']} active industrial products** organized across **" . count($cards) . " main categories**:",
        $followup_suggested,
        ['categories' => $cards],
        ['language' => $lang]
    );
}

if ($action === 'industries' || preg_match('/\b(industries|industry|which\s+sectors|who\s+do\s+you\s+supply|dealing\s+with)\b/i', $msgLower)) {
    $inds = $meta['industries'];
    $msg  = "Merchant Brothers supplies industrial components to the following **specialized industries**:\n\n";
    foreach ($inds as $ind) {
        $msg .= "• **{$ind['name']}:** {$ind['description']}\n";
    }
    respond('industries', trim($msg), [
        ['label' => 'Browse Products Catalog', 'url' => '/merchant-brothers/products.php'],
        ['label' => 'Request a Quote',         'action' => 'quote'],
        ['label' => 'Talk to Our Team',        'action' => 'human_support'],
    ], [], ['language' => $lang]);
}

if ($action === 'manufacturing' || preg_match('/\b(manufactur|high\s*bay|stadium\s*light|dhurandhar|sudarshan|neo\s*series|back\s*choke|oval\s*lens|housing)\b/i', $msgLower)) {
    $msg = "Merchant Brothers operates an in-house **Industrial Lighting Manufacturing** division producing:\n\n" .
           "• **Flood Lights:** Premium Slim (`30W–200W`), Back Choke (`50W–400W`), Dhurandhar Series (`50W–200W`), Sudarshan Series (`50W–200W`), Neo Series (`30W–150W`)\n" .
           "• **Street Lights:** Oval Lens Model (`24W–100W`), Glass Model (`24W–180W`)\n" .
           "• **High Bay & Stadium Lights:** High Bay Glass/Lens (`100W–200W`), Stadium Light (`240W–960W`)";
    respond('manufacturing', $msg, [
        ['label' => 'View Manufacturing Page', 'url' => '/merchant-brothers/manufacturing.php'],
        ['label' => 'Search LED Lights',       'message' => 'LED light'],
        ['label' => 'Request Quote',           'url' => '/merchant-brothers/inquiry.php?category=Lighting'],
    ], [], ['language' => $lang]);
}

// ── 12. Buying / Request Quote Intent ───────────────────────────
if ($action === 'quote' || preg_match('/\b(request\s*(?:a\s*)?quote|quotation|rfq|want\s+to\s+buy|i\s+want\s+this|need\s+quote|price\s+quote)\b|कोटेशन|ખરીદવું|ક્વોટેશન/iu', $msgLower)) {
    $stripped = trim(preg_replace('/\b(i\s+want\s+to\s+buy|request\s*(?:a\s*)?quote(?:\s+for)?|need\s+(?:a\s+)?quote(?:\s+for)?|quotation(?:\s+for)?|rfq(?:\s+for)?|price\s+quote(?:\s+for)?|please|can\s+i\s+get)\b/i', '', $message));

    if ($stripped !== '' && mb_strlen($stripped, 'UTF-8') >= 2) {
        $qSearch = mb_search_products($pdo, mb_assistant_normalize_multilingual_query($stripped), ['limit' => 3, 'allow_fallback' => false]);
        if (!empty($qSearch['items'])) {
            $cards = array_map('mb_assistant_format_product_card', $qSearch['items']);
            $top   = $cards[0];
            $msg   = mb_assistant_t($lang, [
                'en' => "I can help you request a quotation for **{$top['name']}**" . (!empty($top['part_number']) ? " (Part #: `{$top['part_number']}`)" : '') . ". Would you like to proceed?",
                'hi' => "मैं **{$top['name']}**" . (!empty($top['part_number']) ? " (Part #: `{$top['part_number']}`)" : '') . " के लिए कोटेशन अनुरोध करने में आपकी मदद कर सकता हूँ। क्या आप आगे बढ़ना चाहेंगे?",
                'hinglish' => "Main **{$top['name']}**" . (!empty($top['part_number']) ? " (Part #: `{$top['part_number']}`)" : '') . " ke liye quotation request karne mein madad kar sakta hoon. Kya aap proceed karna chahenge?",
                'gu' => "હું **{$top['name']}**" . (!empty($top['part_number']) ? " (Part #: `{$top['part_number']}`)" : '') . " માટે ક્વોટેશન રિક્વેસ્ટ કરવામાં મદદ કરી શકું છું. શું તમે આગળ વધવા માંગો છો?",
            ]);
            respond(
                'quote_confirm_prompt',
                $msg,
                [
                    ['label' => 'Proceed to Request Quote', 'url' => $top['quote_url']],
                    ['label' => 'View Product Page',        'url' => $top['view_url']],
                    ['label' => 'Talk to Our Team',         'action' => 'human_support'],
                ],
                ['products' => $cards, 'quote_url' => $top['quote_url']],
                ['shown_products' => $cards, 'active_product' => $top, 'quote_flow' => ['awaiting_confirm' => true, 'product' => $top], 'language' => $lang]
            );
        }
    }

    if (!empty($context['active_product'])) {
        $ap  = $context['active_product'];
        $msg = mb_assistant_t($lang, [
            'en' => "I can help you request a quotation for **{$ap['name']}**" . (!empty($ap['part_number']) ? " (Part #: `{$ap['part_number']}`)" : '') . ". Would you like to proceed?",
            'hi' => "मैं **{$ap['name']}**" . (!empty($ap['part_number']) ? " (Part #: `{$ap['part_number']}`)" : '') . " के लिए कोटेशन अनुरोध करने में आपकी मदद कर सकता हूँ। क्या आप आगे बढ़ना चाहेंगे?",
            'hinglish' => "Main **{$ap['name']}**" . (!empty($ap['part_number']) ? " (Part #: `{$ap['part_number']}`)" : '') . " ke liye quotation request karne mein madad kar sakta hoon. Kya aap proceed karna chahenge?",
            'gu' => "હું **{$ap['name']}**" . (!empty($ap['part_number']) ? " (Part #: `{$ap['part_number']}`)" : '') . " માટે ક્વોટેશન રિક્વેસ્ટ કરવામાં મદદ કરી શકું છું. શું તમે આગળ વધવા માંગો છો?",
        ]);
        respond(
            'quote_confirm_prompt',
            $msg,
            [
                ['label' => 'Proceed to Request Quote', 'url' => $ap['quote_url']],
                ['label' => 'Talk to Our Team',         'action' => 'human_support'],
            ],
            ['products' => [$ap], 'quote_url' => $ap['quote_url']],
            ['quote_flow' => ['awaiting_confirm' => true, 'product' => $ap], 'language' => $lang]
        );
    }

    respond(
        'request_quote',
        "I can help you submit an official **Request for Quotation (RFQ)**. Which product or part number would you like a quote for? You can also open the general RFQ form directly below:",
        [
            ['label' => 'Open General RFQ Form', 'url' => '/merchant-brothers/inquiry.php'],
            ['label' => 'Find a Product First',  'action' => 'prompt_find_product'],
            ['label' => 'Talk to Our Team',      'action' => 'human_support'],
        ],
        ['quote_url' => '/merchant-brothers/inquiry.php'],
        ['language' => $lang]
    );
}

// ── 13. Conceptual Technical Questions ──────────────────────────
if ($message !== '') {
    $conceptAns = mb_assistant_handle_conceptual_question($pdo, $message, $lang);
    if ($conceptAns !== null) {
        $ctxOut = ['language' => $lang];
        if (!empty($conceptAns['cards'])) {
            $ctxOut['shown_products'] = $conceptAns['cards'];
            $ctxOut['active_product'] = $conceptAns['cards'][0];
        }
        respond($conceptAns['intent'], $conceptAns['message'], $conceptAns['actions'], ['products' => $conceptAns['cards']], $ctxOut);
    }
}

// ── 14. Intelligent Catalog Search & Application Recommendations ──
if ($message !== '') {
    $isNamedProductDetailQ = (bool)preg_match('/\b(what\s+is\s+.+\s+used\s+for|tell\s+me\s+(?:the\s+)?specs?|specifications?\s+(?:of|for)|details\s+(?:of|for)|explain\s+.+\s+in\s+simple|who\s+(?:makes|manufactures)\s+.+)\b/i', $message);
    $isRecommendation      = (bool)preg_match('/\b(recommend|suggest|suggestion|need\s+an?|looking\s+for|suitable\s+for|application|industrial\s+use|best\s+for|which\s+is\s+better|chahiye|chaahiye|joiye|batavo|batao|sujhao)\b|चाहिए|बताइए|સુઝાવ|જોઈએ/iu', $message);

    $translatedQuery = mb_assistant_normalize_multilingual_query($message);
    $cleanQuery      = preg_replace('/\b(can\s+you|could\s+you|please|recommend|suggest|me|show|find|give|tell|looking\s+for|i\s+need|we\s+need|do\s+you\s+(?:have|sell|offer|carry)|is\s+there|any|industrial\s+use|for\s+industrial|application|suitable\s+for|products?|items?|spares?|available|in\s+your\s+catalog|what\s+is|used\s+for|specifications?|specs?|details|of|in\s+simple\s+language|explain|who\s+makes|manufactures|chahiye|chaahiye|chahie|batao|bataye|bataiye|mujhe|mil\s+sakta\s+hai|kya|hai|hain|ka|ki|ke|joiye|chhe|che|batavo|aapso)\b/iu', ' ', $translatedQuery);
    $cleanQuery      = trim(preg_replace('/\s+/u', ' ', (string)$cleanQuery));
    if ($cleanQuery === '') {
        $cleanQuery = $translatedQuery;
    }

    $effectiveQuery = $cleanQuery;
    if (!empty($context['last_search']) && preg_match('/^\d+(?:\.\d+)?\s*(?:a|v|w|kw|hp|mm|cm|m|ft|bar|mah|l|ltr)?$/i', $cleanQuery)) {
        $effectiveQuery = $context['last_search'] . ' ' . $cleanQuery;
    }

    $search = mb_search_products($pdo, $effectiveQuery, [
        'limit'          => 5,
        'allow_fallback' => true,
    ]);

    if (!$search['is_fallback'] && !empty($search['items'])) {
        $cards = array_map('mb_assistant_format_product_card', $search['items']);
        $total = (int)$search['total'];
        $shown = count($cards);

        if ($isNamedProductDetailQ) {
            $ans = mb_assistant_handle_product_question($pdo, $cards[0], $message, $lang, $wa_url);
            $ans['actions'][] = ['label' => 'Talk to Our Team', 'action' => 'human_support'];
            respond(
                $ans['intent'],
                $ans['message'],
                $ans['actions'],
                ['products' => [$ans['active_product']]],
                ['shown_products' => $cards, 'active_product' => $ans['active_product'], 'last_search' => $effectiveQuery, 'language' => $lang]
            );
        }

        $hasPriceWord = (bool)preg_match('/\b(price|cost|rate|mrp|how\s+much|discount|stock|availability|keemat|kimat|bhav)\b|कीमत|भाव/iu', $message);
        $recState     = ['active' => false];

        if ($hasPriceWord) {
            $top = $cards[0];
            $msg = mb_assistant_t($lang, [
                'en' => "I found **{$top['name']}**" . (!empty($top['part_number']) ? " (Part #: `{$top['part_number']}`)" : '') . ". Live prices and stock levels are not listed publicly—please use **Request Quote** to receive a formal B2B quote within 24 hours.",
                'hi' => "**{$top['name']}**" . (!empty($top['part_number']) ? " (Part #: `{$top['part_number']}`)" : '') . " हमारे कैटलॉग में उपलब्ध है। कीमत और स्टॉक जानकारी के लिए **Request Quote** का उपयोग करें।",
                'hinglish' => "**{$top['name']}**" . (!empty($top['part_number']) ? " (Part #: `{$top['part_number']}`)" : '') . " hamare catalog mein listed hai. Exact price aur stock details website par public nahi hain — quotation ke liye **Request Quote** par click karein.",
                'gu' => "**{$top['name']}**" . (!empty($top['part_number']) ? " (Part #: `{$top['part_number']}`)" : '') . " અમારા કેટલોગમાં ઉપલબ્ધ છે. કિંમત અને સ્ટોકની માહિતી માટે **Request Quote** નો ઉપયોગ કરો.",
            ]);
        } elseif ($isRecommendation) {
            $analysis = mb_assistant_analyze_requirement($effectiveQuery);
            if (!$analysis['has_param']) {
                // Ask ONE domain-specific clarifying question while grounding with current DB matches
                $clarifyQ = mb_assistant_t($lang, [
                    'en'       => $analysis['clarify_en'],
                    'hi'       => $analysis['clarify_hi'],
                    'hinglish' => $analysis['clarify_hinglish'],
                    'gu'       => $analysis['clarify_gu'],
                ]);
                $recState = [
                    'active'      => true,
                    'domain'      => $analysis['domain'],
                    'base_query'  => $effectiveQuery,
                    'asked_param' => $analysis['asked_param'],
                ];
                $msg = mb_assistant_t($lang, [
                    'en'       => "{$clarifyQ}\n\nMeanwhile, here are matching options from our live catalog:",
                    'hi'       => "{$clarifyQ}\n\nतब तक हमारे लाइव कैटलॉग से ये संबंधित विकल्प देखें:",
                    'hinglish' => "{$clarifyQ}\n\nTab tak hamare live catalog se ye matching options dekhein:",
                    'gu'       => "{$clarifyQ}\n\nત્યાં સુધી અમારા લાઈવ કેટલોગમાંથી આ ઉપલબ્ધ વિકલ્પો જુઓ:",
                ]);
            } else {
                // Customer provided key requirement parameter (e.g., 16A, outdoor IP68, 24V DC, furnace high-temp)
                $top = $cards[0];
                $why = !empty($top['description']) ? " — *({$top['description']})*" : '';
                $msg = mb_assistant_t($lang, [
                    'en'       => "Based on your requirements, here " . ($shown > 1 ? "are **{$shown} verified catalog matches**" : "is a **verified catalog match**") . ". Top match: **{$top['name']}**{$why}",
                    'hi'       => "आपकी आवश्यकता के अनुसार हमारे लाइव कैटलॉग से **{$shown} उपयुक्त उत्पाद** मिले हैं। प्रमुख सुझाव: **{$top['name']}**।",
                    'hinglish' => "Aapki requirement ke hisaab se live catalog se **{$shown} verified product" . ($shown > 1 ? 's' : '') . "** mile hain. Top match: **{$top['name']}**.",
                    'gu'       => "તમારી જરૂરિયાત મુજબ અમારા લાઈવ કેટલોગમાંથી **{$shown} ચકાસાયેલ પ્રોડક્ટ્સ** મળ્યા છે. ટોચનો વિકલ્પ: **{$top['name']}**.",
                ]);
            }
        } elseif ($shown === 1) {
            $top = $cards[0];
            $msg = mb_assistant_t($lang, [
                'en' => "I found **{$top['name']}** in our catalog:",
                'hi' => "हमारे कैटलॉग में **{$top['name']}** मिला:",
                'hinglish' => "Hamare catalog mein **{$top['name']}** mila:",
                'gu' => "અમારા કેટલોગમાં **{$top['name']}** મળ્યું છે:",
            ]);
        } else {
            $msg = mb_assistant_t($lang, [
                'en' => "Found **{$total} matching product" . ($total > 1 ? 's' : '') . "**" . ($total > $shown ? " (showing top {$shown})" : '') . ". Let me know which one you'd like details for, or ask me to **compare them**:",
                'hi' => "कुल **{$total} उत्पाद** मिले हैं (शीर्ष {$shown} नीचे दिखाए गए हैं)। किस उत्पाद का विवरण, तुलना या कोटेशन चाहिए?",
                'hinglish' => "Total **{$total} matching products** mile hain (top {$shown} niche hain). Aap kisi product ke baare mein pooch sakte hain ya *\"compare these two\"* keh kar compare kar sakte hain:",
                'gu' => "કુલ **{$total} પ્રોડક્ટ્સ** મળ્યા છે (ટોચના {$shown} નીચે દર્શાવેલ છે). કયા પ્રોડક્ટની વિગત, સરખામણી કે ક્વોટેશન જોઈએ છે?",
            ]);
        }

        $viewAllUrl = '/merchant-brothers/products.php?q=' . urlencode($effectiveQuery);
        $actions = [
            ['label' => 'View All in Catalog', 'url'    => $viewAllUrl],
            ['label' => 'Request a Quote',     'action' => 'quote'],
            ['label' => 'Talk to Our Team',    'action' => 'human_support'],
        ];
        if ($shown >= 2) {
            array_unshift($actions, ['label' => 'Compare #1 & #2', 'message' => 'Compare 1 and 2']);
        }

        respond(
            $isRecommendation ? 'product_recommendation' : 'product_results',
            $msg,
            $actions,
            [
                'products'    => $cards,
                'search_term' => $effectiveQuery,
                'total'       => $total,
            ],
            [
                'shown_products'      => $cards,
                'active_product'      => $cards[0],
                'last_search'         => $effectiveQuery,
                'recommendation_flow' => $recState,
                'language'            => $lang,
            ]
        );
    }

    // ── 15. Not-Found / Human Support Handoff ───────────────────
    $relatedCards = [];
    if (!empty($search['items'])) {
        $highRel = array_values(array_filter($search['items'], fn($r) => (float)($r['_score'] ?? 0) >= 42.0));
        if (!empty($highRel)) {
            $relatedCards = array_map('mb_assistant_format_product_card', array_slice($highRel, 0, 3));
        }
    }

    $safeDisplayQuery = e($message);
    if (!empty($relatedCards)) {
        $lead = mb_assistant_t($lang, [
            'en' => "I couldn't confirm an exact catalog match for **\"{$safeDisplayQuery}\"** from our product database. Below are closely related products, or you can contact our team for assistance:",
            'hi' => "क्षमा करें, **\"{$safeDisplayQuery}\"** से बिल्कुल मेल खाने वाला उत्पाद हमारे डेटाबेस में नहीं मिला। नीचे संबंधित उत्पाद हैं, या आप हमारी टीम से संपर्क कर सकते हैं:",
            'hinglish' => "**\"{$safeDisplayQuery}\"** ka exact match catalog database mein nahi mila. Niche closely related products hain, ya aap hamari team se seedha sampark kar sakte hain:",
            'gu' => "**\"{$safeDisplayQuery}\"** માટે અમારા ડેટાબેઝમાં ચોક્કસ પ્રોડક્ટ મળ્યું નથી. નીચે સંબંધિત પ્રોડક્ટ્સ આપેલ છે અથવા તમે અમારી ટીમનો સંપર્ક કરી શકો છો:",
        ]);
        $handoff = mb_assistant_handoff_response($relatedCards[0], $lang, $lead, $site_phone, $site_email, $site_addr, $wa_base);
        respond(
            'no_exact_match_related',
            $handoff['message'],
            $handoff['actions'],
            ['products' => $relatedCards, 'handoff' => $handoff['data']['handoff']],
            ['shown_products' => $relatedCards, 'active_product' => $relatedCards[0], 'language' => $lang]
        );
    }

    $leadEmpty = mb_assistant_t($lang, [
        'en' => "I couldn't confirm this information for **\"{$safeDisplayQuery}\"** from our product database. You can contact our team for assistance:",
        'hi' => "**\"{$safeDisplayQuery}\"** के लिए हमारे उत्पाद डेटाबेस में जानकारी उपलब्ध नहीं है। सहायता के लिए आप हमारी टीम से संपर्क कर सकते हैं:",
        'hinglish' => "**\"{$safeDisplayQuery}\"** ke liye hamare product database mein koi verified jaankari nahi mili. Aap madad ke liye hamari team se sampark kar sakte hain:",
        'gu' => "**\"{$safeDisplayQuery}\"** માટે અમારા પ્રોડક્ટ ડેટાબેઝમાં માહિતી મળી નથી. મદદ માટે તમે અમારી ટીમનો સંપર્ક કરી શકો છો:",
    ]);
    $handoffEmpty = mb_assistant_handoff_response($context['active_product'], $lang, $leadEmpty, $site_phone, $site_email, $site_addr, $wa_base);

    respond(
        'no_match',
        $handoffEmpty['message'],
        $handoffEmpty['actions'],
        ['handoff' => $handoffEmpty['data']['handoff']],
        ['language' => $lang]
    );
}
