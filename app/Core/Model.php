<?php

namespace App\Core;

use PDO;

abstract class Model
{
    public function __construct(protected PDO $db) {}
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];

    public function create(array $data): bool
    {
        unset($data[$this->primaryKey]);
        $data = $this->filterFillable($data);

        if (empty($data)) {
            return false;
        }

        $keys = array_keys($data);
        $set = [];

        foreach ($keys as $key) {
            $set[] = "`{$key}` = :{$key}";
        }

        $stmt = $this->db->prepare("INSERT INTO `{$this->table}` SET " . implode(', ', $set));
        return $stmt->execute($data);
    }

    public function getAll(): array
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}`");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int|string $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function update(int|string $id, array $data): bool
    {
        unset($data[$this->primaryKey]);
        $data = $this->filterFillable($data);

        if (empty($data)) {
            return false;
        }

        $keys = array_keys($data);
        $set = [];

        foreach ($keys as $key) {
            $set[] = "`{$key}` = :{$key}";
        }

        $stmt = $this->db->prepare("UPDATE `{$this->table}` SET " . implode(', ', $set) . " WHERE `{$this->primaryKey}` = :id");
        return $stmt->execute([...$data, 'id' => $id]);
    }

    public function destroy(int|string $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id");
        return $stmt->execute(['id' => $id]);
    }

    protected function filterFillable(array $data): array
    {
        if ($this->fillable === []) {
            return [];
        }

        $allowed = array_flip($this->fillable);
        return array_intersect_key($data, $allowed);
    }
}
