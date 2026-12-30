<?php if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); } ?>
<h2 class="title">Job Classifieds</h2>
<p class="sub">Customers post the job. Local installers reply with questions, availability, and a price to measure. <a href="<?php echo $floorumLink(['view'=>'postjob']); ?>">Post a job</a></p>
<?php if (empty($floorumData['jobs'])) { ?>
<div class="empty">No open jobs yet — <a href="<?php echo $floorumLink(['view'=>'postjob']); ?>">post the first job</a>.</div>
<?php } else { ?>
<div class="grid">
<?php foreach ($floorumData['jobs'] as $j) { ?>
<article class="card"><span class="badge">OPEN JOB</span>
<h3><a href="<?php echo $floorumLink(['view'=>'job','id'=>(int)$j['job_id']]); ?>"><?php echo $floorumE($j['title']); ?></a></h3>
<p class="meta">📍 <?php echo $floorumE(trim($j['town'] . ' ' . $j['zip'])); ?>
<?php echo $j['flooring_type'] !== '' ? ' · ' . $floorumE($j['flooring_type']) : ''; ?>
<?php echo (int)$j['sqft'] > 0 ? ' · ' . number_format((int)$j['sqft']) . ' sq ft' : ''; ?>
<?php echo $j['timing'] !== '' ? ' · ' . $floorumE($j['timing']) : ''; ?></p>
<p class="meta"><?php echo $floorumE(mb_strimwidth(strip_tags((string)$j['description']), 0, 160, '…')); ?></p>
<p class="meta">Posted <?php echo $floorumE(date('M j, Y', strtotime($j['date_added']))); ?></p>
<a class="btn secondary" href="<?php echo $floorumLink(['view'=>'job','id'=>(int)$j['job_id']]); ?>">View / reply</a></article>
<?php } ?>
</div>
<?php } ?>
