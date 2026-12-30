<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * zenX Floorum: installer finder / job classifieds / forum inside the
 * store template. Accounts are ordinary store customer accounts.
 */
if (!class_exists('ZenxFloorumManager', false)) {
    require_once dirname(__DIR__, 3) . '/classes/ZenxFloorumManager.php';
}

$floorumViews = ['home', 'installers', 'installer', 'jobs', 'job', 'forum',
    'category', 'thread', 'postjob', 'join', 'my'];
$floorumView = isset($_GET['view']) && in_array($_GET['view'], $floorumViews, true)
    ? $_GET['view'] : 'home';
$floorumTitles = ['home' => 'Forum Home', 'installers' => 'Find an Installer',
    'installer' => 'Installer Profile', 'jobs' => 'Job Classifieds',
    'job' => 'Job Post', 'forum' => 'Forum', 'category' => 'Forum Category',
    'thread' => 'Forum Thread', 'postjob' => 'Post a Job',
    'join' => 'Join as Installer', 'my' => 'My Floorum'];
$floorumIndexableViews = ['home', 'installers', 'installer', 'jobs', 'job', 'forum', 'category', 'thread'];
$robotsNoIndex = !in_array($floorumView, $floorumIndexableViews, true);

$floorumCustomerId = (int)($_SESSION['customer_id'] ?? 0);
$floorumAccountZip = '';
if ($floorumCustomerId > 0) {
    $floorumAddr = $db->Execute("SELECT a.entry_postcode FROM " . TABLE_ADDRESS_BOOK . " a
        INNER JOIN " . TABLE_CUSTOMERS . " c ON c.customers_default_address_id = a.address_book_id
        WHERE c.customers_id = " . $floorumCustomerId . " LIMIT 1");
    if (!$floorumAddr->EOF) {
        $floorumAccountZip = preg_replace('/[^0-9]/', '', substr((string)$floorumAddr->fields['entry_postcode'], 0, 5));
    }
}
$floorumUserZip = ZenxFloorumManager::resolveZip((string)($_GET['zip'] ?? '')) ?: $floorumAccountZip;

if (empty($_SESSION['floorum_token'])) {
    $_SESSION['floorum_token'] = bin2hex(random_bytes(16));
}
$floorumToken = $_SESSION['floorum_token'];
$floorumE = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$floorumLink = static fn(array $params = []) => zen_href_link('floorum',
    http_build_query($params), 'SSL');

ZenxFloorumManager::ensureSchema();
$fp = ZenxFloorumManager::table('profiles');
$fj = ZenxFloorumManager::table('jobs');
$fb = ZenxFloorumManager::table('boards');
$ft = ZenxFloorumManager::table('threads');
$fpo = ZenxFloorumManager::table('posts');
$fm = ZenxFloorumManager::table('messages');
$fr = ZenxFloorumManager::table('reviews');

$floorumMyProfile = null;
if ($floorumCustomerId > 0) {
    $row = $db->Execute("SELECT * FROM $fp WHERE customers_id = $floorumCustomerId LIMIT 1");
    if (!$row->EOF) {
        $floorumMyProfile = $row->fields;
    }
}
$floorumUnread = 0;
if ($floorumCustomerId > 0) {
    $row = $db->Execute("SELECT COUNT(*) AS c FROM $fm WHERE is_read = 0 AND (to_customers_id = $floorumCustomerId"
        . ($floorumMyProfile ? " OR to_profile_id = " . (int)$floorumMyProfile['profile_id'] : '') . ")");
    $floorumUnread = (int)$row->fields['c'];
}

// ---------- POST actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['floorum_action'] ?? '');
    if (!hash_equals($floorumToken, (string)($_POST['floorum_token'] ?? ''))) {
        $messageStack->add_session('floorum', 'Security token mismatch — please try again.', 'error');
        zen_redirect($floorumLink(['view' => $floorumView]));
    }
    if ($floorumCustomerId <= 0) {
        $messageStack->add_session('login', 'Please log in to your store account to use The Floorum.', 'caution');
        zen_redirect(zen_href_link(FILENAME_LOGIN, '', 'SSL'));
    }
    $myName = ZenxFloorumManager::customerName($floorumCustomerId);
    $approvePosts = ZenxFloorumManager::setting('ZENX_FLOORUM_APPROVE_POSTS') === '1';

    if ($action === 'save_profile') {
        $name = trim((string)($_POST['business_name'] ?? ''));
        $town = trim((string)($_POST['base_town'] ?? ''));
        $zip = preg_replace('/[^0-9]/', '', substr((string)($_POST['base_zip'] ?? ''), 0, 5));
        $trades = array_values(array_intersect(ZenxFloorumManager::trades(),
            array_map('strval', (array)($_POST['trades'] ?? []))));
        $website = trim((string)($_POST['website'] ?? ''));
        if ($website !== '' && !preg_match('#^https?://#i', $website)) {
            $website = 'https://' . $website;
        }
        if ($name === '' || $town === '' || $zip === '' || $trades === []) {
            $messageStack->add_session('floorum', 'Business name, base town, base ZIP, and at least one trade are required.', 'error');
            zen_redirect($floorumLink(['view' => 'join']));
        }
        $fields = [
            'business_name' => $name, 'base_town' => $town, 'base_zip' => $zip,
            'towns_served' => trim((string)($_POST['towns_served'] ?? '')),
            'trades' => implode(', ', $trades),
            'years_installing' => max(0, min(80, (int)($_POST['years_installing'] ?? 0))),
            'license_status' => trim((string)($_POST['license_status'] ?? '')),
            'insurance_status' => trim((string)($_POST['insurance_status'] ?? '')),
            'about' => trim((string)($_POST['about'] ?? '')),
            'phone' => trim((string)($_POST['phone'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'website' => $website,
        ];
        if ($floorumMyProfile) {
            $sets = [];
            foreach ($fields as $k => $v) {
                $sets[] = "$k = '" . zen_db_input((string)$v) . "'";
            }
            $db->Execute("UPDATE $fp SET " . implode(', ', $sets)
                . ", last_modified = NOW() WHERE profile_id = " . (int)$floorumMyProfile['profile_id']);
            $messageStack->add_session('floorum', 'Your installer profile was updated.', 'success');
        } else {
            $status = ZenxFloorumManager::setting('ZENX_FLOORUM_APPROVE_PROFILES') === '1' ? 'pending' : 'approved';
            $cols = implode(', ', array_keys($fields));
            $vals = implode(', ', array_map(static fn($v) => "'" . zen_db_input((string)$v) . "'", $fields));
            $db->Execute("INSERT INTO $fp (customers_id, $cols, status, date_added, last_modified) VALUES ("
                . "$floorumCustomerId, $vals, '$status', NOW(), NOW())");
            $messageStack->add_session('floorum', $status === 'pending'
                ? 'Profile submitted — the store reviews profiles before they go public. You can edit it anytime from My Floorum.'
                : 'Your installer profile is live.', 'success');
            ZenxFloorumManager::notifyStore('New Floorum installer profile: ' . $name,
                "$name ($town $zip) submitted an installer profile"
                . ($status === 'pending' ? ' and is waiting for approval in Admin > Tools > zenX Floorum.' : ' and is now public.'));
        }
        zen_redirect($floorumLink(['view' => 'my']));
    }

    if ($action === 'post_job') {
        $title = trim((string)($_POST['title'] ?? ''));
        $town = trim((string)($_POST['town'] ?? ''));
        $zip = preg_replace('/[^0-9]/', '', substr((string)($_POST['zip'] ?? ''), 0, 5));
        $desc = trim((string)($_POST['description'] ?? ''));
        if ($title === '' || $town === '' || $desc === '') {
            $messageStack->add_session('floorum', 'Job title, town, and description are required.', 'error');
            zen_redirect($floorumLink(['view' => 'postjob']));
        }
        $status = $approvePosts ? 'pending' : 'open';
        $db->Execute("INSERT INTO $fj (customers_id, title, town, zip, flooring_type, sqft, timing, description, status, date_added, last_modified) VALUES ("
            . "$floorumCustomerId, '" . zen_db_input($title) . "', '" . zen_db_input($town) . "', '"
            . zen_db_input($zip) . "', '" . zen_db_input(trim((string)($_POST['flooring_type'] ?? ''))) . "', "
            . max(0, (int)($_POST['sqft'] ?? 0)) . ", '" . zen_db_input(trim((string)($_POST['timing'] ?? '')))
            . "', '" . zen_db_input($desc) . "', '$status', NOW(), NOW())");
        $jobId = (int)$db->Insert_ID();
        $messageStack->add_session('floorum', $status === 'pending'
            ? 'Job submitted for review.' : 'Your job is posted — local installers can reply from the job page.', 'success');
        ZenxFloorumManager::notifyStore('New Floorum job: ' . $title,
            "$myName posted a job in $town $zip: $title");
        zen_redirect($floorumLink(['view' => 'job', 'id' => $jobId]));
    }

    if ($action === 'job_status') {
        $jobId = (int)($_POST['job_id'] ?? 0);
        $status = ($_POST['status'] ?? '') === 'closed' ? 'closed' : 'open';
        $db->Execute("UPDATE $fj SET status = '$status', last_modified = NOW() WHERE job_id = $jobId AND customers_id = $floorumCustomerId");
        $messageStack->add_session('floorum', $status === 'closed' ? 'Job closed.' : 'Job reopened.', 'success');
        zen_redirect($floorumLink(['view' => 'my']));
    }

    if ($action === 'new_thread') {
        $boardSlug = (string)($_POST['board'] ?? '');
        $title = trim((string)($_POST['title'] ?? ''));
        $body = trim((string)($_POST['body'] ?? ''));
        $board = $db->Execute("SELECT board_id FROM $fb WHERE slug = '" . zen_db_input($boardSlug) . "' AND status = 1 LIMIT 1");
        if ($board->EOF || $title === '' || $body === '') {
            $messageStack->add_session('floorum', 'Topic title and message are required.', 'error');
            zen_redirect($floorumLink(['view' => 'category', 'board' => $boardSlug]));
        }
        $status = $approvePosts ? 'pending' : 'approved';
        $db->Execute("INSERT INTO $ft (board_id, customers_id, author_name, title, status, date_added, last_post_at) VALUES ("
            . (int)$board->fields['board_id'] . ", $floorumCustomerId, '" . zen_db_input($myName)
            . "', '" . zen_db_input($title) . "', '$status', NOW(), NOW())");
        $threadId = (int)$db->Insert_ID();
        $db->Execute("INSERT INTO $fpo (thread_id, customers_id, author_name, body, status, date_added) VALUES ("
            . "$threadId, $floorumCustomerId, '" . zen_db_input($myName) . "', '"
            . zen_db_input($body) . "', '$status', NOW())");
        $messageStack->add_session('floorum', $status === 'pending' ? 'Topic submitted for review.' : 'Topic posted.', 'success');
        zen_redirect($floorumLink(['view' => 'thread', 'id' => $threadId]));
    }

    if ($action === 'reply') {
        $threadId = (int)($_POST['thread_id'] ?? 0);
        $body = trim((string)($_POST['body'] ?? ''));
        $thread = $db->Execute("SELECT locked, status FROM $ft WHERE thread_id = $threadId LIMIT 1");
        if ($thread->EOF || $body === '' || (int)$thread->fields['locked'] === 1) {
            $messageStack->add_session('floorum', 'That topic is locked or the reply was empty.', 'error');
            zen_redirect($floorumLink(['view' => 'thread', 'id' => $threadId]));
        }
        $status = $approvePosts ? 'pending' : 'approved';
        $db->Execute("INSERT INTO $fpo (thread_id, customers_id, author_name, body, status, date_added) VALUES ("
            . "$threadId, $floorumCustomerId, '" . zen_db_input($myName) . "', '"
            . zen_db_input($body) . "', '$status', NOW())");
        if ($status === 'approved') {
            $db->Execute("UPDATE $ft SET last_post_at = NOW() WHERE thread_id = $threadId");
        }
        $messageStack->add_session('floorum', $status === 'pending' ? 'Reply submitted for review.' : 'Reply posted.', 'success');
        zen_redirect($floorumLink(['view' => 'thread', 'id' => $threadId]));
    }

    if ($action === 'contact_installer' || $action === 'job_reply') {
        $body = trim((string)($_POST['body'] ?? ''));
        if ($body === '') {
            $messageStack->add_session('floorum', 'Message was empty.', 'error');
            zen_redirect($floorumLink(['view' => $floorumView]));
        }
        if ($action === 'contact_installer') {
            $profileId = (int)($_POST['profile_id'] ?? 0);
            $profile = $db->Execute("SELECT * FROM $fp WHERE profile_id = $profileId AND status = 'approved' LIMIT 1");
            if ($profile->EOF) {
                zen_redirect($floorumLink(['view' => 'installers']));
            }
            $subject = 'Floorum message for ' . $profile->fields['business_name'];
            $db->Execute("INSERT INTO $fm (from_customers_id, from_name, to_customers_id, to_profile_id, subject, body, date_added) VALUES ("
                . "$floorumCustomerId, '" . zen_db_input($myName) . "', "
                . (int)$profile->fields['customers_id'] . ", $profileId, '"
                . zen_db_input($subject) . "', '" . zen_db_input($body) . "', NOW())");
            $toEmail = (string)$profile->fields['email'];
            if ($toEmail === '' && (int)$profile->fields['customers_id'] > 0) {
                $cust = $db->Execute("SELECT customers_email_address FROM " . TABLE_CUSTOMERS
                    . " WHERE customers_id = " . (int)$profile->fields['customers_id'] . " LIMIT 1");
                $toEmail = $cust->EOF ? '' : (string)$cust->fields['customers_email_address'];
            }
            ZenxFloorumManager::notify((string)$profile->fields['business_name'], $toEmail, $subject,
                "$myName sent you a message on The Floorum:\n\n$body\n\nReply from My Floorum after logging in to the store.");
            if ($toEmail === '') {
                ZenxFloorumManager::notifyStore($subject, "$myName messaged "
                    . $profile->fields['business_name'] . " (no email on profile):\n\n$body");
            }
            $messageStack->add_session('floorum', 'Message sent to ' . $profile->fields['business_name'] . '.', 'success');
            zen_redirect($floorumLink(['view' => 'installer', 'id' => $profileId]));
        }
        $jobId = (int)($_POST['job_id'] ?? 0);
        $job = $db->Execute("SELECT * FROM $fj WHERE job_id = $jobId AND status = 'open' LIMIT 1");
        if ($job->EOF) {
            zen_redirect($floorumLink(['view' => 'jobs']));
        }
        $subject = 'Floorum reply to your job: ' . $job->fields['title'];
        $db->Execute("INSERT INTO $fm (from_customers_id, from_name, to_customers_id, to_profile_id, job_id, subject, body, date_added) VALUES ("
            . "$floorumCustomerId, '" . zen_db_input($myName) . "', "
            . (int)$job->fields['customers_id'] . ", "
            . ($floorumMyProfile ? (int)$floorumMyProfile['profile_id'] : 0) . ", $jobId, '"
            . zen_db_input($subject) . "', '" . zen_db_input($body) . "', NOW())");
        $cust = $db->Execute("SELECT customers_email_address FROM " . TABLE_CUSTOMERS
            . " WHERE customers_id = " . (int)$job->fields['customers_id'] . " LIMIT 1");
        if (!$cust->EOF) {
            ZenxFloorumManager::notify('Customer', (string)$cust->fields['customers_email_address'], $subject,
                "$myName replied to your Floorum job \"" . $job->fields['title'] . "\":\n\n$body\n\nReply from My Floorum after logging in to the store.");
        }
        $messageStack->add_session('floorum', 'Reply sent to the customer.', 'success');
        zen_redirect($floorumLink(['view' => 'job', 'id' => $jobId]));
    }

    if ($action === 'review') {
        $profileId = (int)($_POST['profile_id'] ?? 0);
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $body = trim((string)($_POST['body'] ?? ''));
        if (ZenxFloorumManager::setting('ZENX_FLOORUM_REVIEWS_ENABLED') !== '1' || $body === ''
            || ($floorumMyProfile && (int)$floorumMyProfile['profile_id'] === $profileId)) {
            $messageStack->add_session('floorum', 'Review could not be posted.', 'error');
            zen_redirect($floorumLink(['view' => 'installer', 'id' => $profileId]));
        }
        $db->Execute("INSERT INTO $fr (profile_id, customers_id, author_name, rating, body, status, date_added) VALUES ("
            . "$profileId, $floorumCustomerId, '" . zen_db_input($myName) . "', $rating, '"
            . zen_db_input($body) . "', 'approved', NOW()) ON DUPLICATE KEY UPDATE rating = $rating, body = '"
            . zen_db_input($body) . "', status = 'approved', date_added = NOW()");
        $messageStack->add_session('floorum', 'Thanks — your review is posted.', 'success');
        zen_redirect($floorumLink(['view' => 'installer', 'id' => $profileId]));
    }

    if ($action === 'mark_read') {
        $db->Execute("UPDATE $fm SET is_read = 1 WHERE to_customers_id = $floorumCustomerId"
            . ($floorumMyProfile ? " OR to_profile_id = " . (int)$floorumMyProfile['profile_id'] : ''));
        zen_redirect($floorumLink(['view' => 'my']));
    }
    zen_redirect($floorumLink(['view' => $floorumView]));
}

// ---------- Load view data ----------
$floorumData = [];
if ($floorumView === 'home' || $floorumView === 'forum') {
    $boards = [];
    $rows = $db->Execute("SELECT * FROM $fb WHERE status = 1 ORDER BY sort_order, title");
    while (!$rows->EOF) {
        $board = $rows->fields;
        $stats = $db->Execute("SELECT COUNT(DISTINCT t.thread_id) AS topics, COUNT(p.post_id) AS posts FROM $ft t"
            . " LEFT JOIN $fpo p ON p.thread_id = t.thread_id AND p.status = 'approved'"
            . " WHERE t.board_id = " . (int)$board['board_id'] . " AND t.status = 'approved'");
        $board['topics'] = (int)$stats->fields['topics'];
        $board['posts'] = (int)$stats->fields['posts'];
        $last = $db->Execute("SELECT thread_id, title, author_name, last_post_at FROM $ft"
            . " WHERE board_id = " . (int)$board['board_id'] . " AND status = 'approved'"
            . " ORDER BY last_post_at DESC LIMIT 1");
        $board['last'] = $last->EOF ? null : $last->fields;
        $boards[] = $board;
        $rows->MoveNext();
    }
    $floorumData['boards'] = $boards;
    $floorumData['counts'] = [
        'profiles' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $fp WHERE status = 'approved'")->fields['c'],
        'jobs' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $fj WHERE status = 'open'")->fields['c'],
        'topics' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $ft WHERE status = 'approved'")->fields['c'],
        'posts' => (int)$db->Execute("SELECT COUNT(*) AS c FROM $fpo WHERE status = 'approved'")->fields['c'],
    ];
}
if ($floorumView === 'installers' || $floorumView === 'home') {
    $trade = trim((string)($_GET['trade'] ?? ''));
    $maxMiles = (int)($_GET['distance'] ?? 999);
    $rows = $db->Execute("SELECT * FROM $fp WHERE status = 'approved' ORDER BY featured DESC, business_name");
    $profiles = [];
    while (!$rows->EOF) {
        $profile = $rows->fields;
        $profile['trade_list'] = array_filter(array_map('trim', explode(',', (string)$profile['trades'])));
        if ($trade !== '' && !in_array($trade, $profile['trade_list'], true)) {
            $rows->MoveNext();
            continue;
        }
        $profile['miles'] = $floorumUserZip !== ''
            ? ZenxFloorumManager::milesBetween($floorumUserZip, (string)$profile['base_zip']) : null;
        $profile['rank'] = ZenxFloorumManager::zipRank($floorumUserZip, (string)$profile['base_zip']);
        if ($floorumUserZip !== '' && $maxMiles < 999
            && ($profile['miles'] === null || $profile['miles'] > $maxMiles)) {
            $rows->MoveNext();
            continue;
        }
        $rev = $db->Execute("SELECT COUNT(*) AS c, COALESCE(AVG(rating),0) AS avg_rating FROM $fr"
            . " WHERE profile_id = " . (int)$profile['profile_id'] . " AND status = 'approved'");
        $profile['review_count'] = (int)$rev->fields['c'];
        $profile['avg_rating'] = (float)$rev->fields['avg_rating'];
        $profiles[] = $profile;
        $rows->MoveNext();
    }
    usort($profiles, static function ($a, $b) {
        if ((int)$a['featured'] !== (int)$b['featured']) {
            return (int)$b['featured'] <=> (int)$a['featured'];
        }
        $am = $a['miles'] ?? (1000 + $a['rank'] * 100);
        $bm = $b['miles'] ?? (1000 + $b['rank'] * 100);
        return $am <=> $bm ?: strcmp($a['business_name'], $b['business_name']);
    });
    $floorumData['profiles'] = $profiles;
    $floorumData['trade'] = $trade;
    $floorumData['distance'] = $maxMiles;
}
if ($floorumView === 'installer') {
    $id = (int)($_GET['id'] ?? 0);
    $row = $id > 0
        ? $db->Execute("SELECT * FROM $fp WHERE profile_id = $id AND status = 'approved' LIMIT 1")
        : $db->Execute("SELECT * FROM $fp WHERE status = 'approved' ORDER BY featured DESC, profile_id LIMIT 1");
    $floorumData['profile'] = $row->EOF ? null : $row->fields;
    if ($floorumData['profile']) {
        $pid = (int)$floorumData['profile']['profile_id'];
        $floorumData['profile']['miles'] = $floorumUserZip !== ''
            ? ZenxFloorumManager::milesBetween($floorumUserZip, (string)$floorumData['profile']['base_zip']) : null;
        $reviews = [];
        $rows = $db->Execute("SELECT * FROM $fr WHERE profile_id = $pid AND status = 'approved' ORDER BY date_added DESC");
        while (!$rows->EOF) {
            $reviews[] = $rows->fields;
            $rows->MoveNext();
        }
        $floorumData['reviews'] = $reviews;
    }
}
if ($floorumView === 'jobs') {
    $jobs = [];
    $rows = $db->Execute("SELECT * FROM $fj WHERE status = 'open' ORDER BY date_added DESC LIMIT 100");
    while (!$rows->EOF) {
        $jobs[] = $rows->fields;
        $rows->MoveNext();
    }
    $floorumData['jobs'] = $jobs;
}
if ($floorumView === 'job') {
    $id = (int)($_GET['id'] ?? 0);
    $row = $db->Execute("SELECT * FROM $fj WHERE job_id = $id LIMIT 1");
    $floorumData['job'] = $row->EOF ? null : $row->fields;
    if ($floorumData['job'] && $floorumData['job']['status'] !== 'open'
        && (int)$floorumData['job']['customers_id'] !== $floorumCustomerId) {
        $robotsNoIndex = true;
    }
}
if ($floorumView === 'category') {
    $slug = (string)($_GET['board'] ?? 'counter');
    $row = $db->Execute("SELECT * FROM $fb WHERE slug = '" . zen_db_input($slug) . "' AND status = 1 LIMIT 1");
    $floorumData['board'] = $row->EOF ? null : $row->fields;
    $threads = [];
    if ($floorumData['board']) {
        $rows = $db->Execute("SELECT t.*, COUNT(p.post_id) AS replies FROM $ft t"
            . " LEFT JOIN $fpo p ON p.thread_id = t.thread_id AND p.status = 'approved'"
            . " WHERE t.board_id = " . (int)$floorumData['board']['board_id'] . " AND t.status = 'approved'"
            . " GROUP BY t.thread_id ORDER BY t.sticky DESC, t.last_post_at DESC LIMIT 100");
        while (!$rows->EOF) {
            $threads[] = $rows->fields;
            $rows->MoveNext();
        }
        $floorumTitles['category'] = $floorumData['board']['title'];
    }
    $floorumData['threads'] = $threads;
}
if ($floorumView === 'thread') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0 && isset($_GET['topic'])) {
        // Legacy preview links: welcome / rules / find-installer.
        $legacy = ['welcome' => 'Welcome to The Floorum',
            'rules' => 'Floorum rules — please read',
            'find-installer' => 'How to find an installer near you'];
        $title = $legacy[(string)$_GET['topic']] ?? '';
        if ($title !== '') {
            $row = $db->Execute("SELECT thread_id FROM $ft WHERE title = '" . zen_db_input($title) . "' LIMIT 1");
            $id = $row->EOF ? 0 : (int)$row->fields['thread_id'];
        }
    }
    $row = $db->Execute("SELECT t.*, b.slug AS board_slug, b.title AS board_title FROM $ft t"
        . " INNER JOIN $fb b ON b.board_id = t.board_id WHERE t.thread_id = $id LIMIT 1");
    $floorumData['thread'] = $row->EOF ? null : $row->fields;
    $posts = [];
    if ($floorumData['thread']) {
        if ($floorumData['thread']['status'] === 'approved') {
            $db->Execute("UPDATE $ft SET views = views + 1 WHERE thread_id = $id");
        } else {
            $robotsNoIndex = true;
        }
        $rows = $db->Execute("SELECT * FROM $fpo WHERE thread_id = $id AND status = 'approved' ORDER BY date_added");
        while (!$rows->EOF) {
            $posts[] = $rows->fields;
            $rows->MoveNext();
        }
        $floorumTitles['thread'] = $floorumData['thread']['title'];
    }
    $floorumData['posts'] = $posts;
}
if ($floorumView === 'my' && $floorumCustomerId > 0) {
    $jobs = [];
    $rows = $db->Execute("SELECT * FROM $fj WHERE customers_id = $floorumCustomerId ORDER BY date_added DESC");
    while (!$rows->EOF) {
        $jobs[] = $rows->fields;
        $rows->MoveNext();
    }
    $floorumData['my_jobs'] = $jobs;
    $messages = [];
    $rows = $db->Execute("SELECT * FROM $fm WHERE to_customers_id = $floorumCustomerId"
        . ($floorumMyProfile ? " OR to_profile_id = " . (int)$floorumMyProfile['profile_id'] : '')
        . " ORDER BY date_added DESC LIMIT 50");
    while (!$rows->EOF) {
        $messages[] = $rows->fields;
        $rows->MoveNext();
    }
    $floorumData['messages'] = $messages;
    $threads = [];
    $rows = $db->Execute("SELECT * FROM $ft WHERE customers_id = $floorumCustomerId ORDER BY last_post_at DESC LIMIT 20");
    while (!$rows->EOF) {
        $threads[] = $rows->fields;
        $rows->MoveNext();
    }
    $floorumData['my_threads'] = $threads;
}

$breadcrumb->add('The Floorum', $floorumLink());
if ($floorumView !== 'home') {
    $breadcrumb->add($floorumTitles[$floorumView]);
}
