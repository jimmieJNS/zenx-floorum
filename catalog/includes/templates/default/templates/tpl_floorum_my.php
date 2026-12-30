<?php if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); } ?>
<h2 class="title">My Floorum</h2>
<?php if ($floorumCustomerId <= 0) { ?>
<div class="card"><p><a href="<?php echo zen_href_link(FILENAME_LOGIN, '', 'SSL'); ?>">Log in to your store account</a> to see your installer profile, jobs, and messages.</p></div>
<?php } else { ?>
<div class="grid2">
<div class="card"><h3>Installer profile</h3>
<?php if ($floorumMyProfile) { ?>
<p><b><?php echo $floorumE($floorumMyProfile['business_name']); ?></b> — status: <b><?php echo $floorumE($floorumMyProfile['status']); ?></b></p>
<p class="meta"><?php echo $floorumE($floorumMyProfile['base_town'] . ' ' . $floorumMyProfile['base_zip']); ?> · <?php echo $floorumE($floorumMyProfile['trades']); ?></p>
<a class="btn secondary" href="<?php echo $floorumLink(['view'=>'join']); ?>">Edit profile</a>
<?php if ($floorumMyProfile['status'] === 'approved') { ?> <a class="btn secondary" href="<?php echo $floorumLink(['view'=>'installer','id'=>(int)$floorumMyProfile['profile_id']]); ?>">View public profile</a><?php } ?>
<?php } else { ?>
<p class="meta">No installer profile yet.</p>
<a class="btn secondary" href="<?php echo $floorumLink(['view'=>'join']); ?>">Join as installer — free</a>
<?php } ?></div>
<div class="card"><h3>My job posts</h3>
<?php if (empty($floorumData['my_jobs'])) { ?><p class="meta">No jobs posted yet.</p><?php } ?>
<?php foreach ($floorumData['my_jobs'] as $j) { ?>
<p><a href="<?php echo $floorumLink(['view'=>'job','id'=>(int)$j['job_id']]); ?>"><?php echo $floorumE($j['title']); ?></a>
<span class="meta">— <?php echo $floorumE($j['status']); ?>, <?php echo $floorumE($j['town']); ?></span></p>
<?php } ?>
<a class="btn secondary" href="<?php echo $floorumLink(['view'=>'postjob']); ?>">Post a job</a></div>
</div>
<div class="card" style="margin-top:16px"><h3>Messages<?php echo $floorumUnread > 0 ? ' (' . (int)$floorumUnread . ' unread)' : ''; ?></h3>
<?php if (empty($floorumData['messages'])) { ?><p class="meta">No messages yet. Installer replies and customer messages land here.</p><?php } ?>
<?php foreach ($floorumData['messages'] as $m) { ?>
<div style="border-bottom:1px solid #e3ebf4;padding:10px 0">
<b><?php echo $floorumE($m['subject']); ?></b><?php echo (int)$m['is_read'] === 0 ? ' <span class="badge">NEW</span>' : ''; ?>
<div class="meta">From <?php echo $floorumE($m['from_name']); ?> · <?php echo $floorumE(date('M j, Y g:i A', strtotime($m['date_added']))); ?></div>
<p><?php echo nl2br($floorumE($m['body'])); ?></p></div>
<?php } ?>
<?php if (!empty($floorumData['messages'])) { ?>
<form method="post" action="<?php echo $floorumLink(['view'=>'my']); ?>" style="margin-top:12px">
<input type="hidden" name="floorum_action" value="mark_read">
<input type="hidden" name="floorum_token" value="<?php echo $floorumE($floorumToken); ?>">
<button class="secondary">Mark all read</button></form>
<?php } ?></div>
<?php if (!empty($floorumData['my_threads'])) { ?>
<div class="card" style="margin-top:16px"><h3>My topics</h3>
<?php foreach ($floorumData['my_threads'] as $t) { ?>
<p><a href="<?php echo $floorumLink(['view'=>'thread','id'=>(int)$t['thread_id']]); ?>"><?php echo $floorumE($t['title']); ?></a>
<span class="meta">— <?php echo $floorumE($t['status']); ?></span></p>
<?php } ?></div>
<?php } ?>
<?php } ?>
