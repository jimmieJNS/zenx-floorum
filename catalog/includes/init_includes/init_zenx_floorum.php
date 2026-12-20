<?php
/**
 * zenX Floorum link placement. Admin chooses where the Floorum link
 * appears (Tools > zenX Floorum): header, utility bar, Resources
 * dropdown, footer, category menu, sidebox (Layout Boxes), any
 * combination, or none. Injection anchors match common Zen Cart /
 * Bootstrap template structures with generic fallbacks; the sidebox
 * placement is a real layout box, not injected.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
require_once dirname(__DIR__) . '/classes/ZenxFloorumManager.php';

if (!ZenxFloorumManager::enabled()) {
    return;
}
$floorumPlacements = ZenxFloorumManager::placements();
$floorumInject = array_values(array_intersect($floorumPlacements,
    ['header', 'utility', 'resources', 'footer', 'category']));
if ($floorumInject === [] || (($_GET['main_page'] ?? '') === 'floorum')) {
    return;
}
$floorumLabel = ZenxFloorumManager::setting('ZENX_FLOORUM_LINK_LABEL') ?: 'The Floorum';
$floorumUrl = zen_href_link('floorum', '', 'SSL');

ob_start(static function (string $html) use ($floorumInject, $floorumLabel, $floorumUrl): string {
    if (stripos($html, '</body>') === false || stripos($html, '<html') === false) {
        return $html;
    }
    $label = htmlspecialchars($floorumLabel, ENT_QUOTES, 'UTF-8');
    $url = htmlspecialchars($floorumUrl, ENT_QUOTES, 'UTF-8');
    foreach ($floorumInject as $place) {
        if (strpos($html, 'data-floorum-placement="' . $place . '"') !== false) {
            continue;
        }
        if ($place === 'resources') {
            $item = '<li data-floorum-placement="resources"><a class="dropdown-item" href="' . $url . '">' . $label . '</a></li>';
            // zenX/Bootstrap utility Resources dropdown, then generic fallback.
            if (preg_match('/(aria-labelledby="[^"]*[Rr]esources[^"]*">)/', $html, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[1][1] + strlen($m[1][0]);
                $html = substr($html, 0, $pos) . $item . substr($html, $pos);
            } elseif (preg_match('/(>Resources<.*?<ul[^>]*>)/s', $html, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[1][1] + strlen($m[1][0]);
                $html = substr($html, 0, $pos) . $item . substr($html, $pos);
            }
        } elseif ($place === 'utility') {
            $link = '<a data-floorum-placement="utility" class="zenx-utility-link jns-utility-link floorum-utility-link" href="' . $url . '">' . $label . '</a>';
            if (preg_match('/(<nav[^>]*class="[^"]*utility-links[^"]*"[^>]*>)/', $html, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[1][1] + strlen($m[1][0]);
                $html = substr($html, 0, $pos) . $link . substr($html, $pos);
            } elseif (preg_match('/(<div[^>]*class="[^"]*utility-bar[^"]*"[^>]*>)/', $html, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[1][1] + strlen($m[1][0]);
                $html = substr($html, 0, $pos) . $link . substr($html, $pos);
            }
        } elseif ($place === 'header') {
            $link = '<a data-floorum-placement="header" class="floorum-header-link" href="' . $url . '">' . $label . '</a>';
            $pos = stripos($html, '</header>');
            if ($pos !== false) {
                $html = substr($html, 0, $pos) . $link . substr($html, $pos);
            }
        } elseif ($place === 'category') {
            $item = '<li data-floorum-placement="category" class="nav-item"><a class="nav-link" href="' . $url . '">' . $label . '</a></li>';
            if (preg_match('/(<ul[^>]*class="[^"]*navbar-nav[^"]*"[^>]*>)/', $html, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[1][1] + strlen($m[1][0]);
                $html = substr($html, 0, $pos) . $item . substr($html, $pos);
            } elseif (preg_match('/(<div[^>]*id="categories[^"]*"[^>]*>)/', $html, $m, PREG_OFFSET_CAPTURE)) {
                $pos = $m[1][1] + strlen($m[1][0]);
                $html = substr($html, 0, $pos) . '<div data-floorum-placement="category"><a href="' . $url . '">' . $label . '</a></div>' . substr($html, $pos);
            }
        } elseif ($place === 'footer') {
            $link = '<div data-floorum-placement="footer" class="floorum-footer-link" style="text-align:center;padding:10px"><a href="' . $url . '">' . $label . '</a></div>';
            $pos = stripos($html, '</footer>');
            if ($pos !== false) {
                $html = substr($html, 0, $pos) . $link . substr($html, $pos);
            } else {
                $html = str_ireplace('</body>', $link . '</body>', $html);
            }
        }
    }
    return $html;
});
