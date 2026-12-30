<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** zenX Floorum sidebox (enable in Layout Boxes Controller). */
require_once dirname(__DIR__, 2) . '/classes/ZenxFloorumManager.php';
if (ZenxFloorumManager::enabled()
    && in_array('sidebox', ZenxFloorumManager::placements(), true)) {
    $title = htmlspecialchars(ZenxFloorumManager::setting('ZENX_FLOORUM_LINK_LABEL') ?: 'The Floorum',
        ENT_QUOTES, 'UTF-8');
    $title_link = zen_href_link('floorum', '', 'SSL');
    require $template->get_template_dir('tpl_zenx_floorum_sidebox.php', DIR_WS_TEMPLATE,
        $current_page_base, 'sideboxes') . '/tpl_zenx_floorum_sidebox.php';
}
