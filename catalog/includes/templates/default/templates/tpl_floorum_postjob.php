<?php if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); } ?>
<h2 class="title">Post a Job</h2>
<p class="sub">Tell local installers what you need: rooms, sq ft, tear-out, timing. Your exact address stays private unless you share it in a reply.</p>
<?php if ($floorumCustomerId <= 0) { ?>
<div class="card"><p><a href="<?php echo zen_href_link(FILENAME_LOGIN, '', 'SSL'); ?>">Log in to your store account</a> to post a job — your account ZIP helps installers near you find it.</p></div>
<?php } else { ?>
<div class="card"><form method="post" action="<?php echo $floorumLink(['view'=>'postjob']); ?>" class="formgrid">
<input type="hidden" name="floorum_action" value="post_job">
<input type="hidden" name="floorum_token" value="<?php echo $floorumE($floorumToken); ?>">
<div class="full"><label>Job title</label><input name="title" required maxlength="160" placeholder="e.g. Vinyl plank, living room + hall"></div>
<div><label>Town</label><input name="town" required maxlength="64" placeholder="Town"></div>
<div><label>ZIP</label><input name="zip" value="<?php echo $floorumE($floorumAccountZip); ?>" maxlength="5" inputmode="numeric" placeholder="ZIP"></div>
<div><label>Flooring type</label><select name="flooring_type"><option value="">Not sure yet</option>
<?php foreach (ZenxFloorumManager::trades() as $t) { ?><option><?php echo $floorumE($t); ?></option><?php } ?></select></div>
<div><label>Approx. sq ft</label><input name="sqft" inputmode="numeric" placeholder="e.g. 650"></div>
<div class="full"><label>Timing</label><input name="timing" maxlength="64" placeholder="e.g. Ready now / getting prices / next month"></div>
<div class="full"><label>Details</label><textarea name="description" rows="6" required placeholder="Rooms, tear-out, baseboards, stairs, subfloor concerns, material already bought?"></textarea></div>
<button class="full">Post job</button></form></div>
<?php } ?>
