<?php if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); } ?>
<h2 class="title">Local flooring help, without calling around all day.</h2>
<p class="sub">Customers find installers near their town, post a job for local pros to answer, and ask questions in the forum. Installers build a profile and pick up work in the areas they serve.</p>
<form class="search" action="index.php" method="get"><input type="hidden" name="main_page" value="floorum"><input type="hidden" name="view" value="installers">
<input name="zip" value="<?php echo $floorumE($floorumUserZip); ?>" placeholder="Town or ZIP" aria-label="Town or ZIP">
<select name="trade" aria-label="Flooring type"><option value="">All flooring types</option>
<?php foreach (ZenxFloorumManager::trades() as $t) { ?><option><?php echo $floorumE($t); ?></option><?php } ?></select>
<select name="distance" aria-label="Distance"><option value="999">Any distance</option><option value="10">Within 10 miles</option><option value="25">Within 25 miles</option><option value="50">Within 50 miles</option></select>
<button>Find installers</button></form>
<div class="cathead">Find Help &amp; Get Hired<span>Customers and installers finding each other</span></div>
<table class="forums"><tr><th>Forum</th><th style="text-align:center">Count</th><th>Latest</th></tr>
<tr><td><div class="icon">🧰</div><div class="forumname"><a href="<?php echo $floorumLink(['view'=>'installers']); ?>">Find an Installer</a></div><div class="forumdesc">Installer profiles by town, trade, reviews, and distance from your ZIP.</div></td>
<td class="num"><?php echo (int)$floorumData['counts']['profiles']; ?><small>Profiles</small></td>
<td class="lastpost"><?php if (!empty($floorumData['profiles'])) { $p = $floorumData['profiles'][0]; ?><a href="<?php echo $floorumLink(['view'=>'installer','id'=>(int)$p['profile_id']]); ?>"><?php echo $floorumE($p['business_name']); ?></a><br><?php echo $floorumE($p['base_town']); ?><?php } else { ?>No profiles yet — <a href="<?php echo $floorumLink(['view'=>'join']); ?>">join as an installer</a><?php } ?></td></tr>
<tr><td><div class="icon">📋</div><div class="forumname"><a href="<?php echo $floorumLink(['view'=>'jobs']); ?>">Job Classifieds</a></div><div class="forumdesc">Customers post the job. Local installers reply with questions, availability, and a price to measure.</div></td>
<td class="num"><?php echo (int)$floorumData['counts']['jobs']; ?><small>Open jobs</small></td>
<td class="lastpost"><a href="<?php echo $floorumLink(['view'=>'postjob']); ?>">Post a job</a></td></tr>
<tr><td><div class="icon">➕</div><div class="forumname"><a href="<?php echo $floorumLink(['view'=>'join']); ?>">Join as Installer</a></div><div class="forumdesc">Free basic profile. Edit your info anytime from My Floorum.</div></td>
<td class="num">—</td><td class="lastpost"><a href="<?php echo $floorumLink(['view'=>'join']); ?>">Join free to start</a></td></tr></table>
<div class="cathead">Talk Flooring<span>Questions, photos, and installer know-how</span></div>
<table class="forums"><tr><th>Forum</th><th style="text-align:center">Topics</th><th style="text-align:center">Posts</th><th>Last Post</th></tr>
<?php foreach ($floorumData['boards'] as $b) { ?>
<tr><td><div class="icon">💬</div><div class="forumname"><a href="<?php echo $floorumLink(['view'=>'category','board'=>$b['slug']]); ?>"><?php echo $floorumE($b['title']); ?></a></div><div class="forumdesc"><?php echo $floorumE($b['description']); ?></div></td>
<td class="num"><?php echo (int)$b['topics']; ?><small>Topics</small></td>
<td class="num"><?php echo (int)$b['posts']; ?><small>Posts</small></td>
<td class="lastpost"><?php if ($b['last']) { ?><a href="<?php echo $floorumLink(['view'=>'thread','id'=>(int)$b['last']['thread_id']]); ?>"><?php echo $floorumE($b['last']['title']); ?></a><br>by <?php echo $floorumE($b['last']['author_name']); ?><?php } else { ?>No topics yet — be the first<?php } ?></td></tr>
<?php } ?></table>
<div class="statsbar">
<div class="statbox"><b><?php echo (int)$floorumData['counts']['profiles']; ?></b><span>Installer profiles</span></div>
<div class="statbox"><b><?php echo (int)$floorumData['counts']['jobs']; ?></b><span>Open jobs</span></div>
<div class="statbox"><b><?php echo (int)$floorumData['counts']['topics']; ?></b><span>Topics</span></div>
<div class="statbox"><b><?php echo (int)$floorumData['counts']['posts']; ?></b><span>Posts</span></div></div>
