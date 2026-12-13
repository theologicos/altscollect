<?php

declare(strict_types=1);

use App\Models\Collection;

return [
    'H4: deactivated user existing session is blocked on web and API routes' => static function (): void {
        $pdo   = testDb();
        $admin = new HttpClient();
        $adminCsrf = $admin->loginApi('admin@example.com', 'pass1234');

        $unique   = 'qa_deact_' . bin2hex(random_bytes(4));
        $email    = $unique . '@example.com';
        $password = 'Pass1234!';
        $userId   = null;

        try {
            $create = $admin->jsonPost('/api/users', [
                'name'                  => 'QA Deactivate User',
                'username'              => $unique,
                'email'                 => $email,
                'role'                  => 'cashier',
                'password'              => $password,
                'password_confirmation' => $password,
                'is_active'             => true,
            ], $adminCsrf);
            assertSame(201, $create['status'], 'Create QA user');
            $userId = (int) ($create['json']['data']['user']['id'] ?? 0);
            assertTrue($userId > 0, 'Created user id > 0');

            // User logs in while still active.
            $staff = new HttpClient();
            $staff->loginApi($email, $password);

            // Admin deactivates the user while their session cookie is still held.
            $deact = $admin->jsonPatch("/api/users/{$userId}/status", ['is_active' => false], $adminCsrf);
            assertSame(200, $deact['status'], 'Deactivate QA user');

            // Active session must be rejected by both API and Web endpoints.
            $me = $staff->request('GET', '/api/auth/me', null, ['Accept: application/json']);
            assertTrue(in_array($me['status'], [401, 403], true), 'Deactivated session /api/auth/me should be 401/403, got ' . $me['status']);

            $web = $staff->request('GET', '/cashierdashboard');
            assertTrue(in_array($web['status'], [302, 401, 403], true), 'Deactivated session /cashierdashboard should be 302/401/403, got ' . $web['status']);
        } finally {
            if ($userId !== null && $userId > 0) {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $stmt->execute(['id' => $userId]);
            }
        }
    },

    'H5: role demotion takes effect immediately on an active session' => static function (): void {
        $pdo   = testDb();
        $admin = new HttpClient();
        $adminCsrf = $admin->loginApi('admin@example.com', 'pass1234');

        $unique   = 'qa_role_' . bin2hex(random_bytes(4));
        $email    = $unique . '@example.com';
        $password = 'Pass1234!';
        $userId   = null;

        try {
            $create = $admin->jsonPost('/api/users', [
                'name'                  => 'QA Role User',
                'username'              => $unique,
                'email'                 => $email,
                'role'                  => 'operations_manager',
                'password'              => $password,
                'password_confirmation' => $password,
                'is_active'             => true,
            ], $adminCsrf);
            assertSame(201, $create['status'], 'Create QA ops_manager user');
            $userId = (int) ($create['json']['data']['user']['id'] ?? 0);
            assertTrue($userId > 0, 'Created user id > 0');

            // User logs in as operations_manager and can access /api/financial-records.
            $staff = new HttpClient();
            $staff->loginApi($email, $password);
            $before = $staff->request('GET', '/api/financial-records', null, ['Accept: application/json']);
            assertSame(200, $before['status'], 'Before demotion /api/financial-records should be 200');

            // Admin demotes the user to cashier.
            $demote = $admin->jsonPut("/api/users/{$userId}", [
                'name'     => 'QA Role User',
                'username' => $unique,
                'email'    => $email,
                'role'     => 'cashier',
            ], $adminCsrf);
            assertSame(200, $demote['status'], 'Demote user to cashier');

            // Existing session must now be denied operations_manager-only API & web routes.
            $afterApi = $staff->request('GET', '/api/financial-records', null, ['Accept: application/json']);
            assertSame(403, $afterApi['status'], 'After demotion /api/financial-records must return 403');

            $afterWeb = $staff->request('GET', '/dashboard');
            assertSame(403, $afterWeb['status'], 'After demotion /dashboard must return 403');
        } finally {
            if ($userId !== null && $userId > 0) {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $stmt->execute(['id' => $userId]);
            }
        }
    },

    'H3: dashboard metrics and open alert count do not cap at 20 collections for today' => static function (): void {
        $pdo = testDb();

        $adminRow = $pdo->query("SELECT id FROM users WHERE role = 'fleet_administrator' LIMIT 1")->fetch();
        assertTrue(is_array($adminRow) && isset($adminRow['id']), 'Expected seeded fleet_administrator');
        $adminId = (int) $adminRow['id'];

        $splitId = (int) $pdo->query("SELECT id FROM collection_split_settings WHERE is_active = 1 ORDER BY id DESC LIMIT 1")->fetchColumn();
        assertTrue($splitId > 0, 'Expected active split setting');

        $today = (string) $pdo->query('SELECT CURDATE()')->fetchColumn();

        $ownerId        = null;
        $driverId       = null;
        $taxiIds        = [];
        $collectionIds  = [];

        try {
            $ownerStmt = $pdo->prepare('INSERT INTO owners (name, contact_number, address) VALUES (:n, :c, :a)');
            $ownerStmt->execute(['n' => 'QA Cap Owner', 'c' => '09990000001', 'a' => 'QA Street']);
            $ownerId = (int) $pdo->lastInsertId();

            $driverStmt = $pdo->prepare('INSERT INTO drivers (name, contact_number, address, application_date) VALUES (:n, :c, :a, :d)');
            $driverStmt->execute(['n' => 'QA Cap Driver', 'c' => '09990000002', 'a' => 'QA Street', 'd' => $today]);
            $driverId = (int) $pdo->lastInsertId();

            $taxiStmt = $pdo->prepare('INSERT INTO taxis (taxi_number, plate_number, owner_id) VALUES (:t, :p, :o)');
            $colStmt  = $pdo->prepare(
                'INSERT INTO collections (receipt_number, collection_date, taxi_id, driver_id, recorded_by, split_setting_id, amount, cooperative_percent_snapshot, owner_percent_snapshot, cooperative_share_amount, owner_share_amount, remarks, status)
                 VALUES (:r, :dt, :tid, :did, :rec, :sid, 100.00, 60.00, 40.00, 60.00, 40.00, :rem, "Open")'
            );

            $suffix = strtoupper(bin2hex(random_bytes(3)));
            for ($i = 1; $i <= 22; $i++) {
                $num = sprintf('QACAP-%s-%02d', $suffix, $i);
                $taxiStmt->execute([
                    't' => $num,
                    'p' => sprintf('QCP-%s%02d', $suffix, $i),
                    'o' => $ownerId,
                ]);
                $taxiId = (int) $pdo->lastInsertId();
                $taxiIds[] = $taxiId;

                $colStmt->execute([
                    'r'   => sprintf('OR-QACAP-%s-%02d', $suffix, $i),
                    'dt'  => $today,
                    'tid' => $taxiId,
                    'did' => $driverId,
                    'rec' => $adminId,
                    'sid' => $splitId,
                    'rem' => 'QA H3 cap test',
                ]);
                $collectionIds[] = (int) $pdo->lastInsertId();
            }

            $collections = new Collection($pdo);
            $summary     = $collections->summarizeForDate($today);
            assertTrue(($summary['unique_taxis'] ?? 0) >= 22, 'Collection::summarizeForDate must return unique_taxis >= 22');

            $admin = new HttpClient();
            $admin->loginApi('admin@example.com', 'pass1234');
            $dash = $admin->request('GET', '/dashboard');
            assertSame(200, $dash['status'], 'GET /dashboard status');

            $expectedOpen = (int) $summary['open_count'];
            assertContains(
                $expectedOpen . ' open collection' . ($expectedOpen === 1 ? '' : 's') . ' today',
                $dash['body'],
                'Alert popover must show uncapped today open count (' . $expectedOpen . ')'
            );
            assertContains(
                '<span>Taxis remitted</span><strong>' . (int) $summary['unique_taxis'] . '</strong>',
                str_replace(["\r", "\n"], '', preg_replace('/\s+</', '<', preg_replace('/>\s+/', '>', $dash['body']))),
                'Taxis remitted summary must equal uncapped unique_taxis'
            );
        } finally {
            if ($collectionIds !== []) {
                $in = implode(',', array_map('intval', $collectionIds));
                $pdo->exec("DELETE FROM collections WHERE id IN ({$in})");
            }
            if ($taxiIds !== []) {
                $in = implode(',', array_map('intval', $taxiIds));
                $pdo->exec("DELETE FROM taxis WHERE id IN ({$in})");
            }
            if ($driverId !== null) {
                $pdo->prepare('DELETE FROM drivers WHERE id = :id')->execute(['id' => $driverId]);
            }
            if ($ownerId !== null) {
                $pdo->prepare('DELETE FROM owners WHERE id = :id')->execute(['id' => $ownerId]);
            }
        }
    },
];
