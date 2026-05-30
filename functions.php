<?php
// =============== functions.php (Corrected with both Dynamic Menus) ===============

function t($key)
{
    global $translations;
    return isset($translations[$key]) ? $translations[$key] : $key;
}

function getMenuBySlug(PDO $pdo, $slug, $lang)
{
    // 1. Fetch the main, static menu items from the database
    $sql = "
        SELECT 
            mi.id, mi.parent_id, mi.url, mi.item_order,
            COALESCE(mit_lang.title, mit_en.title) AS title
        FROM cms.menu_items mi
        JOIN cms.menus m ON mi.menu_id = m.id
        LEFT JOIN cms.menu_item_translations mit_lang ON mi.id = mit_lang.menu_item_id AND mit_lang.language_code = :lang
        LEFT JOIN cms.menu_item_translations mit_en ON mi.id = mit_en.menu_item_id AND mit_en.language_code = 'en'
        WHERE m.slug = :slug
        ORDER BY mi.parent_id ASC NULLS FIRST, mi.item_order ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':slug' => $slug, ':lang' => $lang]);
    $items = $stmt->fetchAll();

    // 2. Build the hierarchical menu structure from the flat list
    $menu = [];
    $children_map = [];
    foreach ($items as $item) {
        if ($item['parent_id'] === null) {
            $menu[$item['id']] = $item;
            $menu[$item['id']]['children'] = [];
        } else {
            if (!isset($children_map[$item['parent_id']])) {
                $children_map[$item['parent_id']] = [];
            }
            $children_map[$item['parent_id']][] = $item;
        }
    }

    foreach ($menu as $id => &$parent_item) {
        if (isset($children_map[$id])) {
            $parent_item['children'] = array_merge($parent_item['children'], $children_map[$id]);
        }
    }
    unset($parent_item); // Unset reference

    // 3. Find the dynamic items wherever they are (top-level or nested) and inject their children
    foreach ($menu as $id => &$parent_item) {
        $items_to_check = array_merge([&$parent_item], $parent_item['children']);

        // Find the "Obligations" item and inject its dynamic children
        foreach ($parent_item['children'] as &$child_item) {
            if ($child_item['url'] === 'index.php?page=obligations') {
                $dft_stmt = $pdo->prepare("
                    SELECT dft.id, dftt.name, dft.slug
                    FROM reporting.data_flow_types dft
                    JOIN reporting.data_flow_type_translations dftt ON dft.id = dftt.data_flow_type_id
                    WHERE dftt.language_code = :lang
                    ORDER BY CASE dft.slug WHEN 'Eionet WB' THEN 1 WHEN 'Eionet' THEN 2 WHEN 'Convention' THEN 3 WHEN 'Eurostat' THEN 4 ELSE 5 END
                ");
                $dft_stmt->execute([':lang' => $lang]);
                $data_flow_types = $dft_stmt->fetchAll(PDO::FETCH_ASSOC);
                $all_dft_ids = array_column($data_flow_types, 'id');

                $child_item['children'][] = ['title' => t('all_data_flow_types'), 'url' => 'index.php?' . http_build_query(['page' => 'obligations', 'dft' => $all_dft_ids])];
                foreach ($data_flow_types as $dft) {
                    $child_item['children'][] = ['title' => $dft['name'], 'url' => 'index.php?' . http_build_query(['page' => 'obligations', 'dft' => [$dft['id']]])];
                }
            }
        }
        unset($child_item); // Unset reference

        // Find the "Contributions" item and inject its dynamic children
        foreach ($parent_item['children'] as &$child_item) {
            if ($child_item['url'] === 'index.php?page=contributions') {
                $data_sources = ['Eionet', 'Convention', 'Eurostat'];
                $child_item['children'][] = ['title' => t('all_contributions'), 'url' => 'index.php?' . http_build_query(['page' => 'contributions', 'data_source' => $data_sources])];
                foreach ($data_sources as $source) {
                    $child_item['children'][] = ['title' => t($source), 'url' => 'index.php?' . http_build_query(['page' => 'contributions', 'data_source' => [$source]])];
                }
            }
        }
        unset($child_item); // Unset reference
    }
    unset($parent_item); // Unset reference

    return $menu;
}

/**
 * Get the application's base path for adaptive deployment
 * Returns "/" for root deployment or "/subdir/" for subdirectory deployment
 *
 * @return string The base path ending with "/"
 */
function get_app_base_path()
{
    $script_dir = dirname($_SERVER['SCRIPT_NAME']);
    // If at root, dirname returns '/', otherwise '/subdir/' or similar
    return ($script_dir === '/') ? '/' : rtrim($script_dir, '/') . '/';
}

function renderBody($jsonBody)
{
    if (empty($jsonBody)) {
        return '';
    }
    $blocks = json_decode($jsonBody, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return $jsonBody;
    }
    $html = '';
    foreach ($blocks as $block) {
        if (!isset($block['type']) || !isset($block['data'])) {
            continue;
        }
        switch ($block['type']) {
            case 'header':
                $level = isset($block['data']['level']) ? $block['data']['level'] : 2;
                $html .= "<h{$level} class='mt-4'>" . safe_htmlspecialchars($block['data']['text']) . "</h{$level}>";
                break;
            case 'paragraph':
                $html .= "<p>" . $block['data']['text'] . "</p>";
                break;
            case 'list':
                $tag = $block['data']['style'] === 'ordered' ? 'ol' : 'ul';
                $html .= "<{$tag}>";
                foreach ($block['data']['items'] as $item) {
                    $html .= "<li>" . $item . "</li>";
                }
                $html .= "</{$tag}>";
                break;
            case 'html':
                $html .= $block['data']['html'];
                break;
        }
    }
    // return $html;
    return str_replace('/envir/', get_app_base_path(), $html);
}

function renderPagination($current_page, $total_pages, $params = [])
{
    if ($total_pages <= 1) {
        return '';
    }
    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    $prev_disabled = ($current_page <= 1) ? 'disabled' : '';
    $params['p'] = $current_page - 1;
    $html .= "<li class='page-item {$prev_disabled}'><a class='page-link' href='?" . http_build_query($params) . "'>" . t('previous') . "</a></li>";
    $window = 2;
    for ($i = 1; $i <= $total_pages; $i++) {
        if ($i == 1 || $i == $total_pages || ($i >= $current_page - $window && $i <= $current_page + $window)) {
            $active = ($i == $current_page) ? 'active' : '';
            $params['p'] = $i;
            $html .= "<li class='page-item {$active}'><a class='page-link' href='?" . http_build_query($params) . "'>{$i}</a></li>";
        } elseif ($i == $current_page - $window - 1 || $i == $current_page + $window + 1) {
            $html .= "<li class='page-item disabled'><span class='page-link'>...</span></li>";
        }
    }
    $next_disabled = ($current_page >= $total_pages) ? 'disabled' : '';
    $params['p'] = $current_page + 1;
    $html .= "<li class='page-item {$next_disabled}'><a class='page-link' href='?" . http_build_query($params) . "'>" . t('next') . "</a></li>";
    $html .= '</ul></nav>';
    return $html;
}

function renderExpandableText($fullText, $charLimit = 300)
{
    if (empty($fullText) || mb_strlen($fullText) <= $charLimit) {
        return nl2br(safe_htmlspecialchars($fullText));
    }
    $shortText = mb_substr($fullText, 0, $charLimit);
    $html = '<div class="expandable-text">';
    $html .= '<div class="short-text">' . nl2br(safe_htmlspecialchars($shortText)) . '...</div>';
    $html .= '<div class="full-text hidden-by-default">' . nl2br(safe_htmlspecialchars($fullText)) . '</div>';
    $html .= '<a href="#" class="toggle-text-visibility" data-more-text="' . t('show_more') . '" data-less-text="' . t('show_less') . '">' . t('show_more') . '</a>';
    $html .= '</div>';
    return $html;
}

function e($string)
{
    return safe_htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function get_topics_by_theme(PDO $pdo, $lang)
{
    $sql = "
        SELECT
            t.id,
            t.theme,
            t.icon_path,
            COALESCE(tt_lang.name, tt_en.name) AS name
        FROM reporting.topics t
        LEFT JOIN reporting.topic_translations tt_lang ON t.id = tt_lang.topic_id AND tt_lang.language_code = :lang
        LEFT JOIN reporting.topic_translations tt_en ON t.id = tt_en.topic_id AND tt_en.language_code = 'en'
        WHERE t.theme IS NOT NULL AND t.theme != ''
        ORDER BY name
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':lang' => $lang]);
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 1. Group by untranslated theme key first
    $groups_by_key = [];
    foreach ($topics as $topic) {
        $theme_key = 'theme_' . $topic['theme'];
        if (!isset($groups_by_key[$theme_key])) {
            $groups_by_key[$theme_key] = [];
        }
        $groups_by_key[$theme_key][] = $topic;
    }

    // 2. Define the desired order
    $theme_order = [
        'theme_natural_resources',
        'theme_pollution_management',
        'theme_economy_policy',
        'theme_cross_cutting',
    ];

    // 3. Build the final, ordered array with a more structured format
    $ordered_themed_groups = [];
    foreach ($theme_order as $theme_key) {
        if (isset($groups_by_key[$theme_key])) {
            $ordered_themed_groups[] = [
                'name' => t($theme_key),
                'key' => $theme_key,
                'topics' => $groups_by_key[$theme_key]
            ];
        }
    }

    return $ordered_themed_groups;
}

/**
 * Transliterate Bosnian Latin characters to Serbian Cyrillic
 * Only applies when Serbian language ('sr') is selected
 *
 * @param string $text Text to transliterate
 * @param string $current_lang Current language code
 * @return string Transliterated text (or original if not Serbian)
 */
function bosnianToSerbianCyrillic($text, $current_lang)
{
    if ($current_lang !== 'sr' || empty($text)) {
        return $text;
    }

    // Define complete character mappings (Latin -> Cyrillic)
    // Uppercase mappings first (to avoid conflicts)
    $transliteration_map = [
        // Special characters with digraphs (uppercase first)
        'DŽ' => 'Џ',
        'LJ' => 'Љ',
        'NJ' => 'Њ',
        'Dž' => 'Џ',
        'Lj' => 'Љ',
        'Nj' => 'Њ',

        // Single letters uppercase
        'Ć' => 'Ћ',
        'Č' => 'Ч',
        'Ž' => 'Ж',
        'Š' => 'Ш',
        'Đ' => 'Ђ',
        'A' => 'А',
        'B' => 'Б',
        'C' => 'Ц',
        'D' => 'Д',
        'E' => 'Е',
        'F' => 'Ф',
        'G' => 'Г',
        'H' => 'Х',
        'I' => 'И',
        'J' => 'Ј',
        'K' => 'К',
        'L' => 'Л',
        'M' => 'М',
        'N' => 'Н',
        'O' => 'О',
        'P' => 'П',
        'R' => 'Р',
        'S' => 'С',
        'T' => 'Т',
        'U' => 'У',
        'V' => 'В',
        'Z' => 'З',

        // Lowercase mappings
        'dž' => 'џ',
        'lj' => 'љ',
        'nj' => 'њ',
        'ć' => 'ћ',
        'č' => 'ч',
        'ž' => 'ж',
        'š' => 'ш',
        'đ' => 'ђ',
        'a' => 'а',
        'b' => 'б',
        'c' => 'ц',
        'd' => 'д',
        'e' => 'е',
        'f' => 'ф',
        'g' => 'г',
        'h' => 'х',
        'i' => 'и',
        'j' => 'ј',
        'k' => 'к',
        'l' => 'л',
        'm' => 'м',
        'n' => 'н',
        'o' => 'о',
        'p' => 'п',
        'r' => 'р',
        's' => 'с',
        't' => 'т',
        'u' => 'у',
        'v' => 'в',
        'z' => 'з',
    ];

    // Perform transliteration
    return str_replace(array_keys($transliteration_map), array_values($transliteration_map), $text);
}

function safe_htmlspecialchars($string, $flags = ENT_QUOTES | ENT_SUBSTITUTE, $encoding = 'UTF-8', $double_encode = true) {
    return htmlspecialchars($string ?? '', $flags, $encoding, $double_encode);
}