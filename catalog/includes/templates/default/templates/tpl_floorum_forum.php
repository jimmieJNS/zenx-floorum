<?php if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); } ?>
<h2 class="title">Forum</h2>
<p class="sub">Ask questions, show finished work, and talk shop.</p>
<div class="cathead">Talk Flooring<span>Pick a board</span></div>
<table class="forums"><tr><th>Forum</th><th style="text-align:center">Topics</th><th style="text-align:center">Posts</th><th>Last Post</th></tr>
<?php foreach ($floorumData['boards'] as $b) { ?>
<tr><td><div class="icon">💬</div><div class="forumname"><a href="<?php echo $floorumLink(['view'=>'category','board'=>$b['slug']]); ?>"><?php echo $floorumE($b['title']); ?></a></div><div class="forumdesc"><?php echo $floorumE($b['description']); ?></div></td>
<td class="num"><?php echo (int)$b['topics']; ?><small>Topics</small></td>
<td class="num"><?php echo (int)$b['posts']; ?><small>Posts</small></td>
<td class="lastpost"><?php if ($b['last']) { ?><a href="<?php echo $floorumLink(['view'=>'thread','id'=>(int)$b['last']['thread_id']]); ?>"><?php echo $floorumE($b['last']['title']); ?></a><br>by <?php echo $floorumE($b['last']['author_name']); ?><?php } else { ?>No topics yet<?php } ?></td></tr>
<?php } ?></table>
