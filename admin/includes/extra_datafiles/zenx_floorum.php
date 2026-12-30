<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
// zenX Floorum admin filenames.
if (!defined('FILENAME_ZENX_FLOORUM')) define('FILENAME_ZENX_FLOORUM', 'zenx_floorum');
// Legacy alias for cross-plugin/template references (dual-read).
if (!defined('FILENAME_JNS_FLOORUM')) define('FILENAME_JNS_FLOORUM', 'zenx_floorum');
