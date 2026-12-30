<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$floorumNav = ['home'=>'Forum Home','installers'=>'Find an Installer','jobs'=>'Job Classifieds','forum'=>'Forum','postjob'=>'Post a Job','join'=>'Join as Installer','my'=>'My Floorum' . ($floorumUnread > 0 ? ' (' . $floorumUnread . ')' : '')];
$floorumCssFile = dirname(__DIR__) . '/css/stylesheet_floorum.css';
$floorumCssUrl = file_exists($floorumCssFile)
    ? str_replace(DIR_FS_CATALOG, DIR_WS_CATALOG, $floorumCssFile) . '?v=1.0.4'
    : '';
$floorumStore = defined('STORE_NAME') && STORE_NAME !== '' ? STORE_NAME : 'the store';
?>
<?php if ($floorumCssUrl) { ?><link rel="stylesheet" href="<?php echo $floorumE($floorumCssUrl); ?>"><?php } ?>
<div class="centerColumn floorum">
<div class="fhead">
  <div class="headrow">
    <div class="brand"><div class="logo">F</div><div>
      <h1>The Floorum</h1>
      <p>Find an installer. Post a job. Talk flooring. — by <?php echo $floorumE($floorumStore); ?></p>
    </div></div>
    <div class="loginbox"><b>How &ldquo;near you&rdquo; works:</b>
    <?php if ($floorumAccountZip !== '') { ?>you&rsquo;re logged in, so we use the ZIP on your account address (<b><?php echo $floorumE($floorumAccountZip); ?></b>).<?php } else { ?>logged in, we use the ZIP on your account address. Guest? Enter your town or ZIP — we never guess your location. <a href="<?php echo zen_href_link(FILENAME_LOGIN, '', 'SSL'); ?>" style="color:#ffd9a8;font-weight:700">Log in</a><?php } ?></div>
  </div>
  <nav class="main"><div>
  <?php foreach ($floorumNav as $v => $label) { ?>
    <a href="<?php echo $floorumLink(['view' => $v]); ?>"<?php echo $floorumView === $v ? ' class="active"' : ''; ?>><?php echo $floorumE($label); ?></a>
  <?php } ?>
  </div></nav>
</div>
<?php if ($messageStack->size('floorum') > 0) { echo $messageStack->output('floorum'); } ?>
<div class="launchbar"><b>The Floorum is open</b> — free for customers to find an installer and post a job, free basic profiles for installers.</div>
<?php require $template->get_template_dir('tpl_floorum_' . $floorumView . '.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_floorum_' . $floorumView . '.php'; ?>
<div class="notice"><b>How <?php echo $floorumE($floorumStore); ?> fits in:</b> we sell the flooring and supplies, then point customers here to find a local installer. Verify license, insurance, references, written scope, deposit terms, and warranty before hiring. Never pay in full before work is complete.</div>
</div>
