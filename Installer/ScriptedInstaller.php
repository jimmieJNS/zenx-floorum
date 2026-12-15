<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

/**
 * zenX Floorum installer. Idempotent: tables, boards, starter threads,
 * and settings are created only if missing, so upgrades (including from
 * the no-database preview) preserve profiles, jobs, posts, and settings.
 * Uninstall removes the admin menu entry and settings; Floorum tables
 * are kept (documented purge SQL in README) so a reinstall does not
 * wipe installer profiles or forum history.
 */
class ScriptedInstaller extends ScriptedInstallBase
{
    public static function settingDefs(): array
    {
        return [
            'ZENX_FLOORUM_ENABLED' => ['Floorum Enabled (1/0)', '1'],
            'ZENX_FLOORUM_APPROVE_PROFILES' => ['Review Installer Profiles Before Public (1/0)', '1'],
            'ZENX_FLOORUM_APPROVE_POSTS' => ['Review Forum Posts/Jobs Before Public (1/0)', '0'],
            'ZENX_FLOORUM_REVIEWS_ENABLED' => ['Installer Reviews Enabled (1/0)', '1'],
            'ZENX_FLOORUM_LINK_LABEL' => ['Floorum Link Label', 'The Floorum'],
            'ZENX_FLOORUM_LINK_PLACEMENTS' => ['Floorum Link Placements (header,utility,resources,footer,category,sidebox,none)', 'resources'],
        ];
    }

    protected function executeInstall()
    {
        global $db;
        require_once dirname(__DIR__) . '/catalog/includes/classes/JnsFloorumManager.php';
        JnsFloorumManager::ensureSchema();

        $groupId = 0;
        $check = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_title = 'zenX Floorum' LIMIT 1");
        if (!$check->EOF) {
            $groupId = (int)$check->fields['configuration_group_id'];
        } else {
            $db->Execute("INSERT INTO " . TABLE_CONFIGURATION_GROUP
                . " (configuration_group_title, configuration_group_description, sort_order, visible)"
                . " VALUES ('zenX Floorum', 'Installer finder / job classifieds / forum settings (Tools > zenX Floorum)', 915, 0)");
            $groupId = (int)$db->Insert_ID();
        }
        $db->Execute("UPDATE " . TABLE_CONFIGURATION_GROUP
            . " SET visible = 0 WHERE configuration_group_id = " . $groupId);
        $sort = 10;
        foreach (self::settingDefs() as $key => [$title, $default]) {
            $this->addConfigurationKey($key, [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => 'Managed in Tools > zenX Floorum.',
                'configuration_group_id' => $groupId,
                'sort_order' => $sort++,
            ]);
        }
        zen_deregister_admin_pages(['toolsJnsFloorum']);
        zen_register_admin_page('toolsJnsFloorum', 'BOX_TOOLS_JNS_FLOORUM',
            'FILENAME_JNS_FLOORUM', '', 'tools', 'Y', 92);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " (profile_id, page_key) VALUES (1, 'toolsJnsFloorum')");
        // Sidebox layout entry (off by default; placement setting +
        // Layout Boxes Controller both control it).
        // One entry per template that has layout boxes, so the sidebox
        // shows in Layout Boxes Controller whichever template is active.
        $templates = $db->Execute("SELECT DISTINCT layout_template FROM " . DB_PREFIX . "layout_boxes");
        $seen = [];
        while (!$templates->EOF) {
            $seen[] = $templates->fields['layout_template'];
            $templates->MoveNext();
        }
        if ($seen === []) {
            $seen = ['template_default'];
        }
        foreach ($seen as $template) {
            $chk = $db->Execute("SELECT layout_id FROM " . DB_PREFIX
                . "layout_boxes WHERE layout_box_name = 'zenx_floorum_sidebox.php'"
                . " AND layout_template = '" . zen_db_input($template) . "' LIMIT 1");
            if ($chk->EOF) {
                $db->Execute("INSERT INTO " . DB_PREFIX . "layout_boxes"
                    . " (layout_template, layout_box_name, layout_box_status, layout_box_location,"
                    . " layout_box_sort_order, layout_box_sort_order_single, layout_box_status_single)"
                    . " VALUES ('" . zen_db_input($template) . "', 'zenx_floorum_sidebox.php', 0, 0, 92, 92, 0)");
            }
        }
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion)
    {
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        global $db;
        zen_deregister_admin_pages(['toolsJnsFloorum']);
        $db->Execute("DELETE FROM " . DB_PREFIX
            . "layout_boxes WHERE layout_box_name = 'zenx_floorum_sidebox.php'");
        $this->deleteConfigurationKeys(array_keys(self::settingDefs()));
        parent::executeUninstall();
    }
}
