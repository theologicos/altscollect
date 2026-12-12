<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Taxi extends Model
{
    protected string $table = 'taxis';
    protected array $fillable = ['taxi_number', 'plate_number', 'owner_id'];

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllWithOwner(): array
    {
        $sql = "SELECT
                    t.id,
                    t.taxi_number,
                    t.plate_number,
                    t.owner_id,
                    o.name AS owner_name,
                    t.created_at,
                    t.updated_at
                FROM `{$this->table}` t
                INNER JOIN `owners` o ON o.id = t.owner_id
                ORDER BY t.id ASC";

        $stmt = $this->db->query($sql);
        $rows = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): array => self::toPublicArray($row), $rows);
    }

    public function findPublicById(int $id): ?array
    {
        $sql = "SELECT
                    t.id,
                    t.taxi_number,
                    t.plate_number,
                    t.owner_id,
                    o.name AS owner_name,
                    t.created_at,
                    t.updated_at
                FROM `{$this->table}` t
                INNER JOIN `owners` o ON o.id = t.owner_id
                WHERE t.id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::toPublicArray($row) : null;
    }

    public function findByTaxiNumber(string $taxiNumber): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE taxi_number = :taxi_number LIMIT 1");
        $stmt->execute(['taxi_number' => strtoupper(trim($taxiNumber))]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function findByPlateNumber(string $plateNumber): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE plate_number = :plate_number LIMIT 1");
        $stmt->execute(['plate_number' => strtoupper(trim($plateNumber))]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function createAndFetch(array $data): ?array
    {
        if (!$this->create($data)) {
            return null;
        }

        $id = (int) $this->db->lastInsertId();
        return $id > 0 ? $this->findPublicById($id) : null;
    }

    public static function toPublicArray(array $row): array
    {
        return [
            'id'           => (int) ($row['id'] ?? 0),
            'taxi_number'  => strtoupper(trim((string) ($row['taxi_number'] ?? ''))),
            'plate_number' => strtoupper(trim((string) ($row['plate_number'] ?? ''))),
            'owner_id'     => (int) ($row['owner_id'] ?? 0),
            'owner_name'   => trim((string) ($row['owner_name'] ?? '')),
            'created_at'   => $row['created_at'] ?? null,
            'updated_at'   => $row['updated_at'] ?? null,
        ];
    }
}
