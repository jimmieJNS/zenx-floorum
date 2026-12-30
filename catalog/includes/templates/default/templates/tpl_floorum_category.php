<?php 
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$b = $floorumData['board']; ?>
<?php if (!$b) { ?><div class="empty">Board not found. <a href="<?php echo $floorumLink(['view'=>'forum']); ?>">Browse the forum</a></div><?php } else { ?>
<h2 class="title"><?php echo $floorumE($b['title']); ?></h2>
<p class="sub"><?php echo $floorumE($b['description']); ?></p>
<div class="cathead"><?php echo $floorumE($b['title']); ?><span><?php echo count($floorumData['threads']); ?> topics</span></div>
<table class="forums"><tr><th>Topic</th><th style="text-align:center">Replies</th><th style="text-align:center">Views</th><th>Last Post</th></tr>
<?php if (empty($floorumData['threads'])) { ?><tr><td colspan="4">No topics yet — start the first one below.</td></tr><?php } ?>
<?php foreach ($floorumData['threads'] as $t) { ?>
<tr><td><?php echo (int)$t['sticky'] ? '<span class="sticky">Sticky</span> ' : ''; ?><div class="forumname" style="font-size:16px"><a href="<?php echo $floorumLink(['view'=>'thread','id'=>(int)$t['thread_id']]); ?>"><?php echo $floorumE($t['title']); ?></a></div>
<div class="forumdesc">by <?php echo $floorumE($t['author_name']); ?><?php echo (int)$t['locked'] ? ' · 🔒 locked' : ''; ?></div></td>
<td class="num"><?php echo max(0, (int)$t['replies'] - 1); ?></td>
<td class="num"><?php echo (int)$t['views']; ?></td>
<td class="lastpost"><?php echo $floorumE(date('M j, Y g:i A', strtotime($t['last_post_at']))); ?></td></tr>
<?php } ?></table>
<?php if ($floorumCustomerId > 0) { ?>
<div class="card"><h3>New topic</h3>
<form method="post" action="<?php echo $floorumLink(['view'=>'category','board'=>$b['slug']]); ?>" class="formgrid">
<input type="hidden" name="floorum_action" value="new_thread">
<input type="hidden" name="floorum_token" value="<?php echo $floorumE($floorumToken); ?>">
<input type="hidden" name="board" value="<?php echo $floorumE($b['slug']); ?>">
<div class="full"><label>Title</label><input name="title" required maxlength="180"></div>
<div class="full"><label>Message</label><textarea name="body" rows="5" required></textarea></div>
<button class="full">Post topic</button></form></div>
<?php } else { ?><div class="info"><a href="<?php echo zen_href_link(FILENAME_LOGIN, '', 'SSL'); ?>">Log in</a> to start a topic.</div><?php } ?>
<?php } ?>
