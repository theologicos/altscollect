<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Collection extends Model
{
    protected string $table = 'collections';
    protected array $fillable = [
        'receipt_number',
        'taxi_id',
        'driver_id',
        'collection_date',
        'amount',
        'split_setting_id',
        'cooperative_percent_snapshot',
        'owner_percent_snapshot',
        'cooperative_share_amount',
        'owner_share_amount',
        'status',
        'remarks',
        'recorded_by',
        'closed_at',
        'closed_by',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllDetailed(
        ?string $date = null,
        ?string $status = null,
        ?int $limit = 100,
        string $sort = 'newest',
        ?string $search = null
    ): array {
        $boundedLimit = $limit !== null ? max(1, min(500, $limit)) : null;
        $where = [];
        $params = [];

        if ($date !== null && $date !== '') {
            $where[] = 'c.collection_date = :collection_date';
            $params['collection_date'] = $date;
        }

        if ($status !== null && in_array($status, ['Open', 'Closed'], true)) {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
        }

        if ($search !== null && trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where[] = "(
                c.receipt_number LIKE :q1
                OR d.name LIKE :q2
                OR t.taxi_number LIKE :q3
                OR t.plate_number LIKE :q4
                OR o.name LIKE :q5
                OR COALESCE(c.remarks, '') LIKE :q6
            )";
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
            $params['q6'] = $like;
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $orderSql = $sort === 'oldest'
            ? 'ORDER BY c.collection_date ASC, c.id ASC'
            : 'ORDER BY c.collection_date DESC, c.id DESC';

        $limitSql = $boundedLimit !== null ? "\n                LIMIT :lim" : '';

        $sql = "SELECT
                    c.*,
                    t.taxi_number,
                    t.plate_number,
                    t.owner_id,
                    o.name AS owner_name,
                    d.name AS driver_name,
                    u_rec.name AS recorded_by_name,
                    u_cls.name AS closed_by_name
                FROM `{$this->table}` c
                INNER JOIN `taxis` t ON t.id = c.taxi_id
                INNER JOIN `owners` o ON o.id = t.owner_id
                INNER JOIN `drivers` d ON d.id = c.driver_id
                INNER JOIN `users` u_rec ON u_rec.id = c.recorded_by
                LEFT JOIN `users` u_cls ON u_cls.id = c.closed_by
                {$whereSql}
                {$orderSql}{$limitSql}";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, \PDO::PARAM_STR);
        }
        if ($boundedLimit !== null) {
            $stmt->bindValue('lim', $boundedLimit, \PDO::PARAM_INT);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return array_map(fn (array $row): array => self::toPublicArray($row), $rows);
    }

    /**
     * Aggregate total collection count & rounded amount per driver across all rows.
     *
     * @return array<int, array{trips_recorded: int, total_amount: float}>
     */
    public function summarizeByDriver(): array
    {
        return $this->aggregateGroupedTotals('driver_id');
    }

    /**
     * Aggregate total collection count & rounded amount per taxi across all rows.
     *
     * @return array<int, array{trips_recorded: int, total_amount: float}>
     */
    public function summarizeByTaxi(): array
    {
        return $this->aggregateGroupedTotals('taxi_id');
    }

    /**
     * @return array<int, array{trips_recorded: int, total_amount: float}>
     */
    private function aggregateGroupedTotals(string $column): array
    {
        $sql = "SELECT {$column} AS group_id, COUNT(*) AS trips_recorded, COALESCE(SUM(amount), 0.00) AS total_amount
                FROM `{$this->table}`
                GROUP BY {$column}";
        $rows = $this->db->query($sql)?->fetchAll(\PDO::FETCH_ASSOC) ?: [];

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['group_id']] = [
                'trips_recorded' => (int) $row['trips_recorded'],
                'total_amount'   => round((float) $row['total_amount'], 2),
            ];
        }

        return $map;
    }

    public function findDetailedById(int $id): ?array
    {
        $sql = "SELECT
                    c.*,
                    t.taxi_number,
                    t.plate_number,
                    t.owner_id,
                    o.name AS owner_name,
                    d.name AS driver_name,
                    u_rec.name AS recorded_by_name,
                    u_cls.name AS closed_by_name
                FROM `{$this->table}` c
                INNER JOIN `taxis` t ON t.id = c.taxi_id
                INNER JOIN `owners` o ON o.id = t.owner_id
                INNER JOIN `drivers` d ON d.id = c.driver_id
                INNER JOIN `users` u_rec ON u_rec.id = c.recorded_by
                LEFT JOIN `users` u_cls ON u_cls.id = c.closed_by
                WHERE c.id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::toPublicArray($row) : null;
    }

    /**
     * Option A (Snapshot at Creation): locks the active split row inside a transaction,
     * computes exact integer centavo shares, persists snapshots, and assigns sequential RC-XXXX receipt.
     */
    public function createWithActiveSplit(array $input, int $recordedBy): array
    {
        $amountFormatted = number_format((float) $input['amount'], 2, '.', '');
        $status          = ($input['status'] ?? 'Open') === 'Closed' ? 'Closed' : 'Open';
        $remarks         = isset($input['remarks']) && trim((string) $input['remarks']) !== ''
            ? trim((string) $input['remarks'])
            : null;
        $collectionDate  = (string) ($input['collection_date'] ?? date('Y-m-d'));

        $this->db->beginTransaction();
        try {
            $splitStmt = $this->db->query(
                'SELECT id, cooperative_percent, owner_percent
                 FROM `collection_split_settings`
                 WHERE is_active = 1
                 ORDER BY id DESC
                 LIMIT 1
                 FOR UPDATE'
            );
            $split = $splitStmt ? $splitStmt->fetch(\PDO::FETCH_ASSOC) : false;

            if (!$split) {
                throw new \RuntimeException('No active collection split configuration found.');
            }

            $coopPercent  = number_format((float) $split['cooperative_percent'], 2, '.', '');
            $ownerPercent = number_format((float) $split['owner_percent'], 2, '.', '');
            $shares       = SplitSetting::calculateShares($amountFormatted, $coopPercent);

            $tempReceipt = 'TMP-' . bin2hex(random_bytes(8));
            $insert = $this->db->prepare(
                "INSERT INTO `{$this->table}` (
                    receipt_number,
                    taxi_id,
                    driver_id,
                    collection_date,
                    amount,
                    split_setting_id,
                    cooperative_percent_snapshot,
                    owner_percent_snapshot,
                    cooperative_share_amount,
                    owner_share_amount,
                    status,
                    remarks,
                    recorded_by,
                    closed_at,
                    closed_by
                ) VALUES (
                    :receipt_number,
                    :taxi_id,
                    :driver_id,
                    :collection_date,
                    :amount,
                    :split_setting_id,
                    :coop_pct,
                    :owner_pct,
                    :coop_amt,
                    :owner_amt,
                    :status,
                    :remarks,
                    :recorded_by,
                    :closed_at,
                    :closed_by
                )"
            );

            $closedAt = $status === 'Closed' ? date('Y-m-d H:i:s') : null;
            $closedBy = $status === 'Closed' ? $recordedBy : null;

            $insert->execute([
                'receipt_number'   => $tempReceipt,
                'taxi_id'          => (int) $input['taxi_id'],
                'driver_id'        => (int) $input['driver_id'],
                'collection_date'  => $collectionDate,
                'amount'           => $amountFormatted,
                'split_setting_id' => (int) $split['id'],
                'coop_pct'         => $coopPercent,
                'owner_pct'        => $ownerPercent,
                'coop_amt'         => $shares['cooperative_share_amount'],
                'owner_amt'        => $shares['owner_share_amount'],
                'status'           => $status,
                'remarks'          => $remarks,
                'recorded_by'      => $recordedBy,
                'closed_at'        => $closedAt,
                'closed_by'        => $closedBy,
            ]);

            $newId         = (int) $this->db->lastInsertId();
            $receiptNumber = sprintf('RC-%04d', $newId);

            $upd = $this->db->prepare("UPDATE `{$this->table}` SET receipt_number = :rc WHERE id = :id");
            $upd->execute(['rc' => $receiptNumber, 'id' => $newId]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $this->findDetailedById($newId) ?? [];
    }

    /**
     * Transitions an Open collection to Closed while preserving creation-time split snapshots.
     */
    public function closeById(int $id, int $closedBy): ?array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT id, status FROM `{$this->table}` WHERE id = :id LIMIT 1 FOR UPDATE");
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$row) {
                $this->db->rollBack();
                return null;
            }

            if ($row['status'] === 'Closed') {
                $this->db->rollBack();
                return ['already_closed' => true];
            }

            $upd = $this->db->prepare(
                "UPDATE `{$this->table}`
                 SET status = 'Closed', closed_at = NOW(), closed_by = :closed_by
                 WHERE id = :id"
            );
            $upd->execute([
                'closed_by' => $closedBy,
                'id'        => $id,
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $this->findDetailedById($id);
    }

    public function closeAllOpenForDate(string $date, int $closedBy): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE `{$this->table}`
                 SET status = 'Closed', closed_at = NOW(), closed_by = :closed_by
                 WHERE collection_date = :collection_date AND status = 'Open'"
            );
            $stmt->execute([
                'closed_by'       => $closedBy,
                'collection_date' => $date,
            ]);
            $affected = $stmt->rowCount();
            $this->db->commit();
            return $affected;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function summarizeForDate(?string $date = null): array
    {
        $whereSql = $date !== null && $date !== '' ? 'WHERE collection_date = :collection_date' : '';
        $sql = "SELECT
                    COUNT(*) AS total_count,
                    COUNT(DISTINCT taxi_id) AS unique_taxis,
                    COALESCE(SUM(CASE WHEN status = 'Closed' THEN 1 ELSE 0 END), 0) AS closed_count,
                    COALESCE(SUM(CASE WHEN status = 'Open' THEN 1 ELSE 0 END), 0) AS open_count,
                    COALESCE(SUM(amount), 0.00) AS total_amount,
                    COALESCE(SUM(CASE WHEN status = 'Closed' THEN amount ELSE 0.00 END), 0.00) AS closed_total,
                    COALESCE(SUM(CASE WHEN status = 'Open' THEN amount ELSE 0.00 END), 0.00) AS outstanding_total,
                    COALESCE(SUM(CASE WHEN status = 'Closed' THEN cooperative_share_amount ELSE 0.00 END), 0.00) AS cooperative_share_closed,
                    COALESCE(SUM(CASE WHEN status = 'Closed' THEN owner_share_amount ELSE 0.00 END), 0.00) AS owner_share_closed,
                    COALESCE(SUM(cooperative_share_amount), 0.00) AS cooperative_share_all,
                    COALESCE(SUM(owner_share_amount), 0.00) AS owner_share_all
                FROM `{$this->table}`
                {$whereSql}";

        $stmt = $this->db->prepare($sql);
        if ($date !== null && $date !== '') {
            $stmt->execute(['collection_date' => $date]);
        } else {
            $stmt->execute();
        }
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        return [
            'total_count'              => (int) ($row['total_count'] ?? 0),
            'unique_taxis'             => (int) ($row['unique_taxis'] ?? 0),
            'closed_count'             => (int) ($row['closed_count'] ?? 0),
            'open_count'               => (int) ($row['open_count'] ?? 0),
            'total_amount'             => (float) ($row['total_amount'] ?? 0),
            'closed_total'             => (float) ($row['closed_total'] ?? 0),
            'outstanding_total'        => (float) ($row['outstanding_total'] ?? 0),
            'cooperative_share_closed' => (float) ($row['cooperative_share_closed'] ?? 0),
            'owner_share_closed'       => (float) ($row['owner_share_closed'] ?? 0),
            'cooperative_share_all'    => (float) ($row['cooperative_share_all'] ?? 0),
            'owner_share_all'          => (float) ($row['owner_share_all'] ?? 0),
        ];
    }

    /**
     * @return array<int, array{open_count: int, collected_today: float}>
     */
    public function ownerDailySummary(string $date): array
    {
        $sql = "SELECT
                    t.owner_id,
                    COALESCE(SUM(CASE WHEN c.status = 'Open' THEN 1 ELSE 0 END), 0) AS open_count,
                    COALESCE(SUM(c.amount), 0.00) AS collected_today
                FROM `{$this->table}` c
                INNER JOIN `taxis` t ON t.id = c.taxi_id
                WHERE c.collection_date = :collection_date
                GROUP BY t.owner_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['collection_date' => $date]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['owner_id']] = [
                'open_count'      => (int) $row['open_count'],
                'collected_today' => (float) $row['collected_today'],
            ];
        }

        return $map;
    }

    /**
     * Summarize collections across an inclusive YYYY-MM-DD date window using persisted Option A snapshots.
     *
     * @return array<string, mixed>
     */
    public function summarizeDateRange(string $startDate, string $endDate): array
    {
        $sql = "SELECT
                    COUNT(*) AS total_count,
                    COALESCE(SUM(CASE WHEN status = 'Closed' THEN 1 ELSE 0 END), 0) AS closed_count,
                    COALESCE(SUM(CASE WHEN status = 'Open' THEN 1 ELSE 0 END), 0) AS open_count,
                    COUNT(DISTINCT collection_date) AS active_days,
                    COALESCE(SUM(amount), 0.00) AS total_amount,
                    COALESCE(SUM(CASE WHEN status = 'Closed' THEN amount ELSE 0.00 END), 0.00) AS closed_total,
                    COALESCE(SUM(CASE WHEN status = 'Open' THEN amount ELSE 0.00 END), 0.00) AS outstanding_total,
                    COALESCE(SUM(cooperative_share_amount), 0.00) AS cooperative_share_all,
                    COALESCE(SUM(owner_share_amount), 0.00) AS owner_share_all
                FROM `{$this->table}`
                WHERE collection_date BETWEEN :start_date AND :end_date";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'start_date' => $startDate,
            'end_date'   => $endDate,
        ]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        $startDt  = \DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
        $endDt    = \DateTimeImmutable::createFromFormat('Y-m-d', $endDate);
        $spanDays = ($startDt !== false && $endDt !== false && $endDt >= $startDt)
            ? ((int) $startDt->diff($endDt)->days + 1)
            : 1;

        $totalAmount = (float) ($row['total_amount'] ?? 0.0);

        return [
            'start_date'            => $startDate,
            'end_date'              => $endDate,
            'span_days'             => $spanDays,
            'total_count'           => (int) ($row['total_count'] ?? 0),
            'closed_count'          => (int) ($row['closed_count'] ?? 0),
            'open_count'            => (int) ($row['open_count'] ?? 0),
            'active_days'           => (int) ($row['active_days'] ?? 0),
            'total_amount'          => $totalAmount,
            'closed_total'          => (float) ($row['closed_total'] ?? 0.0),
            'outstanding_total'     => (float) ($row['outstanding_total'] ?? 0.0),
            'cooperative_share_all' => (float) ($row['cooperative_share_all'] ?? 0.0),
            'owner_share_all'       => (float) ($row['owner_share_all'] ?? 0.0),
            'daily_average'         => round($totalAmount / $spanDays, 2),
        ];
    }

    /**
     * @return list<array{day: string, date: string, total: float, height: int, highlight: bool, title: string}>
     */
    public function weeklyTrend(int $days = 7): array
    {
        $days  = max(1, min(14, $days));
        $start = (new \DateTimeImmutable('today'))->modify('-' . ($days - 1) . ' days');

        $sql = "SELECT collection_date, COALESCE(SUM(amount), 0.00) AS total
                FROM `{$this->table}`
                WHERE collection_date >= :start_date
                GROUP BY collection_date";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['start_date' => $start->format('Y-m-d')]);
        $byDate = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $byDate[(string) $row['collection_date']] = (float) $row['total'];
        }

        $series = [];
        $maxVal = 0.0;
        for ($i = 0; $i < $days; $i++) {
            $dt      = $start->modify("+{$i} days");
            $dateKey = $dt->format('Y-m-d');
            $total   = $byDate[$dateKey] ?? 0.0;
            $maxVal  = max($maxVal, $total);
            $series[] = [
                'day'       => $dt->format('D'),
                'date'      => $dateKey,
                'total'     => $total,
                'highlight' => $i === $days - 1,
            ];
        }

        return array_map(static function (array $item) use ($maxVal): array {
            $pct    = $maxVal > 0 ? (int) round(($item['total'] / $maxVal) * 100) : 0;
            $height = $item['total'] > 0 ? max(12, $pct) : 6;
            return [
                'day'       => $item['day'],
                'date'      => $item['date'],
                'total'     => $item['total'],
                'height'    => $height,
                'highlight' => $item['highlight'],
                'title'     => $item['date'] . ' · ' . number_format($item['total'], 2),
            ];
        }, $series);
    }

    /**
     * Build a multi-month collections & snapshot split trend ending in the current month.
     *
     * @return list<array<string, mixed>>
     */
    public function monthlyTrend(int $months = 6): array
    {
        $months = max(1, min(12, $months));
        $start  = (new \DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');

        $sql = "SELECT
                    DATE_FORMAT(collection_date, '%Y-%m') AS ym,
                    COUNT(*) AS cnt,
                    COALESCE(SUM(amount), 0.00) AS total,
                    COALESCE(SUM(cooperative_share_amount), 0.00) AS coop_total,
                    COALESCE(SUM(owner_share_amount), 0.00) AS owner_total
                FROM `{$this->table}`
                WHERE collection_date >= :start_date
                GROUP BY ym
                ORDER BY ym ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['start_date' => $start->format('Y-m-d')]);

        $byMonth = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $byMonth[(string) $row['ym']] = [
                'count'             => (int) ($row['cnt'] ?? 0),
                'total'             => (float) ($row['total'] ?? 0.0),
                'cooperative_share' => (float) ($row['coop_total'] ?? 0.0),
                'owner_share'       => (float) ($row['owner_total'] ?? 0.0),
            ];
        }

        $series = [];
        $maxVal = 0.0;
        for ($i = 0; $i < $months; $i++) {
            $dt    = $start->modify("+{$i} months");
            $ymKey = $dt->format('Y-m');
            $agg   = $byMonth[$ymKey] ?? [
                'count'             => 0,
                'total'             => 0.0,
                'cooperative_share' => 0.0,
                'owner_share'       => 0.0,
            ];
            $maxVal = max($maxVal, $agg['total']);

            $series[] = [
                'month'             => $ymKey,
                'label'             => $dt->format('M'),
                'full_label'        => $dt->format('F Y'),
                'count'             => $agg['count'],
                'total'             => $agg['total'],
                'cooperative_share' => $agg['cooperative_share'],
                'owner_share'       => $agg['owner_share'],
                'highlight'         => $i === $months - 1,
            ];
        }

        return array_map(static function (array $item) use ($maxVal): array {
            $pct    = $maxVal > 0 ? (int) round(($item['total'] / $maxVal) * 100) : 0;
            $height = $item['total'] > 0 ? max(12, $pct) : 6;

            return [
                'month'             => $item['month'],
                'label'             => $item['label'],
                'full_label'        => $item['full_label'],
                'count'             => $item['count'],
                'total'             => $item['total'],
                'cooperative_share' => $item['cooperative_share'],
                'owner_share'       => $item['owner_share'],
                'height'            => $height,
                'highlight'         => $item['highlight'],
                'title'             => sprintf(
                    '%s · %s (%d receipt%s)',
                    $item['label'] . ' ' . substr($item['month'], 0, 4),
                    number_format($item['total'], 2),
                    $item['count'],
                    $item['count'] === 1 ? '' : 's'
                ),
            ];
        }, $series);
    }

    public function countByTaxiId(int $taxiId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM `{$this->table}` WHERE taxi_id = :taxi_id");
        $stmt->execute(['taxi_id' => $taxiId]);
        return (int) $stmt->fetchColumn();
    }

    public function countByDriverId(int $driverId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM `{$this->table}` WHERE driver_id = :driver_id");
        $stmt->execute(['driver_id' => $driverId]);
        return (int) $stmt->fetchColumn();
    }

    public static function toPublicArray(array $row): array
    {
        $created = isset($row['created_at']) ? strtotime((string) $row['created_at']) : false;
        $dateRaw = (string) ($row['collection_date'] ?? date('Y-m-d'));
        $dt      = \DateTimeImmutable::createFromFormat('Y-m-d', $dateRaw);

        return [
            'id'                           => (int) ($row['id'] ?? 0),
            'receipt_number'               => (string) ($row['receipt_number'] ?? ''),
            'taxi_id'                      => (int) ($row['taxi_id'] ?? 0),
            'taxi_number'                  => strtoupper((string) ($row['taxi_number'] ?? '')),
            'plate_number'                 => strtoupper((string) ($row['plate_number'] ?? '')),
            'owner_id'                     => (int) ($row['owner_id'] ?? 0),
            'owner_name'                   => trim((string) ($row['owner_name'] ?? '')),
            'driver_id'                    => (int) ($row['driver_id'] ?? 0),
            'driver_name'                  => trim((string) ($row['driver_name'] ?? '')),
            'collection_date'              => $dateRaw,
            'date_label'                   => $dt !== false ? $dt->format('M j, Y') : $dateRaw,
            'time_label'                   => $created !== false ? date('g:i A', $created) : '—',
            'amount'                       => number_format((float) ($row['amount'] ?? 0), 2, '.', ''),
            'split_setting_id'             => (int) ($row['split_setting_id'] ?? 0),
            'cooperative_percent_snapshot' => number_format((float) ($row['cooperative_percent_snapshot'] ?? 60), 2, '.', ''),
            'owner_percent_snapshot'       => number_format((float) ($row['owner_percent_snapshot'] ?? 40), 2, '.', ''),
            'cooperative_share_amount'     => number_format((float) ($row['cooperative_share_amount'] ?? 0), 2, '.', ''),
            'owner_share_amount'           => number_format((float) ($row['owner_share_amount'] ?? 0), 2, '.', ''),
            'status'                       => (string) ($row['status'] ?? 'Open'),
            'remarks'                      => (string) ($row['remarks'] ?? ''),
            'recorded_by'                  => (int) ($row['recorded_by'] ?? 0),
            'recorded_by_name'             => trim((string) ($row['recorded_by_name'] ?? '')),
            'closed_at'                    => $row['closed_at'] ?? null,
            'closed_by'                    => isset($row['closed_by']) ? (int) $row['closed_by'] : null,
            'closed_by_name'               => isset($row['closed_by_name']) ? trim((string) $row['closed_by_name']) : null,
            'created_at'                   => $row['created_at'] ?? null,
            'updated_at'                   => $row['updated_at'] ?? null,
        ];
    }
}
