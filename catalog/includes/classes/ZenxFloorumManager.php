<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/**
 * zenX Floorum manager: schema, seeds, and shared helpers.
 *
 * Accounts are ordinary Zen Cart customer accounts. Installer profiles,
 * job classifieds, forum boards/threads/posts, contact messages, and
 * reviews live in DB_PREFIX zenx_floorum_* tables. No external services;
 * "near you" uses the logged-in customer's account ZIP or a ZIP the
 * visitor types, with a small built-in ZIP-centroid table for distance
 * estimates (unknown ZIPs fall back to ZIP-prefix ordering, never a
 * guessed location).
 */
class ZenxFloorumManager
{
    public static function table(string $name): string
    {
        return DB_PREFIX . 'zenx_floorum_' . $name;
    }

    public static function defaults(): array
    {
        return [
            'ZENX_FLOORUM_ENABLED' => '1',
            'ZENX_FLOORUM_APPROVE_PROFILES' => '1',
            'ZENX_FLOORUM_APPROVE_POSTS' => '0',
            'ZENX_FLOORUM_REVIEWS_ENABLED' => '1',
            'ZENX_FLOORUM_LINK_LABEL' => 'The Floorum',
            // Comma list: header, utility, resources, footer, category,
            // sidebox — or 'none'. Any combination.
            'ZENX_FLOORUM_LINK_PLACEMENTS' => 'resources',
        ];
    }

    public static function setting(string $key): string
    {
        if (defined($key)) {
            return (string)constant($key);
        }
        $defaults = self::defaults();
        return $defaults[$key] ?? '';
    }

    public static function enabled(): bool
    {
        return self::setting('ZENX_FLOORUM_ENABLED') === '1';
    }

    public static function placementOptions(): array
    {
        return [
            'header' => 'Header',
            'utility' => 'Utility bar',
            'resources' => 'Resources dropdown',
            'footer' => 'Footer',
            'category' => 'Category menu',
            'sidebox' => 'Sidebox (also enable in Layout Boxes)',
            'none' => 'None (no automatic link)',
        ];
    }

    public static function placements(): array
    {
        $raw = array_filter(array_map('trim',
            explode(',', strtolower(self::setting('ZENX_FLOORUM_LINK_PLACEMENTS')))));
        if (in_array('none', $raw, true)) {
            return [];
        }
        return array_values(array_intersect($raw,
            ['header', 'utility', 'resources', 'footer', 'category', 'sidebox']));
    }

    public static function trades(): array
    {
        return ['Vinyl plank', 'Laminate', 'Hardwood', 'Carpet', 'Tile',
            'Sheet vinyl', 'Cabinets', 'Repairs'];
    }

    public static function boards(): array
    {
        return [
            ['ask', 'Ask an Installer', 'Squeaks, gaps, transitions, subfloors, and "can this be saved?"', 10],
            ['finished', 'Finished Jobs', 'Before-and-after photos and write-ups from local installers and homeowners.', 20],
            ['installer-talk', 'Installer Talk', 'Tools, methods, pricing talk, and finding a helper.', 30],
            ['choosing', 'Choosing Flooring', 'Vinyl vs laminate, carpet pad, tile, wood, and pet-proof picks.', 40],
            ['helpers', 'Jobs & Helpers', 'Helpers, crews, tear-out help, and subcontract work.', 50],
            ['counter', 'Shop Talk', 'Welcome, rules, new products, displays, and questions for the store.', 60],
        ];
    }

    public static function ensureSchema(): void
    {
        global $db;
        $p = self::table('profiles');
        $j = self::table('jobs');
        $b = self::table('boards');
        $t = self::table('threads');
        $po = self::table('posts');
        $m = self::table('messages');
        $r = self::table('reviews');
        $db->Execute("CREATE TABLE IF NOT EXISTS $p (
            profile_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            customers_id INT UNSIGNED NULL,
            business_name VARCHAR(128) NOT NULL DEFAULT '',
            base_town VARCHAR(64) NOT NULL DEFAULT '',
            base_zip VARCHAR(10) NOT NULL DEFAULT '',
            towns_served VARCHAR(255) NOT NULL DEFAULT '',
            trades VARCHAR(255) NOT NULL DEFAULT '',
            years_installing SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            license_status VARCHAR(32) NOT NULL DEFAULT '',
            insurance_status VARCHAR(32) NOT NULL DEFAULT '',
            about TEXT,
            phone VARCHAR(32) NOT NULL DEFAULT '',
            email VARCHAR(96) NOT NULL DEFAULT '',
            website VARCHAR(255) NOT NULL DEFAULT '',
            featured TINYINT(1) NOT NULL DEFAULT 0,
            verified TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(16) NOT NULL DEFAULT 'pending',
            date_added DATETIME NOT NULL,
            last_modified DATETIME NOT NULL,
            PRIMARY KEY (profile_id),
            UNIQUE KEY customers_id (customers_id),
            KEY status_featured (status, featured)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS $j (
            job_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            customers_id INT UNSIGNED NOT NULL DEFAULT 0,
            title VARCHAR(160) NOT NULL DEFAULT '',
            town VARCHAR(64) NOT NULL DEFAULT '',
            zip VARCHAR(10) NOT NULL DEFAULT '',
            flooring_type VARCHAR(32) NOT NULL DEFAULT '',
            sqft INT UNSIGNED NOT NULL DEFAULT 0,
            timing VARCHAR(64) NOT NULL DEFAULT '',
            description TEXT,
            status VARCHAR(16) NOT NULL DEFAULT 'open',
            date_added DATETIME NOT NULL,
            last_modified DATETIME NOT NULL,
            PRIMARY KEY (job_id),
            KEY status_added (status, date_added),
            KEY customers_id (customers_id)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS $b (
            board_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            slug VARCHAR(32) NOT NULL DEFAULT '',
            title VARCHAR(96) NOT NULL DEFAULT '',
            description VARCHAR(255) NOT NULL DEFAULT '',
            sort_order SMALLINT NOT NULL DEFAULT 0,
            status TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (board_id),
            UNIQUE KEY slug (slug)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS $t (
            thread_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            board_id INT UNSIGNED NOT NULL DEFAULT 0,
            customers_id INT UNSIGNED NOT NULL DEFAULT 0,
            author_name VARCHAR(96) NOT NULL DEFAULT '',
            title VARCHAR(180) NOT NULL DEFAULT '',
            sticky TINYINT(1) NOT NULL DEFAULT 0,
            locked TINYINT(1) NOT NULL DEFAULT 0,
            views INT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(16) NOT NULL DEFAULT 'approved',
            date_added DATETIME NOT NULL,
            last_post_at DATETIME NOT NULL,
            PRIMARY KEY (thread_id),
            KEY board_status (board_id, status, sticky, last_post_at)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS $po (
            post_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            thread_id INT UNSIGNED NOT NULL DEFAULT 0,
            customers_id INT UNSIGNED NOT NULL DEFAULT 0,
            author_name VARCHAR(96) NOT NULL DEFAULT '',
            body TEXT,
            status VARCHAR(16) NOT NULL DEFAULT 'approved',
            date_added DATETIME NOT NULL,
            PRIMARY KEY (post_id),
            KEY thread_status (thread_id, status, date_added)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS $m (
            message_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            from_customers_id INT UNSIGNED NOT NULL DEFAULT 0,
            from_name VARCHAR(96) NOT NULL DEFAULT '',
            to_customers_id INT UNSIGNED NOT NULL DEFAULT 0,
            to_profile_id INT UNSIGNED NOT NULL DEFAULT 0,
            job_id INT UNSIGNED NOT NULL DEFAULT 0,
            subject VARCHAR(160) NOT NULL DEFAULT '',
            body TEXT,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            date_added DATETIME NOT NULL,
            PRIMARY KEY (message_id),
            KEY to_customer (to_customers_id, is_read),
            KEY to_profile (to_profile_id, is_read)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        $db->Execute("CREATE TABLE IF NOT EXISTS $r (
            review_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            profile_id INT UNSIGNED NOT NULL DEFAULT 0,
            customers_id INT UNSIGNED NOT NULL DEFAULT 0,
            author_name VARCHAR(96) NOT NULL DEFAULT '',
            rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
            body TEXT,
            status VARCHAR(16) NOT NULL DEFAULT 'approved',
            date_added DATETIME NOT NULL,
            PRIMARY KEY (review_id),
            UNIQUE KEY profile_customer (profile_id, customers_id),
            KEY profile_status (profile_id, status)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        self::seedBoards();
    }

    protected static function seedBoards(): void
    {
        global $db;
        $b = self::table('boards');
        foreach (self::boards() as [$slug, $title, $desc, $sort]) {
            $check = $db->Execute("SELECT board_id FROM $b WHERE slug = '" . zen_db_input($slug) . "' LIMIT 1");
            if ($check->EOF) {
                $db->Execute("INSERT INTO $b (slug, title, description, sort_order, status) VALUES ('"
                    . zen_db_input($slug) . "', '" . zen_db_input($title) . "', '"
                    . zen_db_input($desc) . "', " . (int)$sort . ", 1)");
            }
        }
        // Starter Shop Talk threads, once, only on an empty forum.
        $t = self::table('threads');
        $po = self::table('posts');
        $count = $db->Execute("SELECT COUNT(*) AS c FROM $t");
        if ((int)$count->fields['c'] > 0) {
            return;
        }
        $board = $db->Execute("SELECT board_id FROM $b WHERE slug = 'counter' LIMIT 1");
        if ($board->EOF) {
            return;
        }
        $boardId = (int)$board->fields['board_id'];
        $store = defined('STORE_NAME') && STORE_NAME !== '' ? STORE_NAME : 'The Store';
        $starters = [
            ['Welcome to The Floorum',
             "Welcome! The Floorum is where our customers find a local flooring installer, post a job, and talk flooring.\n\n"
             . "Customers: use Find an Installer (log in and we use the ZIP on your account address, or type your town/ZIP), or Post a Job and local installers can reply.\n\n"
             . "Installers: Join as Installer — a basic profile is free to start. We review profiles before they go public, and you can edit your info anytime from My Floorum.\n\n"
             . "- $store"],
            ['Floorum rules — please read',
             "Keep it helpful and local.\n\n"
             . "1. No spam, no fake reviews, no posting someone else's phone or address.\n"
             . "2. Customers: verify license, insurance, references, written scope, deposit terms, and warranty before hiring. Never pay in full before work is complete.\n"
             . "3. Installers: keep your profile honest — towns, trades, license/insurance status.\n"
             . "4. We may remove posts or profiles that break these rules.\n\n"
             . "- $store"],
            ['How to find an installer near you',
             "Log in to your store account and The Floorum uses the ZIP on your account address to sort installers closest first. "
             . "Shopping for a different address? Type that town or ZIP instead — we never guess your location, and your exact address is never shown to installers unless you share it.\n\n"
             . "No installer in your town yet? Post a Job with rooms, square feet, tear-out, and timing, and check back — new profiles are added as installers join.\n\n"
             . "- $store"],
        ];
        foreach ($starters as [$title, $body]) {
            $db->Execute("INSERT INTO $t (board_id, customers_id, author_name, title, sticky, locked, status, date_added, last_post_at) VALUES ("
                . $boardId . ", 0, '" . zen_db_input($store) . "', '" . zen_db_input($title)
                . "', 1, 0, 'approved', NOW(), NOW())");
            $threadId = (int)$db->Insert_ID();
            $db->Execute("INSERT INTO $po (thread_id, customers_id, author_name, body, status, date_added) VALUES ("
                . $threadId . ", 0, '" . zen_db_input($store) . "', '" . zen_db_input($body)
                . "', 'approved', NOW())");
        }
    }

    /** ZIP centroids for the store's home area; extend as needed. */
    public static function zipCoords(): array
    {
        return [
            '34652' => [28.244, -82.719], '34667' => [28.364, -82.693],
            '34655' => [28.180, -82.680], '34608' => [28.477, -82.525],
            '34689' => [28.146, -82.757], '34601' => [28.555, -82.387],
            '34653' => [28.287, -82.712], '34654' => [28.210, -82.650],
            '34668' => [28.297, -82.642], '34669' => [28.360, -82.640],
            '34690' => [28.175, -82.760], '34691' => [28.152, -82.680],
            '34684' => [28.052, -82.763], '34685' => [28.110, -82.790],
            '34698' => [28.040, -82.830], '33544' => [28.240, -82.320],
            '33556' => [28.210, -82.230], '33559' => [28.160, -82.180],
            '34609' => [28.500, -82.580], '34613' => [28.540, -82.590],
            '34639' => [28.218, -82.457], '33548' => [28.088, -82.455],
            '33558' => [28.166, -82.510], '33602' => [27.950, -82.457],
            '33756' => [27.965, -82.799], '33701' => [27.773, -82.640],
        ];
    }

    public static function townZip(): array
    {
        return [
            'new port richey' => '34652', 'hudson' => '34667',
            'trinity' => '34655', 'spring hill' => '34608',
            'tarpon springs' => '34689', 'brooksville' => '34601',
            'port richey' => '34668', 'holiday' => '34690',
            'odessa' => '33556', 'land o lakes' => '34639',
            "land o' lakes" => '34639', 'palm harbor' => '34684',
            'dunedin' => '34698', 'clearwater' => '33756',
            'tampa' => '33602', 'lutz' => '33558', 'wesley chapel' => '33544',
        ];
    }

    /** Resolve a town/ZIP search string to a 5-digit ZIP, or ''. */
    public static function resolveZip(string $raw): string
    {
        $raw = trim(strtolower($raw));
        if ($raw === '') {
            return '';
        }
        if (preg_match('/\b(\d{5})\b/', $raw, $m)) {
            return $m[1];
        }
        $towns = self::townZip();
        return $towns[$raw] ?? '';
    }

    /** Straight-line miles between two ZIPs, or null when unknown. */
    public static function milesBetween(string $a, string $b): ?int
    {
        $coords = self::zipCoords();
        if (!isset($coords[$a], $coords[$b])) {
            return null;
        }
        [$lat1, $lng1] = $coords[$a];
        [$lat2, $lng2] = $coords[$b];
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return (int)round(3959 * 2 * asin(min(1, sqrt($h))));
    }

    /** Sort key when miles are unknown: exact ZIP, same ZIP3, same ZIP2. */
    public static function zipRank(string $userZip, string $zip): int
    {
        if ($userZip === '' || $zip === '') {
            return 9;
        }
        if ($userZip === $zip) {
            return 0;
        }
        if (substr($userZip, 0, 3) === substr($zip, 0, 3)) {
            return 1;
        }
        if (substr($userZip, 0, 2) === substr($zip, 0, 2)) {
            return 2;
        }
        return 3;
    }

    public static function customerName(int $customersId): string
    {
        global $db;
        if ($customersId <= 0) {
            return defined('STORE_NAME') && STORE_NAME !== '' ? STORE_NAME : 'Store Team';
        }
        $row = $db->Execute("SELECT customers_firstname, customers_lastname FROM "
            . TABLE_CUSTOMERS . " WHERE customers_id = " . $customersId . " LIMIT 1");
        if ($row->EOF) {
            return 'Customer';
        }
        $name = trim($row->fields['customers_firstname'] . ' ' . substr((string)$row->fields['customers_lastname'], 0, 1) . '.');
        return $name !== '.' ? $name : 'Customer';
    }

    public static function notify(string $toName, string $toEmail, string $subject, string $body): void
    {
        if ($toEmail === '' || !function_exists('zen_mail')) {
            return;
        }
        $fromName = defined('STORE_NAME') ? STORE_NAME : 'The Floorum';
        $fromEmail = defined('STORE_OWNER_EMAIL_ADDRESS') ? STORE_OWNER_EMAIL_ADDRESS : $toEmail;
        zen_mail($toName, $toEmail, $subject, $body, $fromName, $fromEmail, [], 'floorum');
    }

    public static function notifyStore(string $subject, string $body): void
    {
        if (defined('STORE_OWNER_EMAIL_ADDRESS')) {
            self::notify('Store', STORE_OWNER_EMAIL_ADDRESS, $subject, $body);
        }
    }
}

// Legacy class alias for cross-plugin/template references (dual-read).
if (!class_exists('JnsFloorumManager', false)) class_alias('ZenxFloorumManager', 'JnsFloorumManager');
