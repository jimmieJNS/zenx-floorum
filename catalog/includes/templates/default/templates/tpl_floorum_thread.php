<?php 
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$t = $floorumData['thread']; ?>
<?php if (!$t) { ?><div class="empty">Topic not found. <a href="<?php echo $floorumLink(['view'=>'forum']); ?>">Browse the forum</a></div><?php } else { ?>
<p class="meta"><a href="<?php echo $floorumLink(['view'=>'category','board'=>$t['board_slug']]); ?>"><?php echo $floorumE($t['board_title']); ?></a></p>
<h2 class="title"><?php echo $floorumE($t['title']); ?></h2>
<?php foreach ($floorumData['posts'] as $post) { ?>
<div class="post"><div class="postuser"><div class="avatar"><?php echo $floorumE(strtoupper(substr($post['author_name'], 0, 1))); ?></div>
<div><b><?php echo $floorumE($post['author_name']); ?></b><div class="meta"><?php echo (int)$post['customers_id'] === 0 ? 'Store Team' : 'Member'; ?></div></div></div>
<div class="postbody"><div class="postmeta"><?php echo $floorumE(date('M j, Y g:i A', strtotime($post['date_added']))); ?></div>
<?php echo nl2br($floorumE($post['body'])); ?></div></div>
<?php } ?>
<?php if ((int)$t['locked'] === 1) { ?><div class="info">🔒 This topic is locked.</div>
<?php } elseif ($floorumCustomerId > 0) { ?>
<div class="card"><h3>Reply</h3>
<form method="post" action="<?php echo $floorumLink(['view'=>'thread','id'=>(int)$t['thread_id']]); ?>" class="formgrid">
<input type="hidden" name="floorum_action" value="reply">
<input type="hidden" name="floorum_token" value="<?php echo $floorumE($floorumToken); ?>">
<input type="hidden" name="thread_id" value="<?php echo (int)$t['thread_id']; ?>">
<div class="full"><label>Your reply</label><textarea name="body" rows="5" required></textarea></div>
<button class="full">Post reply</button></form></div>
<?php } else { ?><div class="info"><a href="<?php echo zen_href_link(FILENAME_LOGIN, '', 'SSL'); ?>">Log in</a> to reply.</div><?php } ?>
<?php } ?>
