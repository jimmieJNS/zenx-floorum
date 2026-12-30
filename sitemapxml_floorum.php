<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * SitemapXML plugin: The Floorum (zenX Floorum) discovery pages plus
 * approved installer profiles, open jobs, and approved topics.
 *
 * Copy to includes/modules/pages/sitemapxml/sitemapxml_floorum.php and
 * add "sitemapxml_floorum.php" to the SITEMAPXML_PLUGINS configuration
 * value. Generates sitemap/sitemapfloorum.xml, which the sitemap index
 * (sitemap.xml) picks up on every rebuild.
 */
if (!defined('FILENAME_FLOORUM')) {
    return;
}

echo '<h3>The Floorum</h3>';
if ($sitemapXML->SitemapOpen('floorum')) {
    $floorumItems = [
        [FILENAME_FLOORUM, '', 'weekly'],
        [FILENAME_FLOORUM, 'view=installers', 'weekly'],
        [FILENAME_FLOORUM, 'view=jobs', 'daily'],
        [FILENAME_FLOORUM, 'view=forum', 'weekly'],
    ];
    global $db;
    $floorumTables = [
        'profiles' => ["status = 'approved'", 'view=installer&id=', 'weekly'],
        'jobs' => ["status = 'open'", 'view=job&id=', 'daily'],
        'threads' => ["status = 'approved'", 'view=thread&id=', 'weekly'],
    ];
    foreach ($floorumTables as $floorumName => [$floorumWhere, $floorumParms, $floorumFreq]) {
        $floorumTable = DB_PREFIX . 'zenx_floorum_' . $floorumName;
        $floorumIdCol = rtrim($floorumName, 's') . '_id';
        $floorumCheck = $db->Execute("SHOW TABLES LIKE '" . $floorumTable . "'");
        if ($floorumCheck->EOF) {
            continue;
        }
        $floorumRows = $db->Execute("SELECT $floorumIdCol AS id FROM $floorumTable WHERE $floorumWhere");
        while (!$floorumRows->EOF) {
            $floorumItems[] = [FILENAME_FLOORUM, $floorumParms . (int)$floorumRows->fields['id'], $floorumFreq];
            $floorumRows->MoveNext();
        }
    }
    $floorumBoards = $db->Execute("SHOW TABLES LIKE '" . DB_PREFIX . "zenx_floorum_boards'");
    if (!$floorumBoards->EOF) {
        $floorumRows = $db->Execute("SELECT slug FROM " . DB_PREFIX . "zenx_floorum_boards WHERE status = 1");
        while (!$floorumRows->EOF) {
            $floorumItems[] = [FILENAME_FLOORUM, 'view=category&board=' . $floorumRows->fields['slug'], 'weekly'];
            $floorumRows->MoveNext();
        }
    }
    $sitemapXML->SitemapSetMaxItems(count($floorumItems));
    foreach ($floorumItems as [$floorumPage, $floorumParms, $floorumChangefreq]) {
        $sitemapXML->writeItem($floorumPage, $floorumParms, 0, date('Y-m-d'), $floorumChangefreq);
    }
    $sitemapXML->SitemapClose();
}
