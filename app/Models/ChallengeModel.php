<?php

namespace App\Models;

use Core\Database;
use PDO;

class ChallengeModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function allForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*,
                    u1.name AS challenger_name, u1.cognome AS challenger_cognome,
                    u2.name AS challenged_name, u2.cognome AS challenged_cognome
             FROM challenges c
             JOIN users u1 ON c.challenger_id = u1.id
             JOIN users u2 ON c.challenged_id = u2.id
             WHERE c.challenger_id = ? OR c.challenged_id = ?
             ORDER BY c.created_at DESC'
        );
        $stmt->execute([$userId, $userId]);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM challenges WHERE id = ?');
        $stmt->execute([$id]);
        $challenge = $stmt->fetch();

        return $challenge ?: null;
    }

    public function create(string $title, string $description, int $challengerId, int $challengedId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO challenges (title, description, challenger_id, challenged_id, status) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$title, $description, $challengerId, $challengedId, 'pending']);

        return (int) $this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE challenges SET status = ? WHERE id = ?');

        return $stmt->execute([$status, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM challenges WHERE id = ?');

        return $stmt->execute([$id]);
    }

    public function isUserInvolved(array $challenge, int $userId): bool
    {
        return (int) $challenge['challenger_id'] === $userId || (int) $challenge['challenged_id'] === $userId;
    }
}
