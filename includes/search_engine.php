<?php
/**
 * Merchant Brothers – Intelligent Product Search & Relevance Engine
 *
 * Provides keyword, partial-word, SKU/part-number, specification, synonym,
 * typo-tolerant fuzzy matching, relevance ranking, and related-product fallback
 * across all active catalog entries without altering database records.
 */

/**
 * Normalizes text for token comparison (UTF-8 safe, punctuation-agnostic).
 */
function mb_search_normalize(string $text): string
{
    $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = str_replace(['×', '✕', '✖', '–', '—'], [' x ', ' x ', ' x ', ' ', ' '], $text);
    $text = mb_strtolower($text, 'UTF-8');

    // Preserve decimals between digits (e.g. "8.5w", "2.5", "0.5") and normalize spec units without emitting stray 1-letter tokens
    $text = preg_replace('/(\d+(?:\.\d+)?)\s*(amperes?|amps?)\b/u', '$1a', $text);
    $text = preg_replace('/(\d+(?:\.\d+)?)\s*(volts?)\b/u', '$1v', (string)$text);
    $text = preg_replace('/(\d+(?:\.\d+)?)\s*(watts?)\b/u', '$1w', (string)$text);
    $text = preg_replace('/(\d+(?:\.\d+)?)\s*(mm|cm|mtr|ft|inch|in|kg|ltr|bar|hz|kw|hp|mah|micron|[avw])\b/u', '$1$2 $1', (string)$text);
    $text = preg_replace('/(?<!\d)\.(?!\d)/u', ' ', (string)$text);
    $text = preg_replace('/[^a-z0-9.\s]+/u', ' ', (string)$text);
    $text = preg_replace('/\s+/u', ' ', trim((string)$text));
    return $text;
}

/**
 * Strips all non-alphanumeric characters for punctuation-free SKU / model matching.
 */
function mb_search_compact(string $text): string
{
    $decoded = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return preg_replace('/[^a-z0-9]/', '', strtolower($decoded)) ?? '';
}

/**
 * Generates lightweight singular/stem variant for an English/technical token.
 */
function mb_search_stem(string $token): string
{
    $len = strlen($token);
    if ($len <= 3) {
        return $token;
    }
    if (substr($token, -3) === 'ies' && $len > 4) {
        return substr($token, 0, -3) . 'y';
    }
    if (substr($token, -2) === 'es' && $len > 4 && preg_match('/(ches|shes|xes|zes|ses)$/', $token)) {
        return substr($token, 0, -2);
    }
    if (substr($token, -1) === 's' && substr($token, -2) !== 'ss' && $len > 3) {
        return substr($token, 0, -1);
    }
    return $token;
}

/**
 * Tokenizes normalized text into unique words while stripping optional stopwords.
 */
function mb_search_tokens(string $normText, bool $stripStopwords = true): array
{
    if ($normText === '') {
        return [];
    }
    $stopwords = ['the', 'and', 'for', 'with', 'of', 'in', 'to', 'by', 'on', 'at', 'from', 'or', 'an', 'a', 'is', 'suitable'];
    $parts = explode(' ', $normText);
    $out = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') {
            continue;
        }
        if ($stripStopwords && count($parts) > 1 && in_array($p, $stopwords, true)) {
            continue;
        }
        $out[$p] = true;
    }
    return array_keys($out);
}

/**
 * Returns domain-specific synonym and alternative-name expansions for industrial MRO parts.
 */
function mb_search_synonym_map(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $map = [
        // Lighting
        'light'       => ['lighting', 'lamp', 'led', 'flood', 'street', 'batten', 'worklight', 'exit', 'indication', 'luminaire'],
        'lights'      => ['lighting', 'lamp', 'led', 'flood', 'street', 'batten', 'worklight', 'exit', 'indication'],
        'lighting'    => ['light', 'led', 'flood', 'street', 'batten', 'worklight', 'lamp'],
        'lamp'        => ['light', 'indication', 'led', 'street', 'flood', 'worklight', 'batten'],
        'led'         => ['light', 'lighting', 'flood', 'street', 'batten', 'worklight', 'lamp', 'driver'],
        'flood'       => ['floodlight', 'light', 'uniq', 'led', 'outdoor'],
        'floodlight'  => ['flood', 'light', 'uniq', 'led'],
        'street'      => ['streetlight', 'light', 'outdoor', 'ip68', 'led'],
        'luminaire'   => ['light', 'led', 'flood', 'street', 'batten', 'worklight'],

        // Sensors & Temperature
        'temperature' => ['temp', 'pt100', 'rtd', 'thermocouple', 'thermal', 'sensor', 'probe', 'fryer'],
        'temp'        => ['temperature', 'pt100', 'rtd', 'thermocouple', 'sensor', 'probe'],
        'thermocouple'=> ['pt100', 'rtd', 'probe', 'temperature', 'sensor'],
        'thermal'     => ['temperature', 'high', 'heat', 'pt100', 'rtd', 'silicone', 'va201', 'va228'],
        'rtd'         => ['pt100', 'temperature', 'sensor', 'duplex', 'probe'],
        'pt100'       => ['rtd', 'temperature', 'sensor', 'duplex', 'probe'],
        'sensor'      => ['detector', 'probe', 'rtd', 'pt100', 'meter', 'gauge', 'proximity', 'instrumentation'],
        'probe'       => ['rtd', 'pt100', 'temperature', 'sensor'],
        'detector'    => ['sensor', 'gas', 'lpg'],

        // Plugs, Sockets, Switches, Electrical
        'plug'        => ['plugtop', 'top', '3pin', 'socket', 'pin', 'electrical'],
        'plugtop'     => ['plug', 'top', '3pin', '16a', '6a'],
        'socket'      => ['outlet', 'receptacle', 'modular', '3pin', '5pin', 'twin', 'plug'],
        'outlet'      => ['socket', 'modular', '3pin', '5pin', 'plug'],
        'receptacle'  => ['socket', 'modular', 'plug'],
        'switch'      => ['switches', 'modular', 'one', 'way', 'limit', 'traction', 'switchboard', 'board', 'relay', 'contactor'],
        'switchboard' => ['board', 'modular', 'module', 'cover', 'plate', 'anchor', 'roma'],
        'board'       => ['switchboard', 'modular', 'module', 'switch', 'plate'],
        'relay'       => ['contactor', 'safety', 'control', 'solid', 'state', 'pilz', 'sigma', 'ep00405', 'ep00407'],
        'contactor'   => ['relay', 'schneider', 'tesys', 'carl', 'stahl', 'power'],
        'breaker'     => ['mccb', 'fuse', 'sace', 'abb', 'power', 'electrical'],
        'mccb'        => ['breaker', 'fuse', 'power', '175a'],
        'fuse'        => ['breaker', 'mccb', 'protection'],
        'lug'         => ['terminal', 'ferrule', 'pin', 'copper', 'insulated', 'wire'],
        'ferrule'     => ['lug', 'pin', 'terminal', 'wire'],
        'terminal'    => ['lug', 'pin', 'connector'],

        // Fans & Cooling
        'fan'         => ['exhaust', 'cooling', 'wall', 'mounted', 'circulator', 'ventilation', 'greet', 'hicool', 'guard'],
        'blower'      => ['fan', 'exhaust', 'cooling', 'ventilation', 'circulator'],
        'exhaust'     => ['fan', 'ventilation', 'greet', 'cooling', '300mm'],
        'cooling'     => ['fan', 'exhaust', 'hicool', 'greet', 'ventilation'],
        'circulator'  => ['fan', 'wall', 'mounted', 'greet'],

        // Bearings & Power Transmission
        'bearing'     => ['ball', 'deep', 'groove', 'skf', '6204', '6205', 'va201', 'va228', 'temperature'],
        'skf'         => ['bearing', '6204', '6205', 'va201', 'va228'],
        'coupling'    => ['dodge', 'raptor', 'lovejoy', 'jawflex', 'spider', 'element', 'hub'],
        'gearbox'     => ['gear', 'worm', 'atex', 'frt60', 'reducer'],
        'reducer'     => ['gearbox', 'worm', 'frt60'],
        'hoist'       => ['pulley', 'chain', 'block', 'lift', 'carl', 'stahl', 'stacker'],
        'pulley'      => ['hoist', 'chain', 'block', 'lift'],
        'stacker'     => ['forklift', 'traction', 'charger', 'sirius', 'handling'],
        'forklift'    => ['stacker', 'traction', 'charger', 'handling'],

        // Pneumatics & Valves
        'solenoid'    => ['valve', 'coil', 'mac', 'janatics', 'pneumatic', '24v'],
        'valve'       => ['solenoid', 'pinch', 'butterfly', 'shutoff', 'multiblock', 'dungs', 'baltur', 'ako', 'janatics', 'vanaz'],
        'pneumatic'   => ['air', 'cylinder', 'solenoid', 'valve', 'connector', 'pu', 'tee', 'union', 'smc', 'janatics'],
        'cylinder'    => ['air', 'pneumatic', 'smc', 'janatics', 'cdj2b'],
        'fitting'     => ['connector', 'tee', 'union', 'pu', 'pneumatic'],
        'connector'   => ['pu', 'tee', 'union', 'subcon', 'dsub', 'pneumatic', 'lug'],

        // Batteries & Power Supplies
        'battery'     => ['batteries', 'cell', 'dry', 'alkaline', 'duracell', '9v', 'aa', 'aaa', 'charger', 'sirius'],
        'cell'        => ['battery', 'dry', 'alkaline', 'duracell', '9v', 'aa', 'aaa'],
        'charger'     => ['battery', 'duracell', 'sirius', '35a', 'aa', 'aaa'],
        'smps'        => ['power', 'supply', 'din', 'rail', 'phoenix', 'ads', 'hilight', 'driver', '24v'],
        'psu'         => ['smps', 'power', 'supply', 'driver'],
        'supply'      => ['smps', 'power', 'driver', 'ups'],
        'driver'      => ['led', 'power', 'supply', 'philips', '150w', '87w'],
        'ups'         => ['backup', 'microtek', '1kva', 'power'],

        // Automation & Drives
        'plc'         => ['controller', 'siemens', 'simatic', 's7', 'omron', 'allen', 'bradley', 'delta', 'cpu', 'module', '1200', '200', '300'],
        'controller'  => ['plc', 'siemens', 'omron', 'allen', 'bradley', 'delta', 'keypad'],
        'module'      => ['plc', 'siemens', 'simatic', 'omron', 'allen', 'bradley', 'delta', 'input', 'output', 'rly', 'relay', 'analog', 'expansion'],
        'digital'     => ['dc', 'rly', 'relay', 'input', 'output', 'plc', 'module', 'laser', 'multifunction'],
        'output'      => ['rly', 'relay', 'cj1w', 'sm', '1223', 'module', 'plc'],
        'input'       => ['1734', 'ib8s', 'module', 'plc', 'safety', 'sinking'],
        'rly'         => ['relay', 'dc', 'sm', '1223', 'siemens'],
        'sm1223'      => ['sm', '1223', 'siemens', 'simatic', 's7', '6es7223'],
        's7'          => ['siemens', 'simatic', 'plc', '1200', '200', '300'],
        'vfd'         => ['drive', 'ac', 'inverter', 'delta', '30kw', '40hp', 'frequency'],
        'inverter'    => ['vfd', 'drive', 'ac', 'delta'],
        'drive'       => ['vfd', 'ac', 'inverter', 'motor', 'servo', 'stepper'],
        'motor'       => ['stepper', 'servo', 'sanyo', 'denki', 'drive', 'gearbox'],
        'simatic'     => ['siemens', 's7', 'plc'],
        'rockwell'    => ['allen', 'bradley', '1734', 'ib8s'],
        'telemecanique' => ['schneider', 'tesys', 'contactor'],
        'tesys'       => ['schneider', 'contactor', 'relay'],
        'panasonic'   => ['anchor', 'roma', 'modular', 'socket', 'cover'],

        // Tools & Fasteners & Hardware
        'spanner'     => ['wrench', 'fix', 'ring', 'open', 'end', 'double', '30mm', '32mm'],
        'wrench'      => ['spanner', 'fix', 'ring', 'allen', 'hex'],
        'allen'       => ['hex', 'key', 'wrench', '2.5mm'],
        'hex'         => ['allen', 'key', 'wrench'],
        'plier'       => ['pliers', 'cutter', 'cutting', 'combination'],
        'cutter'      => ['plier', 'cutting', 'chamfer', 'deburring'],
        'chamfer'     => ['deburring', 'tool', 'external'],
        'deburring'   => ['chamfer', 'tool', 'external'],
        'file'        => ['hand', 'bastard', 'round', 'sher', '200mm'],
        'hammer'      => ['taparia', 'nylon', 'tip', 'knob'],
        'screw'       => ['fastener', 'bolt', '25x6mm'],
        'bolt'        => ['screw', 'fastener'],
        'tool'        => ['spanner', 'plier', 'allen', 'file', 'deburring', 'chamfer', 'hammer', 'measure', 'glue'],
        'measure'     => ['measuring', 'distance', 'laser', 'tape', 'meter', 'gauge'],
        'measuring'   => ['measure', 'distance', 'laser', 'tape'],

        // Adhesives, Tapes, Seals, Packaging, Metals & Plastics
        'tape'        => ['bopp', 'sealing', 'waterproof', 'gel', 'mounting', 'packaging', 'measure', 'laser'],
        'glue'        => ['hot', 'melt', 'gun', 'stick', 'kasigar', 'adhesive', 'loctite', 'cement', 'weldon', 'silicone'],
        'adhesive'    => ['glue', 'tape', 'bopp', 'cement', 'weldon', 'loctite', 'threadlocker', 'gasket', 'anabond'],
        'cement'      => ['weldon', 'solvent', 'pvc', 'cpvc', 'upvc', 'adhesive'],
        'seal'        => ['oil', 'rotary', 'shaft', 'viton', 'fkm', 'cord', 'oring', 'gasket', 'anabond', 'kit'],
        'oring'       => ['cord', 'viton', 'fkm', 'seal', 'rubber'],
        'gasket'      => ['silicone', 'rtv', 'anabond', 'seal', 'viton', 'cord'],
        'silicone'    => ['anabond', 'rtv', 'gasket', 'bellow', 'hose', 'duct', 'transparent'],
        'grease'      => ['lubricant', 'molykote', 'lubrication'],
        'wire'        => ['dough', 'ball', 'ss304l', 'mesh', 'welded', 'lug', 'cable'],
        'cable'       => ['wire', 'lug', 'sleeve', 'heat', 'shrink', 'connector', 'dsub'],
        'sleeve'      => ['heat', 'shrink', 'tube', 'insulation'],
        'shrink'      => ['heat', 'sleeve', 'tube'],
        'pipe'        => ['welded', 'ms', 'nb', 'tube', 'hose', 'bellow'],
        'tube'        => ['sleeve', 'heat', 'shrink', 'pipe', 'hose', 'bellow'],
        'hose'        => ['bellow', 'silicone', 'duct', 'flexible', 'chemical'],
        'bellow'      => ['hose', 'silicone', 'chemical', 'duct'],
        'sheet'       => ['plate', 'polycarbonate', 'ptfe', 'ms', 'steel'],
        'plate'       => ['sheet', 'ms', 'steel', 'cover', 'modular', 'anchor'],
        'teflon'      => ['ptfe', 'industrial', 'sheet'],
        'ptfe'        => ['teflon', 'industrial', 'sheet'],
        'polycarbonate'=> ['pc', 'sheet', 'transparent'],
        'steel'       => ['ss', 'ss304', 'ss304l', 'stainless', 'ms', 'circle', 'wire', 'pipe', 'plate', 'sheet'],
        'stainless'   => ['ss', '304', '304l', 'steel', 'circle', 'wire', 'disc'],
        'collet'      => ['e40', 'spring', 'bore', 'lathe', 'chuck'],
        'chuck'       => ['collet', 'e40', 'lathe'],
        'lathe'       => ['collet', 'e40', 'chuck'],
        'mesh'        => ['wire', 'welded', 'sieve', 'screen', 'gema', 'filter'],
        'filter'      => ['sludge', 'bag', 'sieve', 'mesh', 'screen'],
        'film'        => ['stretch', 'wrapping', 'roll', 'packaging'],
        'stretch'     => ['wrapping', 'film', 'roll'],
        'wrapping'    => ['stretch', 'film', 'packaging', 'tape'],
        'pallet'      => ['spill', 'containment', 'lldpe', 'drum'],
        'tank'        => ['water', 'storage', '100l', 'litre'],
        'meter'       => ['flow', 'energy', 'power', 'gauge', 'differential', 'kranti', 'burak', 'rishabh', 'conzerv'],
        'gauge'       => ['pressure', 'differential', 'nextech', 'meter'],
        'pump'        => ['lubrication', 'dosing', 'milton', 'roy', 'unichlor'],
        'toner'       => ['cartridge', 'canon', '071', 'lbp122dw', 'printer'],
        'printer'     => ['canon', 'toner', 'cartridge', 'lbp122dw'],
    ];

    return $map;
}

/**
 * Computes phrase-level synonym boost tags from the full normalized query.
 */
function mb_search_phrase_expansions(string $normQuery): array
{
    $phraseMap = [
        'led light'          => ['flood', 'street', 'worklight', 'batten', 'exit', 'lamp', 'lighting'],
        'led lights'         => ['flood', 'street', 'worklight', 'batten', 'exit', 'lamp', 'lighting'],
        'flood light'        => ['flood', 'uniq', 'led'],
        'street light'       => ['street', 'ip68', 'led', 'outdoor'],
        'temperature sensor' => ['pt100', 'rtd', 'duplex', 'probe', 'temperature'],
        'temp sensor'        => ['pt100', 'rtd', 'duplex', 'probe', 'temperature'],
        'power supply'       => ['smps', 'din', 'rail', 'driver', 'phoenix', 'ads', 'hilight', 'ups'],
        'plug top'           => ['plug', 'top', '3pin', '16a', '6a'],
        'electrical plug'    => ['plug', 'top', '3pin', 'socket'],
        'solenoid valve'     => ['solenoid', 'valve', 'coil', 'janatics', 'mac'],
        'o ring'             => ['viton', 'fkm', 'cord', 'seal', 'oring'],
        'ball bearing'       => ['bearing', 'skf', 'deep', 'groove', '6204', '6205'],
        'allen key'          => ['allen', 'key', 'hex', '2.5'],
        'hex key'            => ['allen', 'key', 'hex', '2.5'],
        'wire mesh'          => ['mesh', 'welded', 'sieve', 'gema'],
        'flow meter'         => ['flow', 'meter', 'kranti', 'burak', 'water', 'gas'],
        'energy meter'       => ['energy', 'power', 'meter', 'rishabh', 'conzerv', 'schneider'],
        'pressure gauge'     => ['pressure', 'differential', 'gauge', 'nextech'],
        'glue gun'           => ['glue', 'gun', 'hot', 'melt', '60w'],
        'glue stick'         => ['glue', 'stick', 'kasigar', 'hot', 'melt'],
        'limit switch'       => ['limit', 'switch', 'cam', 'singhal'],
        'chain pulley'       => ['chain', 'pulley', 'hoist', 'block', '3 ton'],
        'oil seal'           => ['oil', 'seal', 'rotary', 'shaft'],
        'inverter drive'     => ['vfd', 'ac', 'delta', '30kw', '40hp'],
        'ac drive'           => ['vfd', 'delta', '30kw', '40hp'],
    ];

    $extra = [];
    foreach ($phraseMap as $phrase => $targets) {
        if (strpos($normQuery, $phrase) !== false) {
            foreach ($targets as $t) {
                $extra[$t] = true;
            }
        }
    }
    return array_keys($extra);
}

/**
 * Checks whether a query token fuzzily matches any candidate word within safe typo distance.
 * Returns 0 on mismatch, or similarity score > 0 (higher = closer typo match).
 */
function mb_search_fuzzy_word_score(string $token, array $candidateWords, string $tokMeta = ''): float
{
    $tokLen = strlen($token);
    if ($tokLen < 4 || strpbrk($token, '0123456789') !== false) {
        return 0.0;
    }

    $maxDist = ($tokLen >= 9) ? 3 : (($tokLen >= 5) ? 2 : 1);
    $tokFirst = $token[0];
    $best = 0.0;

    foreach ($candidateWords as $word) {
        $wordLen = strlen($word);
        if ($wordLen < 4 || abs($wordLen - $tokLen) > $maxDist) {
            continue;
        }
        if (strpbrk($word, '0123456789') !== false) {
            continue;
        }
        // For short 4-char tokens, require same starting letter to reject false hits (e.g., plug vs plus)
        if ($tokLen === 4 && $tokFirst !== $word[0]) {
            continue;
        }

        $dist = levenshtein($token, $word);
        if ($dist > 0 && $dist <= $maxDist) {
            $score = 1.0 - ($dist / ($maxDist + 1.5));
            if ($word[0] === $tokFirst) {
                $score += 0.15;
            }
            if ($score > $best) {
                $best = $score;
            }
        } elseif ($tokLen >= 5 && $word[0] === $tokFirst && $tokMeta !== '' && $tokMeta === metaphone($word)) {
            similar_text($token, $word, $pct);
            if ($pct >= 68.0) {
                $score = ($pct / 100.0) * 0.85;
                if ($score > $best) {
                    $best = $score;
                }
            }
        }
    }

    return $best;
}

/**
 * Builds a concise technical specification snippet from raw product fields for suggestion cards.
 */
function mb_search_build_snippet(array $row): string
{
    $raw = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($row['description'] ?? ''))));
    if ($raw !== '') {
        if (mb_strlen($raw, 'UTF-8') > 95) {
            return rtrim(mb_substr($raw, 0, 92, 'UTF-8')) . '...';
        }
        return $raw;
    }
    $parts = array_filter([
        trim((string)($row['brand'] ?? '')),
        trim((string)($row['model'] ?? '')),
        trim((string)($row['category_name'] ?? '')),
    ]);
    return implode(' • ', $parts);
}

/**
 * Scores and ranks active catalog products against a natural user search query.
 */
function mb_search_products(PDO $pdo, string $rawQuery, array $options = []): array
{
    $category    = trim((string)($options['category'] ?? 'all'));
    $subCategory = trim((string)($options['sub_category'] ?? 'all'));
    $brand       = trim((string)($options['brand'] ?? 'all'));
    $excludeIds  = array_values(array_filter(array_map('intval', $options['exclude_ids'] ?? [])));
    $limit       = (int)($options['limit'] ?? 0);
    $allowFallback = $options['allow_fallback'] ?? true;

    $where  = ["p.status = 'active'"];
    $params = [];

    if ($excludeIds !== []) {
        $where[] = 'p.id NOT IN (' . implode(',', $excludeIds) . ')';
    }
    if ($category !== '' && $category !== 'all') {
        $where[]  = '(c.slug = ? OR c.id = ?)';
        $params[] = $category;
        $params[] = $category;
    }
    if ($subCategory !== '' && $subCategory !== 'all') {
        $where[]  = '(sc.slug = ? OR sc.id = ?)';
        $params[] = $subCategory;
        $params[] = $subCategory;
    }
    if ($brand !== '' && $brand !== 'all') {
        $where[]  = 'p.brand = ?';
        $params[] = $brand;
    }

    $sql = "SELECT p.id, p.name, p.slug, p.brand, p.model, p.part_number,
                   p.image, p.description, p.created_at,
                   c.name AS category_name, c.slug AS category_slug,
                   sc.name AS sub_category_name, sc.slug AS sub_category_slug
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN sub_categories sc ON sc.id = p.sub_category_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.created_at DESC, p.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $trimmedQuery = trim($rawQuery);
    if ($trimmedQuery === '') {
        return [
            'items'       => $limit > 0 ? array_slice($rows, 0, $limit) : $rows,
            'total'       => count($rows),
            'is_fallback' => false,
            'tokens'      => [],
        ];
    }

    $normQuery    = mb_search_normalize($trimmedQuery);
    $compactQuery = mb_search_compact($trimmedQuery);
    $queryTokens  = mb_search_tokens($normQuery, true);
    if ($queryTokens === [] && $normQuery !== '') {
        $queryTokens = mb_search_tokens($normQuery, false);
    }

    $synonymMap       = mb_search_synonym_map();
    $phraseExpansions = mb_search_phrase_expansions($normQuery);

    $tokenExpansions = [];
    foreach ($queryTokens as $tok) {
        $stem = mb_search_stem($tok);
        $syns = [];
        foreach ([$tok, $stem] as $key) {
            if (isset($synonymMap[$key])) {
                foreach ($synonymMap[$key] as $s) {
                    $syns[$s] = true;
                }
            }
        }
        // Partial prefix match against synonym keys when user hasn't finished typing (e.g., "solen" -> "solenoid")
        if (strlen($tok) >= 4) {
            foreach ($synonymMap as $sKey => $sList) {
                if (strpos($sKey, $tok) === 0 && $sKey !== $tok) {
                    $syns[$sKey] = true;
                    foreach (array_slice($sList, 0, 5) as $s) {
                        $syns[$s] = true;
                    }
                }
            }
        }
        unset($syns[$tok], $syns[$stem]);
        $tokenExpansions[$tok] = [
            'stem' => $stem,
            'meta' => (strlen($tok) >= 5 && strpbrk($tok, '0123456789') === false) ? metaphone($tok) : '',
            'syns' => array_keys($syns),
        ];
    }

    $primaryMatches  = [];
    $rowIndex        = [];
    $totalTokens     = count($queryTokens);

    foreach ($rows as $row) {
        $normName    = mb_search_normalize((string)($row['name'] ?? ''));
        $normBrand   = mb_search_normalize((string)($row['brand'] ?? ''));
        $normModel   = mb_search_normalize((string)($row['model'] ?? ''));
        $normPart    = mb_search_normalize((string)($row['part_number'] ?? ''));
        $normCat     = mb_search_normalize((string)($row['category_name'] ?? ''));
        $normSubCat  = mb_search_normalize((string)($row['sub_category_name'] ?? ''));
        $normDesc    = mb_search_normalize((string)($row['description'] ?? ''));

        $compactName  = mb_search_compact((string)($row['name'] ?? ''));
        $compactPart  = mb_search_compact((string)($row['part_number'] ?? ''));
        $compactModel = mb_search_compact((string)($row['model'] ?? ''));

        $nameWords  = mb_search_tokens($normName, false);
        $metaWords  = mb_search_tokens(trim("$normBrand $normModel $normPart $normCat $normSubCat"), false);
        $descWords  = array_slice(mb_search_tokens($normDesc, true), 0, 50);

        $highWords  = array_values(array_unique(array_merge($nameWords, $metaWords)));

        $score = 0.0;
        $directHits = 0;
        $anyHits    = 0;

        // 1. Exact & Substring Full-Query Bonuses
        if ($compactQuery !== '' && strlen($compactQuery) >= 2) {
            if ($compactPart !== '' && $compactQuery === $compactPart) {
                $score += 1200;
            } elseif ($compactModel !== '' && $compactQuery === $compactModel) {
                $score += 1100;
            } elseif ($compactPart !== '' && strpos($compactPart, $compactQuery) === 0) {
                $score += 750;
            } elseif ($compactModel !== '' && strpos($compactModel, $compactQuery) === 0) {
                $score += 650;
            } elseif ($compactPart !== '' && strlen($compactQuery) >= 3 && strpos($compactPart, $compactQuery) !== false) {
                $score += 520;
            } elseif ($compactModel !== '' && strlen($compactQuery) >= 3 && strpos($compactModel, $compactQuery) !== false) {
                $score += 460;
            }

            if ($normName === $normQuery) {
                $score += 1150;
            } elseif ($normQuery !== '' && strpos($normName, $normQuery) === 0) {
                $score += 650;
            } elseif ($normQuery !== '' && strpos($normName, $normQuery) !== false) {
                $score += 500;
            } elseif ($normBrand !== '' && $normBrand === $normQuery) {
                $score += 550;
            } elseif ($normBrand !== '' && strpos($normBrand, $normQuery) !== false) {
                $score += 360;
            } elseif ($normQuery !== '' && (strpos($normCat, $normQuery) !== false || strpos($normSubCat, $normQuery) !== false)) {
                $score += 240;
            } elseif ($normQuery !== '' && strpos($normDesc, $normQuery) !== false) {
                $score += 180;
            }
        }

        // 2. Token-level Exact, Prefix, Substring, Synonym & Fuzzy Scoring
        foreach ($queryTokens as $tok) {
            $stem = $tokenExpansions[$tok]['stem'];
            $syns = $tokenExpansions[$tok]['syns'];
            $tokMatchedDirect = false;
            $tokMatchedAny    = false;

            // Name
            if (in_array($tok, $nameWords, true) || ($stem !== $tok && in_array($stem, $nameWords, true))) {
                $score += 210;
                $tokMatchedDirect = true;
            } else {
                $prefixHit = false;
                foreach ($nameWords as $nw) {
                    if (strpos($nw, $tok) === 0) {
                        $score += 150;
                        $tokMatchedDirect = true;
                        $prefixHit = true;
                        break;
                    }
                }
                if (!$prefixHit && strlen($tok) >= 3 && strpos($normName, $tok) !== false) {
                    $score += 110;
                    $tokMatchedDirect = true;
                }
            }

            // Brand
            if ($normBrand !== '') {
                $brandWords = explode(' ', $normBrand);
                if (in_array($tok, $brandWords, true)) {
                    $score += 190;
                    $tokMatchedDirect = true;
                } elseif (strpos($normBrand, $tok) === 0 || strpos($normBrand, ' ' . $tok) !== false) {
                    $score += 130;
                    $tokMatchedDirect = true;
                } elseif (strlen($tok) >= 3 && strpos($normBrand, $tok) !== false) {
                    $score += 95;
                    $tokMatchedDirect = true;
                }
            }

            // Part Number / Model / Compact Name token (handles "SM1223" vs "SM 1223", "S71200" vs "S7-1200")
            $tokCompact = mb_search_compact($tok);
            if ($tokCompact !== '') {
                if ($compactPart === $tokCompact || $compactModel === $tokCompact) {
                    $score += 320;
                    $tokMatchedDirect = true;
                } elseif (
                    strpos($normPart, $tok) !== false ||
                    strpos($normModel, $tok) !== false ||
                    (strlen($tokCompact) >= 3 && (strpos($compactPart, $tokCompact) !== false || strpos($compactModel, $tokCompact) !== false)) ||
                    (strlen($tokCompact) >= 4 && strpos($compactName, $tokCompact) !== false)
                ) {
                    $score += 170;
                    $tokMatchedDirect = true;
                }
            }

            // Category / Subcategory
            if (strpos($normCat, $tok) !== false || strpos($normSubCat, $tok) !== false) {
                $score += 115;
                $tokMatchedDirect = true;
            }

            // Description & Technical Specifications
            if (in_array($tok, $descWords, true) || ($stem !== $tok && in_array($stem, $descWords, true))) {
                $score += 85;
                $tokMatchedDirect = true;
            } elseif (strlen($tok) >= 3 && strpos($normDesc, $tok) !== false) {
                $score += 55;
                $tokMatchedDirect = true;
            }

            if ($tokMatchedDirect) {
                $directHits++;
                $tokMatchedAny = true;
            } else {
                // Fuzzy typo matching across high-priority fields first, then specs
                $tokMeta   = $tokenExpansions[$tok]['meta'];
                $fuzzyHigh = mb_search_fuzzy_word_score($tok, $highWords, $tokMeta);
                if ($fuzzyHigh > 0) {
                    $score += 95 * $fuzzyHigh;
                    $tokMatchedAny = true;
                } else {
                    $fuzzyDesc = mb_search_fuzzy_word_score($tok, $descWords, $tokMeta);
                    if ($fuzzyDesc > 0) {
                        $score += 50 * $fuzzyDesc;
                        $tokMatchedAny = true;
                    }
                }

                // Synonym / Alternative name matching (never outranks direct matches)
                if (!empty($syns)) {
                    $synScore = 0.0;
                    foreach ($syns as $syn) {
                        if (in_array($syn, $nameWords, true)) {
                            $synScore += 70.0;
                        } elseif (in_array($syn, $metaWords, true)) {
                            $synScore += 50.0;
                        } elseif (in_array($syn, $descWords, true) || strpos($normDesc, $syn) !== false) {
                            $synScore += 30.0;
                        }
                    }
                    $synScore = min(155.0, $synScore);
                    if ($synScore > 0) {
                        $score += $synScore;
                        $tokMatchedAny = true;
                    }
                }
            }

            if ($tokMatchedAny) {
                $anyHits++;
            }
        }

        // 3. Phrase Expansion Boosts (e.g. "led light" -> boosts actual lighting products)
        if (!empty($phraseExpansions)) {
            $phraseHits = 0;
            foreach ($phraseExpansions as $pTerm) {
                if (in_array($pTerm, $highWords, true)) {
                    $phraseHits++;
                }
            }
            if ($phraseHits > 0) {
                $score += min(160, $phraseHits * 55);
            }
        }

        // 3b. Consecutive 2-word phrase bonus in product name (e.g. "solenoid valve" in "pneumatic solenoid valve 24v dc")
        if ($totalTokens >= 2) {
            $bigramBonus = 0;
            for ($bi = 0; $bi < $totalTokens - 1; $bi++) {
                $bigram = $queryTokens[$bi] . ' ' . $queryTokens[$bi + 1];
                if (strpos($normName, $bigram) !== false) {
                    $bigramBonus += (preg_match('/^\d/', $queryTokens[$bi]) ? 180 : 350);
                }
            }
            if ($bigramBonus > 0) {
                $score += min(650, $bigramBonus);
            }
        }

        // 4. Multi-token Coverage & Directness Bonuses
        if ($totalTokens >= 2) {
            if ($directHits === $totalTokens) {
                $score += 340;
            } elseif ($anyHits === $totalTokens) {
                $score += 180;
            } elseif ($anyHits > 1) {
                $score += $anyHits * 45;
            }
        } elseif ($totalTokens === 1 && $directHits === 1) {
            $score += 60;
        }

        // 5. Tiny tie-breaker favoring verified uploaded product photography over placeholder
        $imgVal = trim((string)($row['image'] ?? ''));
        $hasRealImage = ($imgVal !== '' && stripos($imgVal, 'placeholder') === false);

        if ($score > 0) {
            if ($hasRealImage) {
                $score += 6;
            }
            $row['_score']        = round($score, 2);
            $row['_is_related']   = ($directHits === 0 && $score < 90);
            $row['_spec_snippet'] = mb_search_build_snippet($row);
            $primaryMatches[]     = $row;
        } elseif ($allowFallback && strlen($normQuery) >= 2) {
            $rowIndex[] = [
                'row'       => $row,
                'normName'  => $normName,
                'normMeta'  => trim("$normBrand $normCat $normSubCat"),
                'compact'   => $compactName . $compactPart,
                'hasImg'    => $hasRealImage,
            ];
        }
    }

    $isFallback = false;
    $results = $primaryMatches;

    if ($results === [] && $allowFallback) {
        $isFallback = true;
        $fallbackPool = [];
        if (strlen($normQuery) >= 2) {
            $sub3 = strlen($compactQuery) >= 3 ? substr($compactQuery, 0, 3) : '';
            foreach ($rowIndex as $entry) {
                similar_text($normQuery, $entry['normName'], $pctName);
                similar_text($normQuery, $entry['normMeta'], $pctCat);
                $simScore = max($pctName, $pctCat * 0.9);
                if ($sub3 !== '' && strpos($entry['compact'], $sub3) !== false) {
                    $simScore += 25;
                }
                if ($simScore >= 22.0) {
                    if ($entry['hasImg']) {
                        $simScore += 3;
                    }
                    $r = $entry['row'];
                    $r['_score']        = round($simScore, 2);
                    $r['_is_related']   = true;
                    $r['_spec_snippet'] = mb_search_build_snippet($r);
                    $fallbackPool[]     = $r;
                }
            }
        }
        if ($fallbackPool !== []) {
            usort($fallbackPool, function ($a, $b) {
                if ($a['_score'] !== $b['_score']) {
                    return $b['_score'] <=> $a['_score'];
                }
                return $b['id'] <=> $a['id'];
            });
            $results = array_slice($fallbackPool, 0, 12);
        } else {
            // Ultimate graceful fallback: return top active catalog items so the user is never stuck on an empty screen
            $results = array_map(function ($r) {
                $r['_score']        = 1.0;
                $r['_is_related']   = true;
                $r['_spec_snippet'] = mb_search_build_snippet($r);
                return $r;
            }, array_slice($rows, 0, 6));
        }
    } else {
        usort($results, function ($a, $b) {
            if ($a['_score'] !== $b['_score']) {
                return $b['_score'] <=> $a['_score'];
            }
            return strcmp((string)$a['name'], (string)$b['name']);
        });
    }

    $totalMatched = count($results);
    if ($limit > 0) {
        $results = array_slice($results, 0, $limit);
    }

    return [
        'items'       => $results,
        'total'       => $totalMatched,
        'is_fallback' => $isFallback,
        'tokens'      => $queryTokens,
    ];
}
