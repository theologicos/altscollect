<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class Driver extends Model
{
    protected string $table = 'drivers';
    protected array $fillable = ['name', 'contact_number', 'address', 'application_date'];

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllOrdered(): array
    {
        $sql = "SELECT
                    id,
                    name,
                    contact_number,
                    address,
                    application_date,
                    created_at,
                    updated_at
                FROM `{$this->table}`
                ORDER BY id ASC";

        $stmt = $this->db->query($sql);
        $rows = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): array => self::toPublicArray($row), $rows);
    }

    public function findPublicById(int $id): ?array
    {
        $sql = "SELECT
                    id,
                    name,
                    contact_number,
                    address,
                    application_date,
                    created_at,
                    updated_at
                FROM `{$this->table}`
                WHERE id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::toPublicArray($row) : null;
    }

    public function findByNameAndContact(string $name, string $contact): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM `{$this->table}` WHERE name = :name AND contact_number = :contact_number LIMIT 1"
        );
        $stmt->execute([
            'name'           => trim($name),
            'contact_number' => trim($contact),
        ]);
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
        $name = trim((string) ($row['name'] ?? ''));
        $date = (string) ($row['application_date'] ?? '');

        return [
            'id'               => (int) ($row['id'] ?? 0),
            'name'             => $name,
            'initials'         => self::deriveInitials($name),
            'contact_number'   => trim((string) ($row['contact_number'] ?? '')),
            'address'          => trim((string) ($row['address'] ?? '')),
            'application_date' => $date,
            'applied_label'    => self::formatDateLabel($date),
            'created_at'       => $row['created_at'] ?? null,
            'updated_at'       => $row['updated_at'] ?? null,
        ];
    }

    private static function deriveInitials(string $name): string
    {
        $cleaned = preg_replace('/[^A-Za-z0-9\s]/', '', $name) ?? '';
        $parts   = preg_split('/\s+/', trim($cleaned)) ?: [];
        $parts   = array_values(array_filter($parts, static fn (string $p): bool => $p !== ''));

        if ($parts === []) {
            return 'DR';
        }

        if (count($parts) === 1) {
            return strtoupper(substr($parts[0], 0, 2));
        }

        return strtoupper(substr($parts[0], 0, 1) . substr($parts[count($parts) - 1], 0, 1));
    }

    private static function formatDateLabel(string $date): string
    {
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $dt !== false ? $dt->format('M j, Y') : $date;
    }
}
