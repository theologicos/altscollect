<?php

declare(strict_types=1);

return [
    'M1: PHP runtime timezone matches MySQL session clock (no 7h closed_at skew)' => static function (): void {
        $pdo     = testDb();
        $cashier = new HttpClient();
        $csrf    = $cashier->loginApi('cashier@altscollect.local', 'pass1234');

        $taxiId   = (int) $pdo->query('SELECT id FROM taxis ORDER BY id ASC LIMIT 1')->fetchColumn();
        $driverId = (int) $pdo->query('SELECT id FROM drivers ORDER BY id ASC LIMIT 1')->fetchColumn();
        assertTrue($taxiId > 0 && $driverId > 0, 'Expected seeded taxi and driver');

        $colId = null;
        try {
            $res = $cashier->jsonPost('/api/collections', [
                'collection_date' => '2026-01-16',
                'taxi_id'         => $taxiId,
                'driver_id'       => $driverId,
                'amount'          => 150.00,
                'status'          => 'Closed',
                'remarks'         => 'QA TZ check',
            ], $csrf);
            assertSame(201, $res['status'], 'POST /api/collections Closed status');
            $colId = (int) ($res['json']['data']['collection']['id'] ?? 0);
            assertTrue($colId > 0, 'Created collection id > 0');

            $stmt = $pdo->prepare('SELECT created_at, closed_at FROM collections WHERE id = :id');
            $stmt->execute(['id' => $colId]);
            $row = $stmt->fetch();
            assertTrue(is_array($row), 'Collection row exists');

            $diffSeconds = abs(strtotime((string) $row['closed_at']) - strtotime((string) $row['created_at']));
            assertTrue(
                $diffSeconds <= 10,
                "Expected closed_at ({$row['closed_at']}) within 10s of created_at ({$row['created_at']}), diff={$diffSeconds}s"
            );
        } finally {
            if ($colId !== null && $colId > 0) {
                $pdo->prepare('DELETE FROM collections WHERE id = :id')->execute(['id' => $colId]);
            }
        }
    },

    'M2: /api/collections supports date=all, sort, q, and limit parameters' => static function (): void {
        $pdo     = testDb();
        $cashier = new HttpClient();
        $csrf    = $cashier->loginApi('cashier@altscollect.local', 'pass1234');

        $taxiId   = (int) $pdo->query('SELECT id FROM taxis ORDER BY id ASC LIMIT 1')->fetchColumn();
        $driverId = (int) $pdo->query('SELECT id FROM drivers ORDER BY id ASC LIMIT 1')->fetchColumn();
        $token    = 'QAM2_' . strtoupper(bin2hex(random_bytes(3)));
        $created  = [];

        try {
            foreach (['2026-01-10', '2026-01-20'] as $dt) {
                $r = $cashier->jsonPost('/api/collections', [
                    'collection_date' => $dt,
                    'taxi_id'         => $taxiId,
                    'driver_id'       => $driverId,
                    'amount'          => 100.00,
                    'status'          => 'Open',
                    'remarks'         => $token,
                ], $csrf);
                assertSame(201, $r['status'], "Seed M2 collection on {$dt}");
                $created[] = (int) $r['json']['data']['collection']['id'];
            }

            $all = $cashier->request('GET', '/api/collections?date=all', null, ['Accept: application/json']);
            assertSame(200, $all['status'], 'GET /api/collections?date=all must return 200');

            $filtered = $cashier->request(
                'GET',
                '/api/collections?date=all&sort=oldest&limit=1&q=' . urlencode($token),
                null,
                ['Accept: application/json']
            );
            assertSame(200, $filtered['status'], 'GET /api/collections with sort, limit, q');
            $rows = $filtered['json']['data']['collections'] ?? [];
            assertSame(1, count($rows), 'limit=1 + q filter must return 1 matching row');
            assertSame('2026-01-10', $rows[0]['collection_date'], 'sort=oldest must return 2026-01-10 first');
        } finally {
            if ($created !== []) {
                $in = implode(',', array_map('intval', $created));
                $pdo->exec("DELETE FROM collections WHERE id IN ({$in})");
            }
        }
    },

    'M3: Request::validate trims string before checking min length' => static function (): void {
        $pdo   = testDb();
        $admin = new HttpClient();
        $csrf  = $admin->loginApi('admin@example.com', 'pass1234');

        $uniqueName = '  X  ';
        $res = $admin->jsonPost('/api/owners', [
            'name'           => $uniqueName,
            'contact_number' => '  1  ',
            'address'        => '  Y  ',
        ], $csrf);

        if ($res['status'] === 201 && isset($res['json']['data']['owner']['id'])) {
            $pdo->prepare('DELETE FROM owners WHERE id = :id')
                ->execute(['id' => (int) $res['json']['data']['owner']['id']]);
        }

        assertSame(422, $res['status'], 'Whitespace-padded 1-char strings must fail min:2/min:5 validation with 422');
    },

    'M4: Web POST /login preserves password whitespace matching API login' => static function (): void {
        $pdo   = testDb();
        $admin = new HttpClient();
        $csrf  = $admin->loginApi('admin@example.com', 'pass1234');

        $unique   = 'qa_pw_' . bin2hex(random_bytes(4));
        $email    = $unique . '@example.com';
        $password = 'pass1234 ';
        $userId   = null;

        try {
            $create = $admin->jsonPost('/api/users', [
                'name'                  => 'QA Space Pass',
                'username'              => $unique,
                'email'                 => $email,
                'role'                  => 'cashier',
                'password'              => $password,
                'password_confirmation' => $password,
                'is_active'             => true,
            ], $csrf);
            assertSame(201, $create['status'], 'Create user with trailing-space password');
            $userId = (int) ($create['json']['data']['user']['id'] ?? 0);

            $web = new HttpClient();
            $page = $web->request('GET', '/login');
            assertSame(200, $page['status'], 'GET /login');
            preg_match('/name="_csrf_token"\s+value="([^"]+)"/', $page['body'], $m);
            assertTrue(isset($m[1]) && $m[1] !== '', 'CSRF token present on /login');

            $login = $web->formPost('/login', [
                '_csrf_token' => $m[1],
                'email'       => $email,
                'password'    => $password,
            ]);
            assertSame(302, $login['status'], 'Web POST /login should redirect');
            assertContains(
                'Location: /cashierdashboard',
                str_ireplace("\r", '', $login['headers']),
                'Web login with trailing-space password must succeed to /cashierdashboard'
            );
        } finally {
            if ($userId !== null && $userId > 0) {
                $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
            }
        }
    },

    'M5: ReportController summary and CSV exports are not truncated at 500 rows' => static function (): void {
        $pdo   = testDb();
        $admin = new HttpClient();
        $admin->loginApi('admin@example.com', 'pass1234');

        $adminId = (int) $pdo->query("SELECT id FROM users WHERE role = 'fleet_administrator' LIMIT 1")->fetchColumn();
        $splitId = (int) $pdo->query("SELECT id FROM collection_split_settings WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetchColumn();

        $ownerId       = null;
        $driverId      = null;
        $taxiId        = null;
        $receiptPrefix = 'OR-QAM5-' . strtoupper(bin2hex(random_bytes(3))) . '-';

        try {
            $pdo->prepare('INSERT INTO owners (name, contact_number, address) VALUES (:n, :c, :a)')
                ->execute(['n' => 'QA Report Owner', 'c' => '09990000010', 'a' => 'QA Ave']);
            $ownerId = (int) $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO drivers (name, contact_number, address, application_date) VALUES (:n, :c, :a, :d)')
                ->execute(['n' => 'QA Report Driver', 'c' => '09990000011', 'a' => 'QA Ave', 'd' => '2026-01-01']);
            $driverId = (int) $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO taxis (taxi_number, plate_number, owner_id) VALUES (:t, :p, :o)')
                ->execute(['t' => 'QAM5-UNIT', 'p' => 'QM5-' . random_int(100, 999), 'o' => $ownerId]);
            $taxiId = (int) $pdo->lastInsertId();

            // Batch-insert 505 collections so total collections exceed the old 500-row cap.
            $values = [];
            $params = [];
            for ($i = 1; $i <= 505; $i++) {
                $values[] = "(?, '2026-01-12', ?, ?, ?, ?, 1.10, 60.00, 40.00, 0.66, 0.44, 'QA M5', 'Closed')";
                $params[] = $receiptPrefix . sprintf('%03d', $i);
                $params[] = $taxiId;
                $params[] = $driverId;
                $params[] = $adminId;
                $params[] = $splitId;
            }
            $sql = 'INSERT INTO collections (receipt_number, collection_date, taxi_id, driver_id, recorded_by, split_setting_id, amount, cooperative_percent_snapshot, owner_percent_snapshot, cooperative_share_amount, owner_share_amount, remarks, status) VALUES ' . implode(',', $values);
            $pdo->prepare($sql)->execute($params);

            $summary = $admin->request('GET', '/api/reports/summary', null, ['Accept: application/json']);
            assertSame(200, $summary['status'], 'GET /api/reports/summary');

            $driversPerf = $summary['json']['data']['driver_performance'] ?? [];
            $found = null;
            foreach ($driversPerf as $entry) {
                if ((int) ($entry['driver_id'] ?? 0) === $driverId) {
                    $found = $entry;
                    break;
                }
            }
            assertTrue($found !== null, 'Test driver present in driver_performance');
            assertSame(505, (int) $found['trips_recorded'], 'Driver trips_recorded must include all 505 rows (not truncated at 500)');
            assertSame('555.5', (string) round((float) $found['total_amount'], 2), 'Rounded total_amount');

            $csv = $admin->request('GET', '/reports/export?type=collections');
            assertSame(200, $csv['status'], 'GET /reports/export?type=collections');
            $lines = array_filter(explode("\n", trim($csv['body'])), static fn (string $l): bool => trim($l) !== '');
            assertTrue(count($lines) >= 506, 'CSV collections export must not truncate at 500 rows (got ' . count($lines) . ' lines)');
        } finally {
            $pdo->prepare('DELETE FROM collections WHERE receipt_number LIKE :p')->execute(['p' => $receiptPrefix . '%']);
            if ($taxiId !== null) {
                $pdo->prepare('DELETE FROM taxis WHERE id = :id')->execute(['id' => $taxiId]);
            }
            if ($driverId !== null) {
                $pdo->prepare('DELETE FROM drivers WHERE id = :id')->execute(['id' => $driverId]);
            }
            if ($ownerId !== null) {
                $pdo->prepare('DELETE FROM owners WHERE id = :id')->execute(['id' => $ownerId]);
            }
        }
    },

    'M7: /users displays field validation errors and auto-opens #create-user-dialog on validation failure' => static function (): void {
        $admin = new HttpClient();
        $admin->loginApi('admin@example.com', 'pass1234');

        $usersPage = $admin->request('GET', '/users');
        assertSame(200, $usersPage['status'], 'GET /users');
        preg_match('/action="\/users"\s*>\s*<input type="hidden" name="_csrf_token" value="([^"]+)"/', $usersPage['body'], $m);
        if (!isset($m[1])) {
            preg_match('/name="_csrf_token"\s+value="([^"]+)"/', $usersPage['body'], $m);
        }
        assertTrue(isset($m[1]) && $m[1] !== '', 'CSRF token on /users');

        $post = $admin->formPost('/users', [
            '_csrf_token' => $m[1],
            'name'        => 'A',
            'username'    => 'ab',
            'email'       => 'not-an-email',
            'role'        => 'cashier',
            'password'    => 'short',
        ]);
        assertSame(302, $post['status'], 'Invalid POST /users redirects');

        $after = $admin->request('GET', '/users');
        assertSame(200, $after['status'], 'GET /users after failed POST');
        assertContains('Name must be at least 2 characters.', $after['body'], 'Validation error for name must be rendered');
        assertContains('Username must be at least 3 characters.', $after['body'], 'Validation error for username must be rendered');
        assertContains('create-user-dialog', $after['body'], 'Dialog present');
        assertTrue(
            str_contains($after['body'], 'data-auto-open="true"') || str_contains($after['body'], 'showModal()'),
            'Expected #create-user-dialog to auto-open when validation errors exist'
        );
    },
];
