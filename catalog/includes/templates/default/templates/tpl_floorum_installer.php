<?php 
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$p = $floorumData['profile']; ?>
<?php if (!$p) { ?><div class="empty">No installer profile found. <a href="<?php echo $floorumLink(['view'=>'installers']); ?>">Browse installers</a></div><?php } else { ?>
<span class="badge"><?php echo (int)$p['featured'] ? 'FEATURED INSTALLER' : 'INSTALLER'; ?></span>
<h2 class="title"><?php echo $floorumE($p['business_name']); ?></h2>
<p class="sub">📍 <?php echo $floorumE($p['base_town'] . ' ' . $p['base_zip']); ?><?php echo $p['miles'] !== null ? ' · about ' . (int)$p['miles'] . ' mi away' : ''; ?>
<?php echo (int)$p['verified'] ? ' · <span class="verified">Verified</span>' : ''; ?>
<?php if ((int)$p['years_installing'] > 0) { ?> · <?php echo (int)$p['years_installing']; ?> years installing<?php } ?></p>
<div class="grid2">
<div class="card"><h3>About</h3>
<div class="tags"><?php foreach (array_filter(array_map('trim', explode(',', (string)$p['trades']))) as $t) { ?><span class="tag"><?php echo $floorumE($t); ?></span><?php } ?></div>
<?php if ($p['towns_served'] !== '') { ?><p class="meta"><b>Towns served:</b> <?php echo $floorumE($p['towns_served']); ?></p><?php } ?>
<?php if ($p['license_status'] !== '' || $p['insurance_status'] !== '') { ?><p class="meta"><?php echo $floorumE(trim($p['license_status'] . ' · ' . $p['insurance_status'], ' ·')); ?></p><?php } ?>
<p><?php echo nl2br($floorumE($p['about'])); ?></p>
<?php if ($p['phone'] !== '') { ?><p class="meta">📞 <a href="tel:<?php echo $floorumE(preg_replace('/[^0-9+]/', '', $p['phone'])); ?>"><?php echo $floorumE($p['phone']); ?></a></p><?php } ?>
<?php if ($p['website'] !== '') { ?><p><a class="btn secondary" href="<?php echo $floorumE($p['website']); ?>" target="_blank" rel="noopener">Visit website</a></p><?php } ?>
</div>
<div class="card"><h3>Message this installer</h3>
<?php if ($floorumCustomerId > 0) { ?>
<form method="post" action="<?php echo $floorumLink(['view'=>'installer','id'=>(int)$p['profile_id']]); ?>" class="formgrid">
<input type="hidden" name="floorum_action" value="contact_installer">
<input type="hidden" name="floorum_token" value="<?php echo $floorumE($floorumToken); ?>">
<input type="hidden" name="profile_id" value="<?php echo (int)$p['profile_id']; ?>">
<div class="full"><label>Your message</label><textarea name="body" rows="5" required placeholder="Rooms, flooring type, sq ft, timing, town…"></textarea></div>
<button class="full">Send message</button></form>
<?php } else { ?><p class="meta"><a href="<?php echo zen_href_link(FILENAME_LOGIN, '', 'SSL'); ?>">Log in</a> to message this installer. Your exact address is never shared unless you send it.</p><?php } ?>
</div></div>
<h3 style="margin-top:26px">Reviews</h3>
<?php if (empty($floorumData['reviews'])) { ?><div class="empty">No reviews yet — be the first after your job.</div><?php } ?>
<?php foreach ($floorumData['reviews'] as $r) { ?>
<div class="card" style="margin-bottom:12px"><span class="stars"><?php echo str_repeat('★', (int)$r['rating']); ?></span>
<b><?php echo $floorumE($r['author_name']); ?></b> <span class="meta"><?php echo $floorumE(date('M j, Y', strtotime($r['date_added']))); ?></span>
<p><?php echo nl2br($floorumE($r['body'])); ?></p></div>
<?php } ?>
<?php if ($floorumCustomerId > 0 && ZenxFloorumManager::setting('ZENX_FLOORUM_REVIEWS_ENABLED') === '1'
    && !($floorumMyProfile && (int)$floorumMyProfile['profile_id'] === (int)$p['profile_id'])) { ?>
<div class="card" style="margin-top:16px"><h3>Review this installer</h3>
<form method="post" action="<?php echo $floorumLink(['view'=>'installer','id'=>(int)$p['profile_id']]); ?>" class="formgrid">
<input type="hidden" name="floorum_action" value="review">
<input type="hidden" name="floorum_token" value="<?php echo $floorumE($floorumToken); ?>">
<input type="hidden" name="profile_id" value="<?php echo (int)$p['profile_id']; ?>">
<div><label>Rating</label><select name="rating"><?php for ($i = 5; $i >= 1; $i--) { ?><option value="<?php echo $i; ?>"><?php echo str_repeat('★', $i); ?></option><?php } ?></select></div>
<div class="full"><label>Your review</label><textarea name="body" rows="3" required placeholder="What was installed, how it went…"></textarea></div>
<button class="full">Post review</button></form></div>
<?php } ?>
<?php } ?>
