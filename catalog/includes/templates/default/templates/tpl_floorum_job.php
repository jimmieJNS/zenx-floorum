<?php 
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$j = $floorumData['job']; ?>
<?php if (!$j) { ?><div class="empty">Job not found. <a href="<?php echo $floorumLink(['view'=>'jobs']); ?>">Browse jobs</a></div><?php } else { ?>
<span class="badge"><?php echo $floorumE(strtoupper($j['status'])); ?> JOB</span>
<h2 class="title"><?php echo $floorumE($j['title']); ?></h2>
<p class="sub">📍 <?php echo $floorumE(trim($j['town'] . ' ' . $j['zip'])); ?>
<?php echo $j['flooring_type'] !== '' ? ' · ' . $floorumE($j['flooring_type']) : ''; ?>
<?php echo (int)$j['sqft'] > 0 ? ' · ' . number_format((int)$j['sqft']) . ' sq ft' : ''; ?>
<?php echo $j['timing'] !== '' ? ' · ' . $floorumE($j['timing']) : ''; ?>
· Posted <?php echo $floorumE(date('M j, Y', strtotime($j['date_added']))); ?></p>
<div class="grid2">
<div class="card"><h3>Job details</h3><p><?php echo nl2br($floorumE($j['description'])); ?></p>
<?php if ((int)$j['customers_id'] === $floorumCustomerId) { ?>
<form method="post" action="<?php echo $floorumLink(['view'=>'my']); ?>">
<input type="hidden" name="floorum_action" value="job_status">
<input type="hidden" name="floorum_token" value="<?php echo $floorumE($floorumToken); ?>">
<input type="hidden" name="job_id" value="<?php echo (int)$j['job_id']; ?>">
<input type="hidden" name="status" value="<?php echo $j['status'] === 'open' ? 'closed' : 'open'; ?>">
<button class="secondary"><?php echo $j['status'] === 'open' ? 'Close this job' : 'Reopen this job'; ?></button></form>
<?php } ?></div>
<div class="card"><h3>Reply to this job</h3>
<?php if ($j['status'] !== 'open') { ?><p class="meta">This job is <?php echo $floorumE($j['status']); ?>.</p>
<?php } elseif ($floorumCustomerId > 0 && (int)$j['customers_id'] !== $floorumCustomerId) { ?>
<form method="post" action="<?php echo $floorumLink(['view'=>'job','id'=>(int)$j['job_id']]); ?>" class="formgrid">
<input type="hidden" name="floorum_action" value="job_reply">
<input type="hidden" name="floorum_token" value="<?php echo $floorumE($floorumToken); ?>">
<input type="hidden" name="job_id" value="<?php echo (int)$j['job_id']; ?>">
<div class="full"><label>Your reply</label><textarea name="body" rows="5" required placeholder="Availability, questions, price to measure…"></textarea></div>
<button class="full">Send reply</button></form>
<?php } elseif ($floorumCustomerId > 0) { ?><p class="meta">This is your job post. Installer replies land in <a href="<?php echo $floorumLink(['view'=>'my']); ?>">My Floorum</a> messages.</p>
<?php } else { ?><p class="meta"><a href="<?php echo zen_href_link(FILENAME_LOGIN, '', 'SSL'); ?>">Log in</a> to reply to this job.</p><?php } ?>
</div></div>
<?php } ?>
