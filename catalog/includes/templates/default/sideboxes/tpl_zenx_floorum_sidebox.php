<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$content = '<div class="sideBoxContent zenx-floorum-sidebox"><ul>'
    . '<li><a href="' . zen_href_link('floorum', 'view=installers', 'SSL') . '">Find an Installer</a></li>'
    . '<li><a href="' . zen_href_link('floorum', 'view=jobs', 'SSL') . '">Job Classifieds</a></li>'
    . '<li><a href="' . zen_href_link('floorum', 'view=postjob', 'SSL') . '">Post a Job</a></li>'
    . '<li><a href="' . zen_href_link('floorum', 'view=forum', 'SSL') . '">Forum</a></li>'
    . '<li><a href="' . zen_href_link('floorum', 'view=join', 'SSL') . '">Join as Installer</a></li>'
    . '</ul></div>';
require $template->get_template_dir('tpl_box_default_left.php', DIR_WS_TEMPLATE,
    $current_page_base, 'common') . '/tpl_box_default_left.php';
