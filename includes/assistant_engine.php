<?php
/**
 * Merchant Brothers – Intelligent AI Assistant Knowledge, NLU & Context Engine
 *
 * Strictly grounded in live MySQL catalog/settings/industries data and verified
 * website content (about.php, contact.php, manufacturing.php, inquiry.php).
 */

require_once __DIR__ . '/search_engine.php';

/**
 * Loads live catalog metadata (categories, brands, industries, counts, contact settings)
 * using a self-invalidating snapshot cache verified against live DB timestamps/counts.
 */
function mb_assistant_load_catalog_meta(PDO $pdo): array
{
    $sigRow = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(MAX(updated_at), '') AS max_upd FROM products WHERE status = 'active'")->fetch(PDO::FETCH_ASSOC);
    $catSig = $pdo->query("SELECT COUNT(*) AS cnt FROM categories WHERE status = 'active'")->fetchColumn();
    $indSig = $pdo->query("SELECT COUNT(*) AS cnt FROM industries WHERE status = 'active'")->fetchColumn();
    $sig    = ($sigRow['cnt'] ?? 0) . '|' . ($sigRow['max_upd'] ?? '') . '|' . (int)$catSig . '|' . (int)$indSig;

    $cacheDir  = __DIR__ . '/../storage/cache';
    $cacheFile = $cacheDir . '/assistant_meta.json';

    if (is_file($cacheFile)) {
        $cached = json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($cached) && ($cached['sig'] ?? '') === $sig && !empty($cached['data'])) {
            return $cached['data'];
        }
    }

    $categories = $pdo->query(
        "SELECT c.id, c.name, c.slug, c.description, COUNT(p.id) AS product_count
         FROM categories c
         LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active'
         WHERE c.status = 'active'
         GROUP BY c.id
         ORDER BY c.sort_order ASC, c.name ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $brands = $pdo->query(
        "SELECT DISTINCT brand
         FROM products
         WHERE status = 'active' AND brand IS NOT NULL AND brand != '' AND brand != 'Standard Specification' AND brand != 'Not Verified'
         ORDER BY brand ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    $industries = $pdo->query(
        "SELECT name, description FROM industries WHERE status = 'active' ORDER BY sort_order ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $data = [
        'active_count' => (int)($sigRow['cnt'] ?? 0),
        'categories'   => $categories,
        'brands'       => $brands,
        'industries'   => $industries,
    ];

    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    @file_put_contents($cacheFile, json_encode(['sig' => $sig, 'data' => $data], JSON_UNESCAPED_UNICODE));

    return $data;
}

/**
 * Fetches full details of a single active product by ID.
 */
function mb_assistant_get_product_by_id(PDO $pdo, int $productId): ?array
{
    if ($productId <= 0) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT p.id, p.name, p.slug, p.brand, p.model, p.part_number, p.image, p.description,
                c.name AS category_name, c.slug AS category_slug,
                sc.name AS sub_category_name, sc.slug AS sub_category_slug
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         LEFT JOIN sub_categories sc ON sc.id = p.sub_category_id
         WHERE p.id = ? AND p.status = 'active'
         LIMIT 1"
    );
    $stmt->execute([$productId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Detects language ('gu', 'hi', 'hinglish', or 'en') cleanly from user message text.
 */
function mb_assistant_detect_language(string $text): string
{
    if (preg_match('/[\x{0A80}-\x{0AFF}]/u', $text)) {
        return 'gu';
    }
    if (preg_match('/[\x{0900}-\x{097F}]/u', $text)) {
        return 'hi';
    }

    $lower = ' ' . strtolower(preg_replace('/[^a-z0-9\s]/', ' ', $text)) . ' ';

    $gujaratiRoman = [
        ' kem ', ' cho ', ' chhe ', ' joiye ', ' shoo ', ' shu ', ' su ', ' batavo ',
        ' mahiti ', ' aapso ', ' tamari ', ' tamne ', ' maro ', ' aeno ', ' aeni ',
        ' biju ', ' pahelu ', ' ketla ', ' ketlu ', ' bhav ', ' kyare ', ' karvu ', ' madad '
    ];
    foreach ($gujaratiRoman as $kw) {
        if (strpos($lower, $kw) !== false) {
            return 'gu';
        }
    }

    $hinglishHits = 0;
    $hinglishWords = [
        ' kya ', ' hai ', ' hain ', ' chahiye ', ' chaahiye ', ' chahie ', ' batao ', ' bataye ',
        ' bataiye ', ' bata ', ' iska ', ' iske ', ' iski ', ' kaunsa ', ' kaun ', ' kitna ',
        ' kitne ', ' aur ', ' mujhe ', ' mil ', ' sakta ', ' kahan ', ' kaise ', ' namaste ',
        ' dusra ', ' doosra ', ' pehla ', ' pahla ', ' teesra ', ' tisra ', ' bhej ', ' bhejo ',
        ' keemat ', ' jaankari ', ' jankari ', ' madad ', ' sampark ', ' wala ', ' wali '
    ];
    foreach ($hinglishWords as $hw) {
        if (strpos($lower, $hw) !== false) {
            $hinglishHits++;
        }
    }
    if ($hinglishHits >= 1) {
        return 'hinglish';
    }

    return 'en';
}

/**
 * Picks localized message variant while keeping product identifiers untouched.
 */
function mb_assistant_t(string $lang, array $variants): string
{
    return $variants[$lang] ?? $variants['en'] ?? reset($variants);
}

/**
 * Maps common Hindi, Hinglish, and Gujarati product words into English industrial search keywords
 * without altering part numbers, brands, or numbers.
 */
function mb_assistant_normalize_multilingual_query(string $text): string
{
    $replacements = [
        // Devanagari Hindi
        'तापमान'   => 'temperature',
        'सेंसर'     => 'sensor',
        'पंखा'     => 'fan',
        'लाइट'     => 'light',
        'बत्ती'     => 'light',
        'प्लग'     => 'plug',
        'स्विच'    => 'switch',
        'सॉकेट'    => 'socket',
        'बैटरी'    => 'battery',
        'बेरिंग'    => 'bearing',
        'बेयरिंग'  => 'bearing',
        'वाल्व'     => 'valve',
        'पाइप'     => 'pipe',
        'तार'      => 'wire',
        'टेप'      => 'tape',
        'पाना'     => 'spanner',
        'रिले'     => 'relay',
        'कंपनी'    => 'company',

        // Gujarati
        'તાપમાન'   => 'temperature',
        'સેન્સર'    => 'sensor',
        'પંખો'     => 'fan',
        'લાઇટ'     => 'light',
        'પ્લગ'     => 'plug',
        'સ્વિચ'    => 'switch',
        'બેટરી'    => 'battery',
        'બેરિંગ'    => 'bearing',
        'વાલ્વ'     => 'valve',
        'પાઇપ'     => 'pipe',
        'ટેપ'      => 'tape',
        'સ્પાનર'   => 'spanner',
        'પાનું'    => 'spanner',

        // Romanized Hindi / Gujarati industrial nouns
        'pankha'   => 'fan',
        'pankho'   => 'fan',
        'batti'    => 'light',
        'roshni'   => 'light',
        'taapman'  => 'temperature',
        'tapman'   => 'temperature',
        'bijli'    => 'electrical',
        'chabi'    => 'spanner',
        'paana'    => 'spanner',
        'pana'     => 'spanner',
        'taar'     => 'wire',
        'gond'     => 'glue',
    ];

    $out = $text;
    foreach ($replacements as $src => $dst) {
        if (preg_match('/^[a-z0-9]+$/', $src)) {
            $out = preg_replace('/\b' . preg_quote($src, '/') . '\b/iu', $dst, (string)$out);
        } else {
            $out = str_ireplace($src, ' ' . $dst . ' ', (string)$out);
        }
    }

    return trim(preg_replace('/\s+/u', ' ', (string)$out));
}

/**
 * Parses verified technical specifications strictly from DB fields (no invented details).
 */
function mb_assistant_extract_specs(array $product): array
{
    $descRaw = trim(strip_tags((string)($product['description'] ?? '')));
    $specs   = [];
    $seenKey = [];

    $addSpec = function (string $label, string $val) use (&$specs, &$seenKey) {
        $label = trim($label);
        $val   = trim($val);
        if ($label === '' || $val === '' || $val === 'Not Verified' || $val === 'Standard Specification') {
            return;
        }
        $k = strtolower($label);
        if (isset($seenKey[$k])) {
            return;
        }
        $seenKey[$k] = true;
        $specs[] = ['label' => $label, 'value' => $val];
    };

    if (!empty($product['brand']) && $product['brand'] !== 'Standard Specification' && $product['brand'] !== 'Not Verified') {
        $addSpec('Brand', (string)$product['brand']);
    }
    if (!empty($product['part_number'])) {
        $addSpec('Part #', (string)$product['part_number']);
    }
    if (!empty($product['model']) && strcasecmp((string)$product['model'], (string)($product['part_number'] ?? '')) !== 0) {
        $addSpec('Model', (string)$product['model']);
    }

    // Parse pipe-delimited "Key: Value" pairs commonly stored in catalog descriptions
    $summarySentences = [];
    if ($descRaw !== '') {
        $segments = explode('|', $descRaw);
        foreach ($segments as $idx => $seg) {
            $seg = trim($seg);
            if ($seg === '') {
                continue;
            }
            if (preg_match('/^([A-Za-z0-9\s\/\(\)\-\.#]{2,28})\s*:\s*(.+)$/', $seg, $kv)) {
                $k = trim($kv[1]);
                $v = trim(rtrim($kv[2], '.'));
                if ($k !== '' && $v !== '' && strtolower($k) !== 'master id') {
                    $addSpec($k, $v);
                }
            } elseif ($idx === 0 || count($summarySentences) === 0) {
                $summarySentences[] = $seg;
            }
        }
    }

    // Parse inline key electrical/dimensional ratings strictly present in description prose
    if (empty($summarySentences) && $descRaw !== '') {
        $summarySentences[] = $descRaw;
    }
    $summaryText = trim(implode('. ', $summarySentences));
    if ($summaryText !== '' && mb_strlen($summaryText, 'UTF-8') > 130) {
        $summaryText = rtrim(mb_substr($summaryText, 0, 127, 'UTF-8')) . '...';
    }

    // Extract common numeric ratings verbatim if not already captured by Key: Value pairs
    $textToScan = ($product['name'] ?? '') . ' ' . $descRaw;
    if (!isset($seenKey['voltage']) && preg_match('/\b(\d+(?:\s*[-–]\s*\d+)?\s*V\s*(?:AC\/DC|AC|DC)?)\b/i', $textToScan, $m)) {
        $addSpec('Voltage', trim($m[1]));
    }
    if (!isset($seenKey['power']) && !isset($seenKey['wattage']) && preg_match('/\b(\d+(?:\.\d+)?\s*(?:W|kW|HP))\b/i', $textToScan, $m)) {
        $addSpec('Power', trim($m[1]));
    }
    if (!isset($seenKey['protection']) && preg_match('/\b(IP\d{2}(?:\/IP\d{2})?)\b/i', $textToScan, $m)) {
        $addSpec('Protection', strtoupper(trim($m[1])));
    }

    return [
        'short_description' => $summaryText,
        'full_description'  => $descRaw,
        'specs'             => array_slice($specs, 0, 6),
        'all_specs'         => $specs,
    ];
}

/**
 * Formats a database product row into a structured card payload with exact DB product name and verified links.
 */
function mb_assistant_format_product_card(array $product): array
{
    $parsed   = mb_assistant_extract_specs($product);
    $imgUrl   = product_image_url($product['image'] ?? '');
    $viewUrl  = !empty($product['slug'])
        ? '/merchant-brothers/product.php?slug=' . urlencode((string)$product['slug'])
        : '/merchant-brothers/product.php?id=' . (int)$product['id'];

    $bulkMoq  = product_bulk_moq(
        (int)$product['id'],
        (string)($product['part_number'] ?? ''),
        (string)($product['slug'] ?? ''),
        (string)($product['name'] ?? '')
    );

    $rfqParams = [
        'product'  => (string)$product['name'],
        'category' => (string)($product['category_name'] ?? ''),
        'brand'    => (string)($product['brand'] ?? ''),
        'part'     => (string)($product['part_number'] ?? $product['model'] ?? ''),
    ];
    if ($bulkMoq > 0) {
        $rfqParams['qty'] = $bulkMoq;
    }

    return [
        'id'               => (int)$product['id'],
        'name'             => (string)$product['name'], // Exact DB name
        'slug'             => (string)($product['slug'] ?? ''),
        'brand'            => (string)(!empty($product['brand']) ? $product['brand'] : 'Merchant Brothers Catalog'),
        'model'            => (string)($product['model'] ?? ''),
        'part_number'      => (string)($product['part_number'] ?? ''),
        'category'         => (string)($product['category_name'] ?? 'Industrial Supply'),
        'subcategory'      => (string)($product['sub_category_name'] ?? ''),
        'description'      => $parsed['short_description'],
        'full_description' => $parsed['full_description'],
        'specs'            => $parsed['specs'],
        'all_specs'        => $parsed['all_specs'],
        'bulk_moq'         => $bulkMoq,
        'image'            => $imgUrl,
        'view_url'         => $viewUrl,
        'quote_url'        => '/merchant-brothers/inquiry.php?' . http_build_query($rfqParams),
    ];
}

/**
 * Resolves ordinal or pronoun references ("second one", "this product", "iska model") against active context.
 */
function mb_assistant_resolve_context_product(string $message, array $context): array
{
    $shown = $context['shown_products'] ?? [];
    if (!is_array($shown)) {
        $shown = [];
    }
    $active = $context['active_product'] ?? ($shown[0] ?? null);

    $lower = mb_strtolower($message, 'UTF-8');

    $ordinalPatterns = [
        0 => '/\b(1st|first(?:\s+one)?|pehla|pahla|pahelu|number\s*1|#1)\b|पहला/u',
        1 => '/\b(2nd|second(?:\s+one)?|dusra|doosra|biju|number\s*2|#2)\b|दूसरा/u',
        2 => '/\b(3rd|third(?:\s+one)?|teesra|tisra|triju|number\s*3|#3)\b|तीसरा/u',
        3 => '/\b(4th|fourth(?:\s+one)?|chautha|chothu|number\s*4|#4)\b/u',
        4 => '/\b(5th|fifth(?:\s+one)?|panchva|last\s+one|number\s*5|#5)\b/u',
    ];

    foreach ($ordinalPatterns as $idx => $pat) {
        if (preg_match($pat, $lower) && isset($shown[$idx])) {
            return ['product' => $shown[$idx], 'explicit_ordinal' => true];
        }
    }

    $contextPronouns = '/\b(this\s+product|this\s+one|that\s+product|that\s+one|about\s+it|for\s+it|of\s+it|iska|iske|iski|isme|iss|aa\s+product|aenu|aeni|more\s+details|explain\s+this|explain\s+it)\b|इसका|इसके|इसकी|आ\s+प्रोडक्ट/u';
    if ($active && (preg_match($contextPronouns, $lower) || preg_match('/^(what\s+is\s+(its|the)\s+(model|part\s*number|sku|brand|manufacturer|category|price|spec)|aur\s+details|details\s+batao|model\??|part\s*number\??|brand\??|specs\??|specifications\??)/i', trim($lower)))) {
        return ['product' => $active, 'explicit_ordinal' => false];
    }

    return ['product' => null, 'explicit_ordinal' => false];
}

/**
 * Checks whether a query asks about a specific attribute (brand, part#, specs, suitability, explanation)
 * of a product already in focus, returning the grounded response or null if it's a fresh search.
 */
function mb_assistant_handle_product_question(PDO $pdo, array $prodMeta, string $message, string $lang, string $waUrl): array
{
    $dbRow = mb_assistant_get_product_by_id($pdo, (int)($prodMeta['id'] ?? 0));
    $card  = $dbRow ? mb_assistant_format_product_card($dbRow) : $prodMeta;

    $name    = $card['name'];
    $brand   = !empty($card['brand']) && $card['brand'] !== 'Standard Specification' ? $card['brand'] : 'Not specified in catalog (Standard Specification)';
    $model   = !empty($card['model']) ? $card['model'] : 'Not listed separately';
    $partNo  = !empty($card['part_number']) ? $card['part_number'] : 'Not listed';
    $cat     = trim($card['category'] . (!empty($card['subcategory']) ? ' → ' . $card['subcategory'] : ''));
    $desc    = $card['full_description'] ?? $card['description'] ?? '';
    $lower   = mb_strtolower($message, 'UTF-8');

    // Unavailable info checks: pricing, stock, warranty, delivery, GST, exact external certifications not in DB
    $asksUnavailable = preg_match('/\b(price|cost|rate|rates|amount|mrp|how\s+much|discount|stock|in\s+stock|availability|available\s+qty|delivery|shipping|lead\s+time|warranty|guarantee|guarantee|bhav|keemat|kimat|gst)\b|कीमत|भाव|स्टॉक/u', $lower);
    if ($asksUnavailable) {
        $msg = mb_assistant_t($lang, [
            'en' => "Live pricing, bulk discounts, and stock availability for **{$name}** (Part #: `{$partNo}`) are not listed publicly in the catalog.\n\nYou can request a formal B2B quotation and our team will respond within 24 hours.",
            'hi' => "**{$name}** (Part #: `{$partNo}`) की वर्तमान कीमत (price), बल्क डिस्काउंट और स्टॉक की जानकारी वेबसाइट पर उपलब्ध नहीं है।\n\nहमारी टीम 24 घंटे के भीतर आधिकारिक कोटेशन दे सकती है — क्या आप Request Quote फॉर्म पर जाना चाहेंगे?",
            'hinglish' => "**{$name}** (Part #: `{$partNo}`) ka exact price, discount aur live stock website par listed nahi hai.\n\nAap **Request Quote** ke zariye quotation mangwa sakte hain — Merchant Brothers team 24 hours ke andar reply degi.",
            'gu' => "**{$name}** (Part #: `{$partNo}`) ની કિંમત, બલ્ક ડિસ્કાઉન્ટ અને લાઈવ સ્ટોકની માહિતી કેટલોગમાં આપેલી નથી.\n\nતમે **Request Quote** દ્વારા ઓફિશિયલ ક્વોટેશન મેળવી શકો છો — અમારી ટીમ 24 કલાકમાં જવાબ આપશે.",
        ]);
        return [
            'intent'  => 'price_stock',
            'message' => $msg,
            'cards'   => [$card],
            'actions' => [
                ['label' => 'Request Quote for This Product', 'url' => $card['quote_url']],
                ['label' => 'View Product Page',            'url' => $card['view_url']],
                ['label' => 'Chat on WhatsApp',             'url' => $waUrl],
            ],
            'active_product' => $card,
        ];
    }

    // Check specific questions about missing attributes (e.g. "weight?", "warranty?", "dimensions?" if not present)
    $asksBrand = preg_match('/\b(brand|manufacturer|make|company|made\s+by|who\s+makes|kaun\s+banata|kaunsi\s+company)\b|ब्रांड|कंपनी/u', $lower);
    $asksPart  = preg_match('/\b(part\s*number|part\s*no|sku|model|code|item\s*code|model\s*kya)\b|पार्ट\s*नंबर|मॉडल/u', $lower);
    $asksExplain = preg_match('/\b(explain|simple\s+language|what\s+is\s+this|what\s+does\s+it\s+do|what\s+is\s+it\s+used|used\s+for|application|kya\s+kaam|kaise\s+use|samjhao|upyog|su\s+kaam)\b|समझा|क्या\s+है|उपयोग|શું\s+છે/u', $lower);
    $asksSpecs = preg_match('/\b(spec|specs|specification|specifications|technical|details|detail|dimensions|size|voltage|wattage|current|aur\s+details|mahiti|vibhag)\b|विवरण|स्पेसिफिकेशन|માહિતી/u', $lower);
    $asksSuitable = preg_match('/\b(suitable|compatible|compatibility|fit\s+for|work\s+with|chalta|sahi\s+hai)\b/u', $lower);

    if ($asksPart && !$asksBrand && !$asksSpecs && !$asksExplain) {
        $msg = mb_assistant_t($lang, [
            'en' => "Here are the verified identifiers for **{$name}**:\n• **Part Number / SKU:** `{$partNo}`\n• **Model:** `{$model}`\n• **Brand:** {$brand}",
            'hi' => "**{$name}** के सत्यापित विवरण:\n• **Part Number / SKU:** `{$partNo}`\n• **Model:** `{$model}`\n• **Brand:** {$brand}",
            'hinglish' => "**{$name}** ke verified details:\n• **Part Number / SKU:** `{$partNo}`\n• **Model:** `{$model}`\n• **Brand:** {$brand}",
            'gu' => "**{$name}** ની ચકાસાયેલ વિગતો:\n• **Part Number / SKU:** `{$partNo}`\n• **Model:** `{$model}`\n• **Brand:** {$brand}",
        ]);
    } elseif ($asksBrand && !$asksPart && !$asksSpecs) {
        $msg = mb_assistant_t($lang, [
            'en' => "**{$name}** is listed under:\n• **Brand / Manufacturer:** {$brand}\n• **Category:** {$cat}\n• **Part Number:** `{$partNo}`",
            'hi' => "**{$name}** का ब्रांड विवरण:\n• **Brand / Manufacturer:** {$brand}\n• **Category:** {$cat}\n• **Part Number:** `{$partNo}`",
            'hinglish' => "**{$name}** ka brand aur manufacturer:\n• **Brand:** {$brand}\n• **Category:** {$cat}\n• **Part Number:** `{$partNo}`",
            'gu' => "**{$name}** ની બ્રાન્ડ વિગત:\n• **Brand / Manufacturer:** {$brand}\n• **Category:** {$cat}\n• **Part Number:** `{$partNo}`",
        ]);
    } elseif ($asksSuitable) {
        $specLines = mb_assistant_format_spec_bullets($card);
        $msg = mb_assistant_t($lang, [
            'en' => "Based on our verified catalog specifications for **{$name}** (Part #: `{$partNo}`):\n{$specLines}\n\nAny application requirements beyond these listed specifications (such as custom mounting or system compatibility) are not detailed here—would you like our engineering team to confirm suitability for your setup?",
            'hi' => "**{$name}** (Part #: `{$partNo}`) के उपलब्ध स्पेसिफिकेशन:\n{$specLines}\n\nयदि आपकी एप्लीकेशन के लिए इससे अलग संगतता (compatibility) जांच की आवश्यकता है, तो कृपया हमारी इंजीनियरिंग टीम से संपर्क करें।",
            'hinglish' => "**{$name}** (Part #: `{$partNo}`) ke database specs:\n{$specLines}\n\nAgar aapko exact machine compatibility verify karni hai toh hamari engineering team aapki madad kar sakti hai.",
            'gu' => "**{$name}** (Part #: `{$partNo}`) ના ઉપલબ્ધ સ્પેસિફિકેશન:\n{$specLines}\n\nચોક્કસ એપ્લિકેશન અને કોમ્પેટિબિલિટીની ખાતરી માટે અમારી એન્જિનિયરિંગ ટીમનો સંપર્ક કરી શકો છો.",
        ]);
    } else {
        // Full verified product explanation + specifications
        $specLines = mb_assistant_format_spec_bullets($card);
        $descDisplay = $desc !== '' ? $desc : 'No extended description is listed in the database.';
        $intro = $asksExplain
            ? mb_assistant_t($lang, [
                'en' => "Here is a clear overview of **{$name}** based on our verified catalog record:",
                'hi' => "**{$name}** की सरल और सत्यापित जानकारी:",
                'hinglish' => "**{$name}** ki simple aur verified details:",
                'gu' => "**{$name}** ની સરળ અને ચકાસાયેલ માહિતી:",
            ])
            : mb_assistant_t($lang, [
                'en' => "Verified catalog details for **{$name}**:",
                'hi' => "**{$name}** का पूरा विवरण:",
                'hinglish' => "**{$name}** ki complete database details:",
                'gu' => "**{$name}** ની સંપૂર્ણ વિગત:",
            ]);

        $msg = "{$intro}\n" .
               "• **Category:** {$cat}\n" .
               "• **Brand:** {$brand}\n" .
               "• **Part Number / Model:** `{$partNo}`" . ($model !== 'Not listed separately' ? " (`{$model}`)" : '') . "\n" .
               "• **Description:** {$descDisplay}\n" .
               ($specLines !== '' ? $specLines : '') .
               ($card['bulk_moq'] > 0 ? "\n• **Order Policy:** Bulk Orders Only — Minimum Order Quantity (MOQ): **{$card['bulk_moq']} units**" : '');
    }

    return [
        'intent'         => 'product_detail',
        'message'        => trim($msg),
        'cards'          => [$card],
        'actions'        => [
            ['label' => 'View Product Page', 'url' => $card['view_url']],
            ['label' => 'Request Quote',     'url' => $card['quote_url']],
            ['label' => 'Find Similar Parts', 'action' => 'similar_active'],
        ],
        'active_product' => $card,
    ];
}

/**
 * Formats extracted DB specs cleanly into bullet lines.
 */
function mb_assistant_format_spec_bullets(array $card): string
{
    $lines = [];
    foreach (($card['all_specs'] ?? $card['specs'] ?? []) as $sp) {
        if (in_array($sp['label'], ['Brand', 'Part #', 'Model'], true)) {
            continue;
        }
        $lines[] = "• **{$sp['label']}:** {$sp['value']}";
    }
    return implode("\n", $lines);
}

/**
 * Handles common general engineering / industrial concept questions naturally,
 * separating general technical explanation from verified catalog matches.
 */
function mb_assistant_handle_conceptual_question(PDO $pdo, string $message, string $lang): ?array
{
    $lower = mb_strtolower($message, 'UTF-8');
    $isConceptQuestion = preg_match('/\b(difference\s+between|what\s+is\s+the\s+difference|how\s+does|what\s+is\s+(?:an?\s+)?(?:solenoid|pneumatic|rtd(?:\s+pt100)?|pt100(?:\s+rtd)?|vfd|plc|smps|mccb|contactor|relay|viton|collet)(?:\s+valve|\s+sensor|\s+fkm|\s+power\s+supply)?[\s\?\.]*$|explain\s+(?:solenoid|pneumatic|rtd|pt100|vfd|plc|smps|mccb)\b)/i', trim($lower));

    if (!$isConceptQuestion) {
        return null;
    }

    $explanation = '';
    $searchSeed  = '';

    if (strpos($lower, 'solenoid') !== false && strpos($lower, 'pneumatic') !== false) {
        $explanation = mb_assistant_t($lang, [
            'en' => "**General Technical Explanation:**\n• A **Pneumatic Valve** controls compressed air flow/pressure in a pneumatic circuit (using manual levers, air pilots, mechanical rollers, or electrical coils).\n• A **Solenoid Valve** is an electromechanically actuated valve that uses an electric coil (e.g., 24V DC) to open or close air, gas, or fluid flow—so a *pneumatic solenoid valve* is a pneumatic valve driven by an electrical solenoid coil.",
            'hinglish' => "**General Technical Explanation:**\n• **Pneumatic Valve** compressed air ke flow aur direction ko control karta hai.\n• **Solenoid Valve** mein ek electric coil hoti hai (jaise 24V DC) jo electrical signal milne par valve ko automatically open/close karti hai.",
            'hi' => "**सामान्य तकनीकी जानकारी:**\n• **न्यूमैटिक वाल्व (Pneumatic Valve)** सिस्टम में संपीड़ित हवा (compressed air) के प्रवाह को नियंत्रित करता है।\n• **सोलेनॉइड वाल्व (Solenoid Valve)** एक इलेक्ट्रिक कॉइल (जैसे 24V DC) की मदद से वाल्व को स्वचालित रूप से खोलता या बंद करता है।",
            'gu' => "**સામાન્ય ટેકનિકલ સમજૂતી:**\n• **ન્યુમેટિક વાલ્વ (Pneumatic Valve)** કમ્પ્રેસ્ડ એરના ફ્લોને કંટ્રોલ કરે છે.\n• **સોલેનોઇડ વાલ્વ (Solenoid Valve)** ઇલેક્ટ્રિક કોઇલ (જેમ કે 24V DC) દ્વારા સિગ્નલ મળતા ઓટોમેટિક ખુલે છે અથવા બંધ થાય છે.",
        ]);
        $searchSeed = 'solenoid valve';
    } elseif (strpos($lower, 'rtd') !== false || strpos($lower, 'pt100') !== false) {
        $explanation = "**General Technical Explanation:**\nAn **RTD (Resistance Temperature Detector)** such as **PT100** measures industrial temperature via predictable electrical resistance change in a platinum element (`100 Ω` at `0°C`). A *Duplex* RTD contains two independent sensing elements in one probe for redundancy or dual controllers.";
        $searchSeed  = 'PT100 RTD';
    } elseif (strpos($lower, 'vfd') !== false) {
        $explanation = "**General Technical Explanation:**\nA **VFD (Variable Frequency Drive / AC Drive)** controls the speed, torque, and soft starting of an AC induction motor by varying the frequency and voltage supplied to the motor.";
        $searchSeed  = 'VFD';
    } elseif (strpos($lower, 'smps') !== false) {
        $explanation = "**General Technical Explanation:**\nAn **SMPS (Switched-Mode Power Supply)** efficiently converts AC mains input (such as 230V AC) into regulated DC output (commonly `24V DC` or `12V DC`) for PLCs, sensors, relays, and LED loads.";
        $searchSeed  = 'SMPS power supply';
    } elseif (strpos($lower, 'plc') !== false) {
        $explanation = "**General Technical Explanation:**\nA **PLC (Programmable Logic Controller)** is a rugged industrial computer that reads input sensors/switches and executes real-time logic to control relays, valves, drives, and automated machinery.";
        $searchSeed  = 'PLC';
    } elseif (strpos($lower, 'mccb') !== false) {
        $explanation = "**General Technical Explanation:**\nAn **MCCB (Molded Case Circuit Breaker)** protects industrial electrical circuits against overloads and short-circuit faults, typically handling higher current ratings (e.g., 100A–630A+) than miniature MCBs.";
        $searchSeed  = 'MCCB breaker';
    } elseif (strpos($lower, 'viton') !== false) {
        $explanation = "**General Technical Explanation:**\n**Viton (FKM)** is a high-performance fluoroelastomer rubber known for resistance to high temperatures, oils, fuels, and industrial chemicals compared to standard NBR seals.";
        $searchSeed  = 'Viton FKM';
    }

    if ($explanation === '') {
        return null;
    }

    $searchRes = mb_search_products($pdo, $searchSeed, ['limit' => 3, 'allow_fallback' => false]);
    $cards     = array_map('mb_assistant_format_product_card', $searchRes['items']);

    $msg = $explanation;
    if (!empty($cards)) {
        $msg .= "\n\n**Verified Matching Products in Our Catalog:**";
    }

    return [
        'intent'  => 'technical_concept',
        'message' => $msg,
        'cards'   => $cards,
        'actions' => [
            ['label' => 'Browse All Products', 'url' => '/merchant-brothers/products.php?q=' . urlencode($searchSeed)],
            ['label' => 'Request a Quote',     'action' => 'quote'],
        ],
    ];
}


/**
 * Re-hydrates and validates conversation context strictly against live MySQL product records.
 * Prevents context spoofing, injected URLs, or stale client-crafted product attributes.
 */
function mb_assistant_sanitize_context(PDO $pdo, array $rawContext): array
{
    $clean = [
        'shown_products'      => [],
        'active_product'      => null,
        'last_search'         => '',
        'language'            => in_array($rawContext['language'] ?? '', ['en', 'hi', 'hinglish', 'gu'], true) ? $rawContext['language'] : 'en',
        'has_greeted'         => !empty($rawContext['has_greeted']),
        'quote_flow'          => ['awaiting_confirm' => false, 'product' => null],
        'recommendation_flow' => null,
        'comparison_flow'     => null,
    ];

    if (!empty($rawContext['last_search']) && is_string($rawContext['last_search'])) {
        $clean['last_search'] = trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $rawContext['last_search']), 0, 120, 'UTF-8'));
    }

    // Re-hydrate shown_products exclusively by active DB IDs
    $hydratedById = [];
    if (!empty($rawContext['shown_products']) && is_array($rawContext['shown_products'])) {
        foreach (array_slice($rawContext['shown_products'], 0, 6) as $sp) {
            $id = is_array($sp) ? (int)($sp['id'] ?? 0) : 0;
            if ($id > 0 && !isset($hydratedById[$id])) {
                $row = mb_assistant_get_product_by_id($pdo, $id);
                if ($row) {
                    $card = mb_assistant_format_product_card($row);
                    $hydratedById[$id] = $card;
                    $clean['shown_products'][] = $card;
                }
            }
        }
    }

    if (!empty($rawContext['active_product']) && is_array($rawContext['active_product'])) {
        $aid = (int)($rawContext['active_product']['id'] ?? 0);
        if ($aid > 0) {
            if (isset($hydratedById[$aid])) {
                $clean['active_product'] = $hydratedById[$aid];
            } else {
                $row = mb_assistant_get_product_by_id($pdo, $aid);
                if ($row) {
                    $clean['active_product'] = mb_assistant_format_product_card($row);
                }
            }
        }
    }

    if (!empty($rawContext['quote_flow']) && is_array($rawContext['quote_flow']) && !empty($rawContext['quote_flow']['awaiting_confirm'])) {
        $qid = (int)($rawContext['quote_flow']['product']['id'] ?? 0);
        if ($qid > 0) {
            $qRow = mb_assistant_get_product_by_id($pdo, $qid);
            if ($qRow) {
                $clean['quote_flow'] = [
                    'awaiting_confirm' => true,
                    'product'          => mb_assistant_format_product_card($qRow),
                ];
            }
        } elseif ($clean['active_product']) {
            $clean['quote_flow'] = [
                'awaiting_confirm' => true,
                'product'          => $clean['active_product'],
            ];
        }
    }

    if (!empty($rawContext['recommendation_flow']) && is_array($rawContext['recommendation_flow']) && !empty($rawContext['recommendation_flow']['active'])) {
        $rf = $rawContext['recommendation_flow'];
        $clean['recommendation_flow'] = [
            'active'      => true,
            'domain'      => preg_replace('/[^a-z_]/', '', (string)($rf['domain'] ?? 'general')),
            'base_query'  => trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', (string)($rf['base_query'] ?? '')), 0, 120, 'UTF-8')),
            'asked_param' => preg_replace('/[^a-z_]/', '', (string)($rf['asked_param'] ?? '')),
        ];
    }

    return $clean;
}

/**
 * Resolves 2-3 verified DB products for comparison and returns comparison summary + matrix,
 * or asks a targeted clarification question when candidates are ambiguous.
 */
function mb_assistant_handle_comparison(PDO $pdo, string $message, array $context, string $lang): ?array
{
    $lower = mb_strtolower(trim($message), 'UTF-8');

    $isCompareTrigger = (bool)preg_match(
        '/\b(compare|comparison|versus|vs\.?|which\s+one\s+is\s+(?:different|better)|how\s+do\s+they\s+differ|compare\s+these|compare\s+them|farak\s+kya|in\s+dono|donon\s+mein)\b|तुलना|ફરક|સરખામણી/iu',
        $lower
    );

    // Also detect "difference between A and B" when referencing context ("these"/"them") or specific SKUs/products,
    // while yielding generic educational questions ("difference between a solenoid valve and a pneumatic valve") to conceptual handler.
    $isDiffPhrase = (bool)preg_match('/\b(difference\s+between|what\s+is\s+the\s+difference)\b/i', $lower);
    if ($isDiffPhrase && !$isCompareTrigger) {
        if (preg_match('/\b(these|them|both|1st|2nd|first|second|sm1223|6204|6205|6es7|uniq|pt100|plug|bopp|raptor|lovejoy)\b/i', $lower)) {
            $isCompareTrigger = true;
        }
    }

    if (!$isCompareTrigger) {
        return null;
    }

    $shown      = $context['shown_products'] ?? [];
    $selected   = [];
    $seenIds    = [];

    $addProduct = function (array $card) use (&$selected, &$seenIds) {
        $id = (int)$card['id'];
        if ($id > 0 && !isset($seenIds[$id]) && count($selected) < 3) {
            $seenIds[$id] = true;
            $selected[]   = $card;
        }
    };

    // Case A: Contextual / ordinal selection ("compare these two", "which one is different?", "compare #1 and #2")
    $usesContextPronoun = (bool)preg_match('/\b(these(?:\s+two|\s+three)?|them|both|all\s+of\s+them|which\s+one\s+is\s+different|how\s+do\s+they\s+differ)\b/i', $lower);
    preg_match_all('/(?:#|number\s*)(\d)|\b(1st|first|2nd|second|3rd|third|4th|fourth|pehla|dusra|doosra|teesra)\b/i', $lower, $ordMatches);

    $ordMap = ['1' => 0, '1st' => 0, 'first' => 0, 'pehla' => 0, '2' => 1, '2nd' => 1, 'second' => 1, 'dusra' => 1, 'doosra' => 1, '3' => 2, '3rd' => 2, 'third' => 2, 'teesra' => 2, '4' => 3, '4th' => 3, 'fourth' => 3];
    if (!empty($ordMatches[0])) {
        foreach ($ordMatches[0] as $rawOrd) {
            $k = strtolower(preg_replace('/^(?:#|number\s*)/i', '', trim($rawOrd)));
            if (isset($ordMap[$k]) && isset($shown[$ordMap[$k]])) {
                $addProduct($shown[$ordMap[$k]]);
            }
        }
    } elseif ($usesContextPronoun && count($shown) >= 2) {
        foreach (array_slice($shown, 0, 3) as $sp) {
            $addProduct($sp);
        }
    }

    // Case B: Named products in query ("compare Siemens SM1223 and another PLC module", "compare 6204-2Z/VA228 vs 6205-2Z/VA201")
    $ambiguousNote = '';
    if (count($selected) < 2) {
        $cleaned = preg_replace('/\b(can\s+you|please|compare|comparison(?:\s+of|\s+between)?|what\s+is\s+the\s+difference\s+between|difference\s+between|which\s+one\s+is\s+different\s+(?:between|in)?|between|products?|items?|donon\s+ko|karo|batao)\b/iu', ' ', $message);
        $cleaned = trim(preg_replace('/\s+/u', ' ', (string)$cleaned));

        // Split clauses around vs / versus / and / with / aur / , / &
        $clauses = preg_split('/\s+(?:vs\.?|versus|and|with|aur)\s+|\s*[,&]\s*/iu', $cleaned);
        $clauses = array_values(array_filter(array_map('trim', $clauses ?: []), fn($c) => mb_strlen($c, 'UTF-8') >= 2));

        if (count($clauses) >= 2) {
            foreach (array_slice($clauses, 0, 3) as $clause) {
                $isAnother = (bool)preg_match('/\b(another|other|second|different|similar|alternate)\b/i', $clause);
                $qClause   = trim(preg_replace('/\b(another|other|second|different|any)\b/i', ' ', $clause));
                if ($qClause === '') {
                    $qClause = $clause;
                }

                $sr = mb_search_products($pdo, mb_assistant_normalize_multilingual_query($qClause), [
                    'exclude_ids'    => array_keys($seenIds),
                    'limit'          => 5,
                    'allow_fallback' => false,
                ]);

                if (!empty($sr['items'])) {
                    // If user wrote explicit "another X" or clause has clear top winner, pick top distinct match
                    $topItem = $sr['items'][0];
                    $topCard = mb_assistant_format_product_card($topItem);
                    $addProduct($topCard);
                }
            }
        } elseif (count($clauses) === 1) {
            // Single term given with "compare" (e.g. "compare SKF bearings" or "compare LED flood lights")
            $sr = mb_search_products($pdo, mb_assistant_normalize_multilingual_query($clauses[0]), [
                'limit'          => 4,
                'allow_fallback' => false,
            ]);
            if (count($sr['items']) >= 2 && count($sr['items']) <= 3) {
                foreach ($sr['items'] as $it) {
                    $addProduct(mb_assistant_format_product_card($it));
                }
            } elseif (count($sr['items']) > 3) {
                // Ambiguous broad category/query: show numbered candidates and ask customer to select
                $candidates = array_map('mb_assistant_format_product_card', array_slice($sr['items'], 0, 4));
                $msg = mb_assistant_t($lang, [
                    'en' => "I found multiple matching products for **\"{$clauses[0]}\"**. Which 2 or 3 would you like to compare? You can reply like *\"Compare 1 and 2\"* or name the exact part numbers:",
                    'hinglish' => "**\"{$clauses[0]}\"** ke liye kai products mile hain. Aap kin 2 ya 3 products ko compare karna chahte hain? Jaise *\"Compare 1 and 2\"* likh kar batayein:",
                    'hi' => "**\"{$clauses[0]}\"** के लिए कई उत्पाद मिले हैं। आप किन 2 या 3 उत्पादों की तुलना करना चाहेंगे? जैसे *\"Compare 1 and 2\"* लिखें:",
                    'gu' => "**\"{$clauses[0]}\"** માટે ઘણા પ્રોડક્ટ્સ મળ્યા છે. તમે કયા 2 કે 3 પ્રોડક્ટ્સની સરખામણી કરવા માંગો છો? જેમ કે *\"Compare 1 and 2\"* લખો:",
                ]);
                return [
                    'intent'   => 'comparison_clarify',
                    'message'  => $msg,
                    'cards'    => $candidates,
                    'actions'  => [
                        ['label' => 'Compare #1 and #2', 'message' => 'Compare 1 and 2'],
                        ['label' => 'Compare All Shown', 'message' => 'Compare these'],
                    ],
                    'shown_products' => $candidates,
                ];
            }
        }
    }

    if (count($selected) < 2) {
        $msg = mb_assistant_t($lang, [
            'en' => "Please specify at least **two products or part numbers** you would like to compare (for example: *\"Compare 6204-2Z/VA228 and 6205-2Z/VA201\"* or *\"Compare Siemens SM1223 and Series 7 PLC\"*).",
            'hinglish' => "Kripya kam se kam **2 products ya part numbers** batayein jinhe compare karna hai (jaise: *\"Compare 6204-2Z/VA228 and 6205-2Z/VA201\"*).",
            'hi' => "कृपया तुलना करने के लिए कम से कम **दो उत्पाद या पार्ट नंबर** बताएं (उदाहरण: *\"Compare 6204-2Z/VA228 and 6205-2Z/VA201\"*)।",
            'gu' => "સરખામણી કરવા માટે કૃપા કરીને ઓછામાં ઓછા **બે પ્રોડક્ટ્સ અથવા પાર્ટ નંબર** જણાવો (ઉદાહરણ: *\"Compare 6204-2Z/VA228 and 6205-2Z/VA201\"*).",
        ]);
        return [
            'intent'   => 'comparison_clarify',
            'message'  => $msg,
            'cards'    => $selected,
            'actions'  => [
                ['label' => 'Compare SKF Bearings',   'message' => 'Compare 6204-2Z/VA228 and 6205-2Z/VA201'],
                ['label' => 'Compare Siemens PLCs',   'message' => 'Compare Siemens SM1223 and Series 7 PLC'],
                ['label' => 'Compare Plug Tops (6A/16A)', 'message' => 'Compare PLUG-TOP-3P-6A and PLUG-TOP-3P-16A'],
            ],
            'shown_products' => !empty($selected) ? $selected : $shown,
        ];
    }

    // Build unified specification comparison matrix strictly from DB attributes (never invent missing fields)
    $allSpecLabels = [];
    foreach ($selected as $card) {
        foreach ($card['all_specs'] as $sp) {
            $lbl = $sp['label'];
            if (in_array($lbl, ['Brand', 'Part #', 'Model'], true)) {
                continue;
            }
            $allSpecLabels[$lbl] = true;
        }
    }

    $specMatrix = [];
    $diffNotes  = [];

    // Core metadata rows
    $coreRows = [
        'Brand'          => array_map(fn($c) => $c['brand'] ?: 'Not listed', $selected),
        'Part Number'    => array_map(fn($c) => $c['part_number'] ?: 'Not listed', $selected),
        'Model'          => array_map(fn($c) => $c['model'] ?: 'Not listed', $selected),
        'Category'       => array_map(fn($c) => $c['category'] . ($c['subcategory'] ? ' (' . $c['subcategory'] . ')' : ''), $selected),
    ];

    foreach ($coreRows as $label => $vals) {
        $specMatrix[] = ['label' => $label, 'values' => $vals];
        if (count(array_unique($vals)) > 1) {
            $diffNotes[] = "**{$label}:** " . implode(' vs ', $vals);
        }
    }

    foreach (array_keys($allSpecLabels) as $spLabel) {
        $vals = [];
        foreach ($selected as $card) {
            $foundVal = 'Not listed';
            foreach ($card['all_specs'] as $sp) {
                if ($sp['label'] === $spLabel) {
                    $foundVal = $sp['value'];
                    break;
                }
            }
            $vals[] = $foundVal;
        }
        $specMatrix[] = ['label' => $spLabel, 'values' => $vals];
        if (count(array_unique($vals)) > 1) {
            $diffNotes[] = "**{$spLabel}:** " . implode(' vs ', $vals);
        }
    }

    $namesList = implode(' vs ', array_map(fn($c) => "**{$c['name']}**", $selected));
    $diffText  = !empty($diffNotes)
        ? implode("\n", array_map(fn($d) => "• {$d}", array_slice($diffNotes, 0, 6)))
        : "• Listed core specifications are closely aligned across these models; check each product's full description below.";

    $intro = mb_assistant_t($lang, [
        'en' => "Here is a verified side-by-side comparison of {$namesList} using only details available in our database:\n\n**Key Differences:**\n{$diffText}",
        'hinglish' => "{$namesList} ka verified database comparison niche diya gaya hai:\n\n**Mukhya Antar (Key Differences):**\n{$diffText}",
        'hi' => "{$namesList} की सत्यापित तुलना (केवल डेटाबेस में उपलब्ध विवरण के आधार पर):\n\n**मुख्य अंतर:**\n{$diffText}",
        'gu' => "{$namesList} ની ચકાસાયેલ સરખામણી (માત્ર ડેટાબેઝમાં ઉપલબ્ધ વિગતો મુજબ):\n\n**મુખ્ય તફાવત:**\n{$diffText}",
    ]);

    return [
        'intent'         => 'product_comparison',
        'message'        => $intro,
        'cards'          => $selected,
        'comparison'     => [
            'products'  => $selected,
            'spec_rows' => $specMatrix,
        ],
        'actions'        => [
            ['label' => 'Request Quote (#1)', 'url' => $selected[0]['quote_url']],
            ['label' => 'Request Quote (#2)', 'url' => $selected[1]['quote_url']],
            ['label' => 'Talk to Our Team',   'action' => 'human_support'],
        ],
        'shown_products' => $selected,
        'active_product' => $selected[0],
    ];
}

/**
 * Detects application domain & whether key technical parameter is present,
 * enabling smart single-question clarification and grounded spec matching.
 */
function mb_assistant_analyze_requirement(string $query): array
{
    $lower = mb_strtolower($query, 'UTF-8');

    $hasTemp     = (bool)preg_match('/\b\d+\s*(?:°?\s*[cf]|deg|degree|high\s*temp|extreme\s*temp)/i', $lower);
    $hasVoltWatt = (bool)preg_match('/\b\d+\s*(?:v|volt|vac|vdc|w|watt|kw|hp)\b/i', $lower);
    $hasCurrent  = (bool)preg_match('/\b\d+\s*(?:a|amp|amps|ampere)\b/i', $lower);
    $hasPressure = (bool)preg_match('/\b\d+\s*(?:bar|psi|pa|kpa|mpa|pn\d+)\b/i', $lower);
    $hasSize     = (bool)preg_match('/\b\d+(?:\.\d+)?\s*(?:mm|cm|m|mtr|inch|in|dn\d+|sq\.?mm)\b/i', $lower);
    $hasEnv      = (bool)preg_match('/\b(outdoor|indoor|ip65|ip66|ip67|ip68|waterproof|chemical|furnace|oven|kiln|food\s*grade|atex)\b/i', $lower);

    if (preg_match('/\b(temperature|temp|rtd|pt100|thermocouple)\b/i', $lower)) {
        return ['domain' => 'temperature', 'has_param' => $hasTemp || $hasSize, 'asked_param' => 'temperature',
                'clarify_en' => 'Which temperature range do you need?',
                'clarify_hi' => 'आपको किस तापमान रेंज (temperature range) की आवश्यकता है?',
                'clarify_hinglish' => 'Aapko kitni temperature range chahiye?',
                'clarify_gu' => 'તમારે કેટલી તાપમાન રેન્જ (temperature range) જોઈએ છે?'];
    }
    if (preg_match('/\b(plug|socket|switch|breaker|mccb|contactor)\b/i', $lower)) {
        return ['domain' => 'electrical_rating', 'has_param' => $hasCurrent || $hasVoltWatt, 'asked_param' => 'current',
                'clarify_en' => 'What current (Amps) or voltage rating do you require (e.g., 6A, 16A, 20A, or 230V)?',
                'clarify_hi' => 'आपको कितनी करंट (Amps) या वोल्टेज रेटिंग (जैसे 6A, 16A, 20A) चाहिए?',
                'clarify_hinglish' => 'Aapko kitne Ampere (6A, 16A, 20A) ya voltage rating chahiye?',
                'clarify_gu' => 'તમારે કેટલા એમ્પિયર (6A, 16A, 20A) કે વોલ્ટેજ રેટિંગ જોઈએ છે?'];
    }
    if (preg_match('/\b(led|light|lighting|flood|street|lamp|batten)\b/i', $lower)) {
        return ['domain' => 'lighting', 'has_param' => $hasVoltWatt || $hasEnv, 'asked_param' => 'wattage_env',
                'clarify_en' => 'What wattage or installation environment (indoor/outdoor or IP rating) do you need?',
                'clarify_hi' => 'आपको कितनी वॉट क्षमता (wattage) या इनडोर/आउटडोर सुरक्षा (IP रेटिंग) चाहिए?',
                'clarify_hinglish' => 'Aapko kitne Watt ya kis environment (indoor/outdoor, IP65/IP68) ke liye light chahiye?',
                'clarify_gu' => 'તમારે કેટલા વોટ (Watt) અથવા કયા ઉપયોગ (ઇન્ડોર/આઉટડોર, IP68) માટે લાઇટ જોઈએ છે?'];
    }
    if (preg_match('/\b(solenoid|valve|pump|cylinder|pneumatic|regulator)\b/i', $lower)) {
        return ['domain' => 'fluid_pressure', 'has_param' => $hasPressure || $hasVoltWatt || $hasSize, 'asked_param' => 'voltage_pressure',
                'clarify_en' => 'Which fluid/medium, operating pressure, or coil voltage (e.g., 24V DC / 230V AC) do you need?',
                'clarify_hi' => 'आपको किस माध्यम (हवा/गैस/पानी), प्रेशर या कॉइल वोल्टेज (जैसे 24V DC) की आवश्यकता है?',
                'clarify_hinglish' => 'Aapko kis medium (air/gas/chemical), pressure ya coil voltage (jaise 24V DC) ke liye chahiye?',
                'clarify_gu' => 'તમારે કયા મીડિયમ (હવા/ગેસ/કેમિકલ), પ્રેશર કે કોઇલ વોલ્ટેજ (જેમ કે 24V DC) માટે જોઈએ છે?'];
    }
    if (preg_match('/\b(bearing|collet|seal|oring|o-ring|cord|spanner|pipe|sheet|mesh|hose|bellow)\b/i', $lower)) {
        return ['domain' => 'mechanical_size', 'has_param' => $hasSize || $hasTemp || $hasEnv, 'asked_param' => 'size_temp',
                'clarify_en' => 'Which dimensions/bore size or operating temperature/material do you need?',
                'clarify_hi' => 'आपको किस साइज/डायामीटर या तापमान रेटिंग की आवश्यकता है?',
                'clarify_hinglish' => 'Aapko kaunsa size/bore diameter ya operating temperature chahiye?',
                'clarify_gu' => 'તમારે કઈ સાઈઝ/ડાયામીટર અથવા ઓપરેટિંગ તાપમાન જોઈએ છે?'];
    }
    if (preg_match('/\b(smps|power\s*supply|driver|relay|plc|vfd|fan|battery|charger)\b/i', $lower)) {
        return ['domain' => 'voltage_spec', 'has_param' => $hasVoltWatt || $hasCurrent || $hasSize, 'asked_param' => 'voltage',
                'clarify_en' => 'Which input/output voltage or load rating do you need?',
                'clarify_hi' => 'आपको किस वोल्टेज या लोड क्षमता की आवश्यकता है?',
                'clarify_hinglish' => 'Aapko kaunsa voltage ya load rating chahiye?',
                'clarify_gu' => 'તમારે કયા વોલ્ટેજ અથવા લોડ રેટિંગની જરૂર છે?'];
    }

    return ['domain' => 'general', 'has_param' => ($hasTemp || $hasVoltWatt || $hasCurrent || $hasPressure || $hasSize || $hasEnv), 'asked_param' => 'requirement',
            'clarify_en' => 'Could you share any key parameter such as voltage, size, material, or operating range?',
            'clarify_hi' => 'कृपया कोई मुख्य पैरामीटर बताएं जैसे वोल्टेज, साइज या तापमान रेंज?',
            'clarify_hinglish' => 'Kripya koi zaroori detail batayein jaise voltage, size ya operating range?',
            'clarify_gu' => 'કૃપા કરીને જરૂરી માપદંડ જેમ કે વોલ્ટેજ, સાઈઝ અથવા તાપમાન રેન્જ જણાવો?'];
}
