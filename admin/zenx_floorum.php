<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }
/** Tools > zenX Floorum: settings, link placement, and moderation. */
require 'includes/application_top.php';
global $db, $messageStack;
require_once dirname(__DIR__) . '/catalog/includes/classes/ZenxFloorumManager.php';
ZenxFloorumManager::ensureSchema();
$e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$tokenField = '<input type="hidden" name="securityToken" value="' . $e($_SESSION['securityToken'] ?? '') . '">';
$fp = ZenxFloorumManager::table('profiles');
$fj = ZenxFloorumManager::table('jobs');
$ft = ZenxFloorumManager::table('threads');
$fpo = ZenxFloorumManager::table('posts');
$fm = ZenxFloorumManager::table('messages');
$fr = ZenxFloorumManager::table('reviews');

function floorum_save_setting(string $key, string $value): void
{
    global $db;
    $check = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_key = '" . zen_db_input($key) . "' LIMIT 1");
    if ($check->EOF) {
        $group = $db->Execute("SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP
            . " WHERE configuration_group_title = 'zenX Floorum' LIMIT 1");
        $groupId = $group->EOF ? 1 : (int)$group->fields['configuration_group_id'];
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION
            . " (configuration_title, configuration_key, configuration_value, configuration_description,"
            . " configuration_group_id, sort_order, date_added) VALUES ('" . zen_db_input($key) . "', '"
            . zen_db_input($key) . "', '" . zen_db_input($value) . "', 'Managed in Tools > zenX Floorum.', "
            . $groupId . ", 10, NOW())");
    } else {
        $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
            . zen_db_input($value) . "', last_modified = NOW() WHERE configuration_key = '"
            . zen_db_input($key) . "'");
    }
    if (defined($key)) {
        // Constants reload next request; nothing else needed.
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)($_POST['securityToken'] ?? ''))) {
        $messageStack->add_session('Security token mismatch.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_FLOORUM));
    }
    $action = (string)($_POST['floorum_action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'settings') {
        foreach (['ZENX_FLOORUM_ENABLED', 'ZENX_FLOORUM_APPROVE_PROFILES',
                  'ZENX_FLOORUM_APPROVE_POSTS', 'ZENX_FLOORUM_REVIEWS_ENABLED'] as $key) {
            floorum_save_setting($key, ($_POST[$key] ?? '') === '1' ? '1' : '0');
        }
        floorum_save_setting('ZENX_FLOORUM_LINK_LABEL',
            trim((string)($_POST['ZENX_FLOORUM_LINK_LABEL'] ?? '')) ?: 'The Floorum');
        $placements = array_values(array_intersect(
            array_keys(ZenxFloorumManager::placementOptions()),
            array_map('strval', (array)($_POST['placements'] ?? []))));
        if (in_array('none', $placements, true) || $placements === []) {
            $placements = ['none'];
        }
        floorum_save_setting('ZENX_FLOORUM_LINK_PLACEMENTS', implode(',', $placements));
        $messageStack->add_session('Floorum settings saved.', 'success');
    } elseif ($action === 'profile_status' && $id > 0) {
        $status = in_array($_POST['status'] ?? '', ['approved', 'pending', 'rejected', 'suspended'], true)
            ? $_POST['status'] : 'pending';
        $db->Execute("UPDATE $fp SET status = '$status', last_modified = NOW() WHERE profile_id = $id");
        $messageStack->add_session('Installer profile ' . $status . '.', 'success');
    } elseif ($action === 'profile_flags' && $id > 0) {
        $db->Execute("UPDATE $fp SET featured = " . (($_POST['featured'] ?? '') === '1' ? 1 : 0)
            . ", verified = " . (($_POST['verified'] ?? '') === '1' ? 1 : 0)
            . " WHERE profile_id = $id");
        $messageStack->add_session('Profile flags saved.', 'success');
    } elseif ($action === 'job_status' && $id > 0) {
        $status = in_array($_POST['status'] ?? '', ['open', 'closed', 'removed'], true)
            ? $_POST['status'] : 'closed';
        $db->Execute("UPDATE $fj SET status = '$status', last_modified = NOW() WHERE job_id = $id");
        $messageStack->add_session('Job ' . $status . '.', 'success');
    } elseif ($action === 'thread_status' && $id > 0) {
        $status = in_array($_POST['status'] ?? '', ['approved', 'pending', 'removed'], true)
            ? $_POST['status'] : 'removed';
        $db->Execute("UPDATE $ft SET status = '$status' WHERE thread_id = $id");
        $messageStack->add_session('Topic ' . $status . '.', 'success');
    } elseif ($action === 'thread_flags' && $id > 0) {
        $db->Execute("UPDATE $ft SET sticky = " . (($_POST['sticky'] ?? '') === '1' ? 1 : 0)
            . ", locked = " . (($_POST['locked'] ?? '') === '1' ? 1 : 0)
            . " WHERE thread_id = $id");
        $messageStack->add_session('Topic flags saved.', 'success');
    } elseif ($action === 'post_status' && $id > 0) {
        $status = in_array($_POST['status'] ?? '', ['approved', 'pending', 'removed'], true)
            ? $_POST['status'] : 'removed';
        $db->Execute("UPDATE $fpo SET status = '$status' WHERE post_id = $id");
        $messageStack->add_session('Post ' . $status . '.', 'success');
    } elseif ($action === 'review_status' && $id > 0) {
        $status = in_array($_POST['status'] ?? '', ['approved', 'removed'], true)
            ? $_POST['status'] : 'removed';
        $db->Execute("UPDATE $fr SET status = '$status' WHERE review_id = $id");
        $messageStack->add_session('Review ' . $status . '.', 'success');
    }
    zen_redirect(zen_href_link(FILENAME_ZENX_FLOORUM));
}

$counts = [
    'Pending profiles' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $fp WHERE status='pending'")->fields['c'],
    'Approved profiles' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $fp WHERE status='approved'")->fields['c'],
    'Open jobs' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $fj WHERE status='open'")->fields['c'],
    'Topics' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $ft WHERE status='approved'")->fields['c'],
    'Posts' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $fpo WHERE status='approved'")->fields['c'],
    'Messages' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $fm")->fields['c'],
];
$profiles = [];
$rows = $db->Execute("SELECT * FROM $fp ORDER BY FIELD(status,'pending','approved','suspended','rejected'), featured DESC, business_name LIMIT 200");
while (!$rows->EOF) { $profiles[] = $rows->fields; $rows->MoveNext(); }
$jobs = [];
$rows = $db->Execute("SELECT * FROM $fj WHERE status <> 'removed' ORDER BY FIELD(status,'pending','open','closed'), date_added DESC LIMIT 100");
while (!$rows->EOF) { $jobs[] = $rows->fields; $rows->MoveNext(); }
$threads = [];
$rows = $db->Execute("SELECT t.*, b.title AS board_title FROM $ft t INNER JOIN "
    . ZenxFloorumManager::table('boards') . " b ON b.board_id = t.board_id"
    . " WHERE t.status <> 'removed' ORDER BY FIELD(t.status,'pending','approved'), t.last_post_at DESC LIMIT 100");
while (!$rows->EOF) { $threads[] = $rows->fields; $rows->MoveNext(); }
$posts = [];
$rows = $db->Execute("SELECT p.*, t.title AS thread_title FROM $fpo p INNER JOIN $ft t ON t.thread_id = p.thread_id"
    . " WHERE p.status = 'pending' ORDER BY p.date_added DESC LIMIT 100");
while (!$rows->EOF) { $posts[] = $rows->fields; $rows->MoveNext(); }
$reviews = [];
$rows = $db->Execute("SELECT r.*, p.business_name FROM $fr r INNER JOIN $fp p ON p.profile_id = r.profile_id"
    . " WHERE r.status = 'approved' ORDER BY r.date_added DESC LIMIT 50");
while (!$rows->EOF) { $reviews[] = $rows->fields; $rows->MoveNext(); }
$placements = ZenxFloorumManager::placements();
$boolSettings = [
    'ZENX_FLOORUM_ENABLED' => ['Floorum enabled', 'Master switch for the Floorum pages and link.'],
    'ZENX_FLOORUM_APPROVE_PROFILES' => ['Review installer profiles before public', 'New profiles wait here for approval. Installers can still edit anytime.'],
    'ZENX_FLOORUM_APPROVE_POSTS' => ['Review forum posts and jobs before public', 'Off = posts/jobs go live immediately; remove anything bad below.'],
    'ZENX_FLOORUM_REVIEWS_ENABLED' => ['Installer reviews enabled', 'Customers can review approved installers (one review per customer).'],
];
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>zenX Floorum</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zenx-floorum-admin{padding:18px 22px 28px}
.zenx-floorum-admin h1{color:var(--zenx-primary,#1b3a5c);font-weight:700;margin-top:0}
body.zenx-admin-skin.zenx-dark .zenx-floorum-admin h1{color:#fff}
.zenx-floorum-admin .card{background:#fff;border:1px solid #e1e8f0;border-radius:10px;padding:16px 18px;margin:14px 0;box-shadow:0 1px 4px rgba(0,0,0,.06)}
body.zenx-admin-skin.zenx-dark .zenx-floorum-admin .card{background:#1e242e;border-color:#333c48;color:#dde3ea}
.zenx-floorum-admin .card h3{margin-top:0}
.zenx-floorum-admin .stats{display:flex;flex-wrap:wrap;gap:10px;margin:12px 0 2px}
.zenx-floorum-admin .stat{border:1px solid #e1e8f0;border-radius:8px;padding:8px 14px;font-size:13px}
body.zenx-admin-skin.zenx-dark .zenx-floorum-admin .stat{border-color:#333c48;background:#232b36}
.zenx-floorum-admin .stat strong{font-size:18px;display:block;line-height:1.2}
.zenx-floorum-admin label{display:block;margin:10px 0 4px;font-weight:600}
.zenx-floorum-admin label.check{font-weight:600;margin:12px 0 2px}
.zenx-floorum-admin .hint{font-size:12px;opacity:.75;margin:2px 0 0 22px}
.zenx-floorum-admin .form-control{width:100%;max-width:320px}
body.zenx-admin-skin.zenx-dark .zenx-floorum-admin .form-control{background:#232b36;color:#dde3ea;border-color:#3a4452}
.zenx-floorum-admin .table>tbody>tr>td{vertical-align:middle;padding:8px 12px}
.zenx-floorum-admin .actions{white-space:nowrap;text-align:right}
.zenx-floorum-admin .actions form{display:inline-block;margin-left:4px}
.zenx-floorum-admin .btn{min-height:32px;padding:5px 10px}
.zenx-floorum-admin .empty{padding:14px 4px;opacity:.8}
.zenx-floorum-admin .badge-pending{background:#fff2df;color:#955100;border:1px solid #ffd49a;border-radius:999px;padding:2px 8px;font-size:11px;font-weight:800}
.zxmg-help{border:1px solid #dbe3ec;border-radius:12px;background:#fff;color:#1c2733;padding:12px 16px;margin:14px 0}
.zxmg-help>summary{cursor:pointer;font-weight:700;font-size:16px;list-style:none}
.zxmg-help>summary::-webkit-details-marker{display:none}
.zxmg-help>summary:before{content:"\25B8 ";color:#2b6cb0}
.zxmg-help[open]>summary:before{content:"\25BE "}
.zxmg-help div{margin-top:8px}
.zxmg-badge{display:inline-block;padding:3px 10px;border-radius:999px;background:#e8eef5;color:#1b3a5c;font-size:12px;font-weight:700;white-space:nowrap}
.zxmg-badge.good{background:#dff2e2;color:#14532d}
.zxmg-badge.warn{background:#fdf0d3;color:#713f12}
.zxmg-badge.bad{background:#fbe0e0;color:#7f1d1d}
.zxmg-badge.muted{background:#e5e7eb;color:#374151}
.zxmg-savebar{position:sticky;bottom:0;z-index:25;display:flex;gap:14px;align-items:center;flex-wrap:wrap;background:#fff;border:1px solid #dbe3ec;border-radius:12px;padding:13px 16px;margin-top:16px;box-shadow:0 -2px 10px rgba(0,0,0,.08);color:#1c2733}
.zxmg-unsaved{display:none;font-weight:700;color:#92400e;background:#fef3c7;border-radius:999px;padding:5px 13px}
.zxmg-unsaved.on{display:inline-block}
body.zenx-admin-skin.zenx-dark .zxmg-help{background:#1e242e;border-color:#39434f;color:#e2e8f0}
body.zenx-admin-skin.zenx-dark .zxmg-badge{background:#31435a;color:#d6e7f8}
body.zenx-admin-skin.zenx-dark .zxmg-badge.good{background:#1d4028;color:#b7e4c7}
body.zenx-admin-skin.zenx-dark .zxmg-badge.warn{background:#4a3a17;color:#f5dfae}
body.zenx-admin-skin.zenx-dark .zxmg-badge.bad{background:#4a2222;color:#f3c2c2}
body.zenx-admin-skin.zenx-dark .zxmg-badge.muted{background:#374151;color:#e5e7eb}
body.zenx-admin-skin.zenx-dark .zxmg-savebar{background:#232b36;border-color:#39434f;color:#e2e8f0}
body.zenx-admin-skin.zenx-dark .zxmg-unsaved{color:#fde68a;background:#4a3a17}
</style>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid zenx-floorum-admin">
<h1>zenX Floorum</h1>
<p>Installer finder, job classifieds, and flooring forum. Accounts are store
customer accounts; installers edit their own profiles from My Floorum.</p>
<details class="zxmg-help"><summary>How It Works</summary><div>
<p>Find an Installer lists approved profiles closest-first from the customer's account ZIP (or a town/ZIP they type) &mdash; exact addresses are never shown. Customers post jobs, installers reply by private message, and the forum boards run inside your store template. Accounts are ordinary store customer accounts, no second login.</p>
<p>Moderate here: approve/suspend/reject profiles, close/remove jobs, approve/remove topics and posts, sticky/lock, remove reviews. Link placement below chooses where the Floorum link appears (header, utility bar, Resources, footer, category menu, sidebox, any combination, or none).</p>
</div></details>
<div class="stats">
<?php foreach ($counts as $label => $c) { ?>
<div class="stat"><strong><?php echo $c; ?></strong> <?php echo $e($label); ?></div>
<?php } ?>
</div>

<div class="card"><h3>Settings &amp; link placement</h3>
<form method="post" data-zxmg-dirty action="<?php echo zen_href_link(FILENAME_ZENX_FLOORUM); ?>">
<?php echo $tokenField; ?>
<input type="hidden" name="floorum_action" value="settings">
<?php foreach ($boolSettings as $key => [$label, $hint]) { ?>
<label class="check"><input type="checkbox" name="<?php echo $e($key); ?>" value="1"<?php
    echo ZenxFloorumManager::setting($key) === '1' ? ' checked' : ''; ?>>
<?php echo $e($label); ?></label>
<p class="hint"><?php echo $e($hint); ?></p>
<?php } ?>
<label for="fl-label">Link label</label>
<input class="form-control" type="text" id="fl-label" name="ZENX_FLOORUM_LINK_LABEL"
 value="<?php echo $e(ZenxFloorumManager::setting('ZENX_FLOORUM_LINK_LABEL')); ?>">
<label>Show the Floorum link in (pick any combination)</label>
<?php foreach (ZenxFloorumManager::placementOptions() as $key => $label) { ?>
<label class="check"><input type="checkbox" name="placements[]" value="<?php echo $e($key); ?>"<?php
    echo ($key === 'none' ? $placements === [] : in_array($key, $placements, true)) ? ' checked' : ''; ?>>
<?php echo $e($label); ?></label>
<?php } ?>
<p class="hint">Sidebox also needs the box turned on in Layout Boxes Controller.
Choosing None (or nothing) removes every automatic link.</p>
<div class="zxmg-savebar"><button type="submit" class="btn btn-primary">Save settings</button><span class="zxmg-unsaved">Unsaved changes</span></div>
</form></div>

<div class="card"><h3>Installer profiles (<?php echo count($profiles); ?>)</h3>
<?php if ($profiles === []) { ?><div class="empty">No profiles yet.</div><?php } else { ?>
<table class="table"><thead><tr><th>Business</th><th>Town / ZIP</th><th>Trades</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($profiles as $p) { ?>
<tr><td><b><?php echo $e($p['business_name']); ?></b>
<?php echo $p['website'] !== '' ? '<br><a href="' . $e($p['website']) . '" target="_blank" rel="noopener">' . $e($p['website']) . '</a>' : ''; ?>
<?php echo $p['phone'] !== '' ? '<br>' . $e($p['phone']) : ''; ?></td>
<td><?php echo $e($p['base_town'] . ' ' . $p['base_zip']); ?><br><?php echo $e($p['towns_served']); ?></td>
<td><?php echo $e($p['trades']); ?></td>
<td><?php echo $p['status'] === 'pending' ? '<span class="badge-pending">PENDING</span>' : $e($p['status']); ?>
<?php echo (int)$p['featured'] ? '<br>Featured' : ''; ?><?php echo (int)$p['verified'] ? '<br>Verified' : ''; ?></td>
<td class="actions">
<?php foreach (['approved' => 'Approve', 'suspended' => 'Suspend', 'rejected' => 'Reject'] as $st => $label) { ?>
<?php if ($p['status'] !== $st) { ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_FLOORUM); ?>"><?php echo $tokenField; ?>
<input type="hidden" name="floorum_action" value="profile_status">
<input type="hidden" name="id" value="<?php echo (int)$p['profile_id']; ?>">
<input type="hidden" name="status" value="<?php echo $st; ?>">
<button class="btn btn-default"><?php echo $label; ?></button></form>
<?php } } ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_FLOORUM); ?>"><?php echo $tokenField; ?>
<input type="hidden" name="floorum_action" value="profile_flags">
<input type="hidden" name="id" value="<?php echo (int)$p['profile_id']; ?>">
<label style="display:inline;font-weight:400"><input type="checkbox" name="featured" value="1"<?php echo (int)$p['featured'] ? ' checked' : ''; ?>> Featured</label>
<label style="display:inline;font-weight:400"><input type="checkbox" name="verified" value="1"<?php echo (int)$p['verified'] ? ' checked' : ''; ?>> Verified</label>
<button class="btn btn-default">Save</button></form>
</td></tr>
<?php } ?></tbody></table><?php } ?></div>

<div class="card"><h3>Jobs (<?php echo count($jobs); ?>)</h3>
<?php if ($jobs === []) { ?><div class="empty">No jobs yet.</div><?php } else { ?>
<table class="table"><thead><tr><th>Title</th><th>Town</th><th>Status</th><th>Posted</th><th></th></tr></thead><tbody>
<?php foreach ($jobs as $j) { ?>
<tr><td><b><?php echo $e($j['title']); ?></b><br><?php echo $e(mb_strimwidth(strip_tags((string)$j['description']), 0, 120, '…')); ?></td>
<td><?php echo $e(trim($j['town'] . ' ' . $j['zip'])); ?></td>
<td><?php echo $j['status'] === 'pending' ? '<span class="badge-pending">PENDING</span>' : $e($j['status']); ?></td>
<td><?php echo $e(date('M j, Y', strtotime($j['date_added']))); ?></td>
<td class="actions">
<?php foreach (['open' => 'Open', 'closed' => 'Close', 'removed' => 'Remove'] as $st => $label) { ?>
<?php if ($j['status'] !== $st) { ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_FLOORUM); ?>"><?php echo $tokenField; ?>
<input type="hidden" name="floorum_action" value="job_status">
<input type="hidden" name="id" value="<?php echo (int)$j['job_id']; ?>">
<input type="hidden" name="status" value="<?php echo $st; ?>">
<button class="btn btn-default"><?php echo $label; ?></button></form>
<?php } } ?></td></tr>
<?php } ?></tbody></table><?php } ?></div>

<div class="card"><h3>Forum topics (<?php echo count($threads); ?>)</h3>
<?php if ($threads === []) { ?><div class="empty">No topics yet.</div><?php } else { ?>
<table class="table"><thead><tr><th>Topic</th><th>Board</th><th>Author</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($threads as $t) { ?>
<tr><td><b><?php echo $e($t['title']); ?></b><?php echo (int)$t['sticky'] ? ' · sticky' : ''; ?><?php echo (int)$t['locked'] ? ' · locked' : ''; ?></td>
<td><?php echo $e($t['board_title']); ?></td><td><?php echo $e($t['author_name']); ?></td>
<td><?php echo $t['status'] === 'pending' ? '<span class="badge-pending">PENDING</span>' : $e($t['status']); ?></td>
<td class="actions">
<?php foreach (['approved' => 'Approve', 'removed' => 'Remove'] as $st => $label) { ?>
<?php if ($t['status'] !== $st) { ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_FLOORUM); ?>"><?php echo $tokenField; ?>
<input type="hidden" name="floorum_action" value="thread_status">
<input type="hidden" name="id" value="<?php echo (int)$t['thread_id']; ?>">
<input type="hidden" name="status" value="<?php echo $st; ?>">
<button class="btn btn-default"><?php echo $label; ?></button></form>
<?php } } ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_FLOORUM); ?>"><?php echo $tokenField; ?>
<input type="hidden" name="floorum_action" value="thread_flags">
<input type="hidden" name="id" value="<?php echo (int)$t['thread_id']; ?>">
<label style="display:inline;font-weight:400"><input type="checkbox" name="sticky" value="1"<?php echo (int)$t['sticky'] ? ' checked' : ''; ?>> Sticky</label>
<label style="display:inline;font-weight:400"><input type="checkbox" name="locked" value="1"<?php echo (int)$t['locked'] ? ' checked' : ''; ?>> Locked</label>
<button class="btn btn-default">Save</button></form>
</td></tr>
<?php } ?></tbody></table><?php } ?></div>

<?php if ($posts !== []) { ?>
<div class="card"><h3>Pending posts (<?php echo count($posts); ?>)</h3>
<table class="table"><thead><tr><th>Post</th><th>Topic</th><th>Author</th><th></th></tr></thead><tbody>
<?php foreach ($posts as $post) { ?>
<tr><td><?php echo $e(mb_strimwidth(strip_tags((string)$post['body']), 0, 160, '…')); ?></td>
<td><?php echo $e($post['thread_title']); ?></td><td><?php echo $e($post['author_name']); ?></td>
<td class="actions">
<?php foreach (['approved' => 'Approve', 'removed' => 'Remove'] as $st => $label) { ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_FLOORUM); ?>"><?php echo $tokenField; ?>
<input type="hidden" name="floorum_action" value="post_status">
<input type="hidden" name="id" value="<?php echo (int)$post['post_id']; ?>">
<input type="hidden" name="status" value="<?php echo $st; ?>">
<button class="btn btn-default"><?php echo $label; ?></button></form>
<?php } ?></td></tr>
<?php } ?></tbody></table></div>
<?php } ?>

<div class="card"><h3>Recent reviews (<?php echo count($reviews); ?>)</h3>
<?php if ($reviews === []) { ?><div class="empty">No reviews yet.</div><?php } else { ?>
<table class="table"><thead><tr><th>Installer</th><th>Rating</th><th>Review</th><th></th></tr></thead><tbody>
<?php foreach ($reviews as $r) { ?>
<tr><td><?php echo $e($r['business_name']); ?></td>
<td><?php echo str_repeat('★', (int)$r['rating']); ?></td>
<td><b><?php echo $e($r['author_name']); ?></b><br><?php echo $e(mb_strimwidth(strip_tags((string)$r['body']), 0, 160, '…')); ?></td>
<td class="actions">
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_FLOORUM); ?>"><?php echo $tokenField; ?>
<input type="hidden" name="floorum_action" value="review_status">
<input type="hidden" name="id" value="<?php echo (int)$r['review_id']; ?>">
<input type="hidden" name="status" value="removed">
<button class="btn btn-default">Remove</button></form></td></tr>
<?php } ?></tbody></table><?php } ?></div>
</div>
<script>
(function(){var dirty=false;
document.querySelectorAll('form[data-zxmg-dirty]').forEach(function(f){
  function mark(){dirty=true;var u=f.querySelector('.zxmg-unsaved');if(u)u.classList.add('on');}
  f.addEventListener('input',mark);f.addEventListener('change',mark);
  f.addEventListener('submit',function(){dirty=false;});
});
window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue='';}});
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
