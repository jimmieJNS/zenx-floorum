<?php if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); } ?>
<h2 class="title"><?php echo $floorumUserZip !== '' ? 'Installers near ' . $floorumE($floorumUserZip) : 'Find an installer'; ?></h2>
<p class="sub">Enter your town or ZIP — or log in — and installers sort closest first. Exact address is never shown to installers unless you share it.</p>
<form class="search" action="index.php" method="get"><input type="hidden" name="main_page" value="floorum"><input type="hidden" name="view" value="installers">
<input name="zip" value="<?php echo $floorumE($floorumUserZip); ?>" placeholder="Town or ZIP" aria-label="Town or ZIP">
<select name="trade" aria-label="Flooring type"><option value="">All flooring types</option>
<?php foreach (ZenxFloorumManager::trades() as $t) { ?><option<?php echo $floorumData['trade'] === $t ? ' selected' : ''; ?>><?php echo $floorumE($t); ?></option><?php } ?></select>
<select name="distance" aria-label="Distance">
<?php foreach ([999=>'Any distance',10=>'Within 10 miles',25=>'Within 25 miles',50=>'Within 50 miles'] as $v=>$label) { ?><option value="<?php echo $v; ?>"<?php echo $floorumData['distance'] === $v ? ' selected' : ''; ?>><?php echo $label; ?></option><?php } ?></select>
<button>Find installers</button></form>
<?php if (empty($floorumData['profiles'])) { ?>
<div class="empty">No installers match that search yet. Try clearing the flooring type or distance — or <a href="<?php echo $floorumLink(['view'=>'join']); ?>">join as an installer</a> and be the first in your town.</div>
<?php } else { ?>
<div class="grid">
<?php foreach ($floorumData['profiles'] as $p) { ?>
<article class="card"><span class="badge"><?php echo (int)$p['featured'] ? 'FEATURED INSTALLER' : 'INSTALLER'; ?></span>
<div class="row" style="margin-top:13px"><div class="avatar"><?php echo $floorumE(strtoupper(substr($p['business_name'], 0, 1))); ?></div>
<div><h3><a href="<?php echo $floorumLink(['view'=>'installer','id'=>(int)$p['profile_id']]); ?>"><?php echo $floorumE($p['business_name']); ?></a></h3>
<div class="meta">📍 <?php echo $floorumE($p['base_town'] . ' ' . $p['base_zip']); ?><?php echo $p['miles'] !== null ? ' · about ' . (int)$p['miles'] . ' mi away' : ($floorumUserZip === '' ? ' · enter ZIP to see distance' : ''); ?></div></div></div>
<p class="meta"><?php if ((int)$p['review_count'] > 0) { ?><span class="stars"><?php echo str_repeat('★', (int)round($p['avg_rating'])); ?></span> <?php echo number_format($p['avg_rating'], 1); ?> (<?php echo (int)$p['review_count']; ?> review<?php echo (int)$p['review_count'] === 1 ? '' : 's'; ?>)<?php } else { ?>No Floorum reviews yet.<?php } ?>
<?php echo (int)$p['verified'] ? ' · <span class="verified">Verified</span>' : ''; ?></p>
<div class="tags"><?php foreach ($p['trade_list'] as $t) { ?><span class="tag"><?php echo $floorumE($t); ?></span><?php } ?></div>
<?php if ($p['towns_served'] !== '') { ?><p class="meta">Serves: <?php echo $floorumE($p['towns_served']); ?></p><?php } ?>
<a class="btn secondary" href="<?php echo $floorumLink(['view'=>'installer','id'=>(int)$p['profile_id']]); ?>">View profile</a>
<?php if ($p['website'] !== '') { ?> <a class="btn secondary" href="<?php echo $floorumE($p['website']); ?>" target="_blank" rel="noopener">Visit website</a><?php } ?>
</article>
<?php } ?>
</div>
<?php } ?>
<div class="notice"><b>Installers:</b> basic profiles are free to start. <a href="<?php echo $floorumLink(['view'=>'join']); ?>">Join The Floorum</a> and get found by customers in your towns.</div>
