<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class SplitSetting extends Model
{
    protected string $table = 'collection_split_settings';
    protected array $fillable = [
        'cooperative_percent',
        'owner_percent',
        'is_active',
        'effective_from',
        'updated_by',
        'notes',
    ];

    public function getActive(): ?array
    {
        $sql = "SELECT
                    s.id,
                    s.cooperative_percent,
                    s.owner_percent,
                    s.is_active,
                    s.effective_from,
                    s.updated_by,
                    u.name AS updated_by_name,
                    s.notes,
                    s.created_at
                FROM `{$this->table}` s
                LEFT JOIN `users` u ON u.id = s.updated_by
                WHERE s.is_active = 1
                ORDER BY s.id DESC
                LIMIT 1";

        $stmt = $this->db->query($sql);
        $row  = $stmt ? $stmt->fetch(\PDO::FETCH_ASSOC) : false;

        return $row ? self::toPublicArray($row) : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getHistory(int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        $sql = "SELECT
                    s.id,
                    s.cooperative_percent,
                    s.owner_percent,
                    s.is_active,
                    s.effective_from,
                    s.updated_by,
                    u.name AS updated_by_name,
                    s.notes,
                    s.created_at
                FROM `{$this->table}` s
                LEFT JOIN `users` u ON u.id = s.updated_by
                ORDER BY s.id DESC
                LIMIT :lim";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return array_map(fn (array $row): array => self::toPublicArray($row), $rows);
    }

    /**
     * Integer centavo calculation with half-up cooperative share and residual owner assignment
     * so cooperative_share_amount + owner_share_amount always reconciles to amount exactly.
     *
     * @return array{cooperative_share_amount: string, owner_share_amount: string}
     */
    public static function calculateShares(string $amount, string $coopPercent): array
    {
        $totalCents = (int) round((float) $amount * 100, 0, PHP_ROUND_HALF_UP);
        $coopBps    = (int) round((float) $coopPercent * 100, 0, PHP_ROUND_HALF_UP);
        $coopCents  = intdiv(($totalCents * $coopBps) + 5000, 10000);
        $ownerCents = $totalCents - $coopCents;

        return [
            'cooperative_share_amount' => number_format($coopCents / 100, 2, '.', ''),
            'owner_share_amount'       => number_format($ownerCents / 100, 2, '.', ''),
        ];
    }

    public function updateActiveSplit(string $coopPercent, string $ownerPercent, int $updatedBy, ?string $notes = null): array
    {
        $coopFormatted  = number_format((float) $coopPercent, 2, '.', '');
        $ownerFormatted = number_format((float) $ownerPercent, 2, '.', '');
        $cleanNotes     = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        $this->db->beginTransaction();
        try {
            $this->db->exec("UPDATE `{$this->table}` SET is_active = 0 WHERE is_active = 1");

            $stmt = $this->db->prepare(
                "INSERT INTO `{$this->table}` (cooperative_percent, owner_percent, is_active, updated_by, notes)
                 VALUES (:coop, :owner, 1, :updated_by, :notes)"
            );
            $stmt->execute([
                'coop'       => $coopFormatted,
                'owner'      => $ownerFormatted,
                'updated_by' => $updatedBy,
                'notes'      => $cleanNotes,
            ]);

            $newId = (int) $this->db->lastInsertId();
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $sql = "SELECT
                    s.id,
                    s.cooperative_percent,
                    s.owner_percent,
                    s.is_active,
                    s.effective_from,
                    s.updated_by,
                    u.name AS updated_by_name,
                    s.notes,
                    s.created_at
                FROM `{$this->table}` s
                LEFT JOIN `users` u ON u.id = s.updated_by
                WHERE s.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $newId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return self::toPublicArray($row ?: []);
    }

    public static function toPublicArray(array $row): array
    {
        return [
            'id'                  => (int) ($row['id'] ?? 0),
            'cooperative_percent' => number_format((float) ($row['cooperative_percent'] ?? 60), 2, '.', ''),
            'owner_percent'       => number_format((float) ($row['owner_percent'] ?? 40), 2, '.', ''),
            'is_active'           => (bool) ((int) ($row['is_active'] ?? 0)),
            'effective_from'      => $row['effective_from'] ?? null,
            'updated_by'          => isset($row['updated_by']) ? (int) $row['updated_by'] : null,
            'updated_by_name'     => isset($row['updated_by_name']) ? trim((string) $row['updated_by_name']) : null,
            'notes'               => $row['notes'] ?? null,
            'created_at'          => $row['created_at'] ?? null,
        ];
    }
}
