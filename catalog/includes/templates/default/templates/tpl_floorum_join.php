<?php 
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$p = $floorumMyProfile; ?>
<h2 class="title"><?php echo $p ? 'Edit your installer profile' : 'Join The Floorum as an installer'; ?></h2>
<p class="sub">Build a profile with your towns, trades, and license/insurance status. Basic profiles are free to start<?php echo ZenxFloorumManager::setting('ZENX_FLOORUM_APPROVE_PROFILES') === '1' ? '; the store reviews profiles before they go public' : ''; ?>. You can edit your info anytime.</p>
<?php if ($floorumCustomerId <= 0) { ?>
<div class="card"><p><a href="<?php echo zen_href_link(FILENAME_LOGIN, '', 'SSL'); ?>">Log in to your store account</a> (or create one) to join as an installer — your profile ties to that login so you can edit it later.</p></div>
<?php } else { ?>
<?php if ($p && $p['status'] !== 'approved') { ?><div class="info">Your profile status: <b><?php echo $floorumE($p['status']); ?></b><?php echo $p['status'] === 'pending' ? ' — waiting for store review before it goes public.' : ''; ?></div><?php } ?>
<div class="card"><form method="post" action="<?php echo $floorumLink(['view'=>'join']); ?>" class="formgrid">
<input type="hidden" name="floorum_action" value="save_profile">
<input type="hidden" name="floorum_token" value="<?php echo $floorumE($floorumToken); ?>">
<div class="full"><label>Business / installer name</label><input name="business_name" required maxlength="128" value="<?php echo $floorumE($p['business_name'] ?? ''); ?>" placeholder="Business name"></div>
<div><label>Base town</label><input name="base_town" required maxlength="64" value="<?php echo $floorumE($p['base_town'] ?? ''); ?>" placeholder="Town"></div>
<div><label>Base ZIP</label><input name="base_zip" required maxlength="5" inputmode="numeric" value="<?php echo $floorumE($p['base_zip'] ?? $floorumAccountZip); ?>" placeholder="ZIP"></div>
<div class="full"><label>Towns you serve</label><input name="towns_served" maxlength="255" value="<?php echo $floorumE($p['towns_served'] ?? ''); ?>" placeholder="New Port Richey, Hudson, Trinity…"></div>
<div class="full"><label>Trades</label><div class="tags">
<?php $mine = $p ? array_filter(array_map('trim', explode(',', (string)$p['trades']))) : []; ?>
<?php foreach (ZenxFloorumManager::trades() as $t) { ?><label class="tag" style="cursor:pointer"><input type="checkbox" name="trades[]" value="<?php echo $floorumE($t); ?>"<?php echo in_array($t, $mine, true) ? ' checked' : ''; ?> style="width:auto"> <?php echo $floorumE($t); ?></label><?php } ?>
</div></div>
<div><label>Years installing</label><input name="years_installing" inputmode="numeric" value="<?php echo $floorumE($p['years_installing'] ?? ''); ?>" placeholder="e.g. 12"></div>
<div><label>Phone (public)</label><input name="phone" maxlength="32" value="<?php echo $floorumE($p['phone'] ?? ''); ?>" placeholder="Optional"></div>
<div><label>License</label><select name="license_status">
<?php foreach (['Licensed','Not required for my work','Not yet',''] as $o) { ?><option value="<?php echo $floorumE($o); ?>"<?php echo ($p['license_status'] ?? '') === $o ? ' selected' : ''; ?>><?php echo $o === '' ? 'Prefer not to say' : $floorumE($o); ?></option><?php } ?></select></div>
<div><label>Insurance</label><select name="insurance_status">
<?php foreach (['Insured','Not yet',''] as $o) { ?><option value="<?php echo $floorumE($o); ?>"<?php echo ($p['insurance_status'] ?? '') === $o ? ' selected' : ''; ?>><?php echo $o === '' ? 'Prefer not to say' : $floorumE($o); ?></option><?php } ?></select></div>
<div><label>Contact email</label><input name="email" type="email" maxlength="96" value="<?php echo $floorumE($p['email'] ?? ''); ?>" placeholder="For Floorum messages"></div>
<div><label>Website</label><input name="website" maxlength="255" value="<?php echo $floorumE($p['website'] ?? ''); ?>" placeholder="https://…"></div>
<div class="full"><label>About your work</label><textarea name="about" rows="5" placeholder="Specialties, crew size, free measures, tear-out, baseboards…"><?php echo $floorumE($p['about'] ?? ''); ?></textarea></div>
<button class="full"><?php echo $p ? 'Save profile' : 'Join as installer'; ?></button></form></div>
<?php } ?>
