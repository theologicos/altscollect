<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class FinancialRecord extends Model
{
    protected string $table = 'financial_records';
    protected array $fillable = [
        'record_date',
        'reference_code',
        'category',
        'entry_type',
        'amount',
        'status',
        'notes',
        'recorded_by',
        'posted_by',
        'posted_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllDetailed(?string $month = null, ?string $type = null, ?string $status = null, ?int $limit = 100): array
    {
        $boundedLimit = $limit !== null ? max(1, min(500, $limit)) : null;
        $where  = [];
        $params = [];

        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $where[]              = "DATE_FORMAT(f.record_date, '%Y-%m') = :month";
            $params['month']      = $month;
        }

        if ($type !== null && in_array($type, ['income', 'expense'], true)) {
            $where[]        = 'f.entry_type = :entry_type';
            $params['entry_type'] = $type;
        }

        if ($status !== null && in_array($status, ['Pending', 'Posted'], true)) {
            $where[]          = 'f.status = :status';
            $params['status'] = $status;
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);

        $limitSql = $boundedLimit !== null ? "\n                LIMIT :lim" : '';

        $sql = "SELECT
                    f.*,
                    u_rec.name AS recorded_by_name,
                    u_pst.name AS posted_by_name
                FROM `{$this->table}` f
                INNER JOIN `users` u_rec ON u_rec.id = f.recorded_by
                LEFT JOIN `users` u_pst ON u_pst.id = f.posted_by
                {$whereSql}
                ORDER BY f.record_date DESC, f.id DESC{$limitSql}";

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

    public function findDetailedById(int $id): ?array
    {
        $sql = "SELECT
                    f.*,
                    u_rec.name AS recorded_by_name,
                    u_pst.name AS posted_by_name
                FROM `{$this->table}` f
                INNER JOIN `users` u_rec ON u_rec.id = f.recorded_by
                LEFT JOIN `users` u_pst ON u_pst.id = f.posted_by
                WHERE f.id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::toPublicArray($row) : null;
    }

    public function findByReferenceCode(string $reference): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE reference_code = :ref LIMIT 1");
        $stmt->execute(['ref' => strtoupper(trim($reference))]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function createAndFetch(array $data): ?array
    {
        if (!$this->create($data)) {
            return null;
        }

        $id = (int) $this->db->lastInsertId();
        return $id > 0 ? $this->findDetailedById($id) : null;
    }

    public function postById(int $id, int $postedBy): ?array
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

            if ($row['status'] === 'Posted') {
                $this->db->rollBack();
                return ['already_posted' => true];
            }

            $upd = $this->db->prepare(
                "UPDATE `{$this->table}`
                 SET status = 'Posted', posted_by = :posted_by, posted_at = NOW()
                 WHERE id = :id"
            );
            $upd->execute([
                'posted_by' => $postedBy,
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

    public function summarizeMonth(?string $yearMonth = null): array
    {
        $month    = ($yearMonth !== null && preg_match('/^\d{4}-\d{2}$/', $yearMonth)) ? $yearMonth : date('Y-m');
        $sql = "SELECT
                    COUNT(*) AS total_count,
                    COALESCE(SUM(CASE WHEN status = 'Posted' THEN 1 ELSE 0 END), 0) AS posted_count,
                    COALESCE(SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending_count,
                    COALESCE(SUM(CASE WHEN entry_type = 'income' AND status = 'Posted' THEN amount ELSE 0.00 END), 0.00) AS posted_income,
                    COALESCE(SUM(CASE WHEN entry_type = 'expense' AND status = 'Posted' THEN amount ELSE 0.00 END), 0.00) AS posted_expenses,
                    COALESCE(SUM(CASE WHEN entry_type = 'income' THEN amount ELSE 0.00 END), 0.00) AS all_income,
                    COALESCE(SUM(CASE WHEN entry_type = 'expense' THEN amount ELSE 0.00 END), 0.00) AS all_expenses
                FROM `{$this->table}`
                WHERE DATE_FORMAT(record_date, '%Y-%m') = :month";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['month' => $month]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];

        $grossPosted = (float) ($row['posted_income'] ?? 0.0);
        $expPosted   = (float) ($row['posted_expenses'] ?? 0.0);

        return [
            'month'          => $month,
            'total_count'    => (int) ($row['total_count'] ?? 0),
            'posted_count'   => (int) ($row['posted_count'] ?? 0),
            'pending_count'  => (int) ($row['pending_count'] ?? 0),
            'gross_income'   => $grossPosted,
            'total_expenses' => $expPosted,
            'net_income'     => $grossPosted - $expPosted,
            'all_income'     => (float) ($row['all_income'] ?? 0.0),
            'all_expenses'   => (float) ($row['all_expenses'] ?? 0.0),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function byCategory(?string $yearMonth = null): array
    {
        $month = ($yearMonth !== null && preg_match('/^\d{4}-\d{2}$/', $yearMonth)) ? $yearMonth : date('Y-m');
        $sql   = "SELECT
                    category,
                    entry_type,
                    status,
                    COUNT(*) AS entry_count,
                    COALESCE(SUM(amount), 0.00) AS total_amount
                FROM `{$this->table}`
                WHERE DATE_FORMAT(record_date, '%Y-%m') = :month
                GROUP BY category, entry_type, status
                ORDER BY entry_type ASC, total_amount DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['month' => $month]);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return array_map(static fn (array $r): array => [
            'category'     => (string) $r['category'],
            'entry_type'   => (string) $r['entry_type'],
            'status'       => (string) $r['status'],
            'entry_count'  => (int) $r['entry_count'],
            'total_amount' => number_format((float) $r['total_amount'], 2, '.', ''),
        ], $rows);
    }

    public static function toPublicArray(array $row): array
    {
        $amount    = (float) ($row['amount'] ?? 0);
        $entryType = (string) ($row['entry_type'] ?? 'income');
        $dateRaw   = (string) ($row['record_date'] ?? date('Y-m-d'));
        $dt        = \DateTimeImmutable::createFromFormat('Y-m-d', $dateRaw);

        return [
            'id'               => (int) ($row['id'] ?? 0),
            'record_date'      => $dateRaw,
            'date_label'       => $dt !== false ? $dt->format('M j, Y') : $dateRaw,
            'reference_code'   => strtoupper(trim((string) ($row['reference_code'] ?? ''))),
            'category'         => trim((string) ($row['category'] ?? '')),
            'entry_type'       => $entryType,
            'amount'           => number_format($amount, 2, '.', ''),
            'signed_amount'    => $entryType === 'expense' ? -$amount : $amount,
            'status'           => (string) ($row['status'] ?? 'Pending'),
            'notes'            => (string) ($row['notes'] ?? ''),
            'recorded_by'      => (int) ($row['recorded_by'] ?? 0),
            'recorded_by_name' => trim((string) ($row['recorded_by_name'] ?? '')),
            'posted_by'        => isset($row['posted_by']) ? (int) $row['posted_by'] : null,
            'posted_by_name'   => isset($row['posted_by_name']) ? trim((string) $row['posted_by_name']) : null,
            'posted_at'        => $row['posted_at'] ?? null,
            'created_at'       => $row['created_at'] ?? null,
            'updated_at'       => $row['updated_at'] ?? null,
        ];
    }
}
