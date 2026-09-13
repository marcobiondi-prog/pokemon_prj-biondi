<?php

namespace App\Models;

use Core\Database;
use PDO;

class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, email, name, cognome, telefono, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function all(): array
    {
        $stmt = $this->db->query('SELECT id, email, name, cognome, telefono, created_at FROM users ORDER BY name');

        return $stmt->fetchAll();
    }

    public function create(string $email, string $password, string $name, string $cognome, string $telefono = ''): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (email, password, name, cognome, telefono) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$email, password_hash($password, PASSWORD_BCRYPT), $name, $cognome, $telefono]);

        return (int) $this->db->lastInsertId();
    }

    public function verifyCredentials(string $email, string $password): array|false
    {
        $user = $this->findByEmail($email);

        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']);
            return $user;
        }

        return false;
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
            $stmt->execute([$email, $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
        }

        return (bool) $stmt->fetch();
    }

    public function update(int $id, array $fields): bool
    {
        $columns = implode(', ', array_map(fn($col) => "{$col} = ?", array_keys($fields)));
        $values = array_values($fields);
        $values[] = $id;

        $stmt = $this->db->prepare("UPDATE users SET {$columns} WHERE id = ?");

        return $stmt->execute($values);
    }
}
