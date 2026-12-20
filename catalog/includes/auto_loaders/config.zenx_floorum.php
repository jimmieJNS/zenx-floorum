<?php
/** zenX Floorum auto-loader: link-placement injection at point 175. */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
$autoLoadConfig[175][] = [
    'autoType' => 'init_script',
    'loadFile' => 'init_zenx_floorum.php',
];
