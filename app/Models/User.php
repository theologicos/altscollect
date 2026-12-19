<?php

namespace App\Models;

use App\Core\Model;
use App\Core\Roles;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'created_by',
    ];

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => strtolower(trim($email))]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE username = :username LIMIT 1");
        $stmt->execute(['username' => trim($username)]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function findByIdentifier(string $identifier): ?array
    {
        $clean = trim($identifier);
        $stmt = $this->db->prepare(
            "SELECT * FROM `{$this->table}` WHERE email = :email OR username = :username LIMIT 1"
        );
        $stmt->execute([
            'email'    => strtolower($clean),
            'username' => $clean,
        ]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllWithCreator(): array
    {
        $sql = "SELECT
                    u.id,
                    u.name,
                    u.username,
                    u.email,
                    u.role,
                    u.is_active,
                    u.created_by,
                    c.name AS created_by_name,
                    u.created_at,
                    u.updated_at
                FROM `{$this->table}` u
                LEFT JOIN `{$this->table}` c ON c.id = u.created_by
                ORDER BY u.id ASC";

        $stmt = $this->db->query($sql);
        $rows = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        return array_map(fn (array $row): array => self::toPublicArray($row), $rows);
    }

    public function findPublicById(int $id): ?array
    {
        $sql = "SELECT
                    u.id,
                    u.name,
                    u.username,
                    u.email,
                    u.role,
                    u.is_active,
                    u.created_by,
                    c.name AS created_by_name,
                    u.created_at,
                    u.updated_at
                FROM `{$this->table}` u
                LEFT JOIN `{$this->table}` c ON c.id = u.created_by
                WHERE u.id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? self::toPublicArray($row) : null;
    }

    public function createAndFetch(array $data): ?array
    {
        if (!$this->create($data)) {
            return null;
        }

        $id = (int) $this->db->lastInsertId();
        return $id > 0 ? $this->findPublicById($id) : null;
    }

    public function countActiveAdmins(): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM `{$this->table}` WHERE role = :role AND is_active = 1"
        );
        $stmt->execute(['role' => Roles::FLEET_ADMIN]);
        return (int) $stmt->fetchColumn();
    }

    public static function toPublicArray(array $user): array
    {
        unset($user['password']);

        $role = (string) ($user['role'] ?? Roles::CASHIER);

        return [
            'id'              => (int) ($user['id'] ?? 0),
            'name'            => trim((string) ($user['name'] ?? '')),
            'username'        => (string) ($user['username'] ?? ''),
            'email'           => (string) ($user['email'] ?? ''),
            'role'            => $role,
            'role_label'      => Roles::label($role),
            'is_active'       => (bool) ((int) ($user['is_active'] ?? 1)),
            'created_by'      => isset($user['created_by']) ? (int) $user['created_by'] : null,
            'created_by_name' => $user['created_by_name'] ?? null,
            'created_at'      => $user['created_at'] ?? null,
            'updated_at'      => $user['updated_at'] ?? null,
        ];
    }
}
