<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Owner extends Model
{
    protected string $table = 'owners';
    protected array $fillable = ['name', 'contact_number', 'address'];

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllWithTaxiCount(): array
    {
        $sql = "SELECT
                    o.id,
                    o.name,
                    o.contact_number,
                    o.address,
                    o.created_at,
                    o.updated_at,
                    COUNT(t.id) AS taxi_count
                FROM `{$this->table}` o
                LEFT JOIN `taxis` t ON t.owner_id = o.id
                GROUP BY o.id, o.name, o.contact_number, o.address, o.created_at, o.updated_at
                ORDER BY o.id ASC";

        $stmt = $this->db->query($sql);
        $rows = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): array => self::toPublicArray($row), $rows);
    }

    public function findPublicById(int $id): ?array
    {
        $sql = "SELECT
                    o.id,
                    o.name,
                    o.contact_number,
                    o.address,
                    o.created_at,
                    o.updated_at,
                    COUNT(t.id) AS taxi_count
                FROM `{$this->table}` o
                LEFT JOIN `taxis` t ON t.owner_id = o.id
                WHERE o.id = :id
                GROUP BY o.id, o.name, o.contact_number, o.address, o.created_at, o.updated_at
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::toPublicArray($row) : null;
    }

    public function findByName(string $name): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE name = :name LIMIT 1");
        $stmt->execute(['name' => trim($name)]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::toPublicArray($row) : null;
    }

    public function countTaxis(int $ownerId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `taxis` WHERE owner_id = :owner_id');
        $stmt->execute(['owner_id' => $ownerId]);
        return (int) $stmt->fetchColumn();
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
            'id'             => (int) ($row['id'] ?? 0),
            'name'           => trim((string) ($row['name'] ?? '')),
            'contact_number' => trim((string) ($row['contact_number'] ?? '')),
            'address'        => trim((string) ($row['address'] ?? '')),
            'taxi_count'     => (int) ($row['taxi_count'] ?? 0),
            'created_at'     => $row['created_at'] ?? null,
            'updated_at'     => $row['updated_at'] ?? null,
        ];
    }
}
