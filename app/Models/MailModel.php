<?php

namespace App\Models;

use Core\Database;
use PDO;
use PDOException;

/**
 * Server-side internal email client model (`internal_emails` table).
 * Delivers battle invitations from Admin to Guest and general in-app messages
 * without opening any external OS email client.
 */
class MailModel
{
    private static bool $tableChecked = false;
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
        if (!self::$tableChecked) {
            $this->ensureTableExists();
            self::$tableChecked = true;
        }
    }

    private function ensureTableExists(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS internal_emails (
                id INT PRIMARY KEY AUTO_INCREMENT,
                sender_user_id INT NULL,
                sender_name VARCHAR(120) NOT NULL DEFAULT '',
                sender_email VARCHAR(255) NOT NULL DEFAULT '',
                recipient_user_id INT NULL,
                recipient_email VARCHAR(255) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                body TEXT NOT NULL,
                type ENUM('battle_invite','system','general') NOT NULL DEFAULT 'battle_invite',
                battle_id INT NULL,
                invite_token VARCHAR(64) NULL,
                invite_status ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                deleted_by_sender TINYINT(1) NOT NULL DEFAULT 0,
                deleted_by_recipient TINYINT(1) NOT NULL DEFAULT 0,
                smtp_status VARCHAR(20) NOT NULL DEFAULT 'not_configured',
                smtp_error TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                read_at TIMESTAMP NULL DEFAULT NULL,
                INDEX idx_recipient_email (recipient_email),
                INDEX idx_sender_email (sender_email),
                INDEX idx_battle_id (battle_id),
                INDEX idx_invite_token (invite_token),
                INDEX idx_is_read (is_read)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Idempotent migration for pre-existing internal_emails tables (no SHOW COLUMNS)
        try {
            $this->pdo->query("SELECT smtp_status, smtp_error, reply_token, challenge_id FROM internal_emails LIMIT 1");
        } catch (PDOException $e) {
            try {
                $this->pdo->exec("
                    ALTER TABLE internal_emails
                        ADD COLUMN IF NOT EXISTS smtp_status VARCHAR(20) NOT NULL DEFAULT 'not_configured',
                        ADD COLUMN IF NOT EXISTS smtp_error TEXT NULL,
                        ADD COLUMN IF NOT EXISTS reply_token VARCHAR(64) NULL,
                        ADD COLUMN IF NOT EXISTS challenge_id INT NULL,
                        ADD INDEX IF NOT EXISTS idx_reply_token (reply_token)
                ");
            } catch (PDOException $e2) {
                error_log('MailModel::ensureTableExists migration error: ' . $e2->getMessage());
            }
        }
    }

    /**
     * Send an internal email stored on the server.
     */
    public function send(array $data): int
    {
        $recipientEmail = strtolower(trim((string) ($data['recipient_email'] ?? '')));
        $senderEmail = strtolower(trim((string) ($data['sender_email'] ?? '')));
        $recipientUserId = isset($data['recipient_user_id']) ? (int) $data['recipient_user_id'] : null;

        // Try to resolve recipient_user_id if not provided
        if ($recipientUserId === null && $recipientEmail !== '') {
            $recipientUserId = $this->resolveUserIdByEmail($recipientEmail);
        }

        $replyToken = !empty($data['reply_token']) ? (string) $data['reply_token'] : bin2hex(random_bytes(12));

        $stmt = $this->pdo->prepare("
            INSERT INTO internal_emails (
                sender_user_id, sender_name, sender_email,
                recipient_user_id, recipient_email,
                subject, body, type, battle_id, challenge_id, invite_token, reply_token, invite_status, is_read
            ) VALUES (
                :sender_uid, :sender_name, :sender_email,
                :recip_uid, :recip_email,
                :subject, :body, :type, :battle_id, :challenge_id, :invite_token, :reply_token, :invite_status, 0
            )
        ");

        $stmt->execute([
            ':sender_uid'    => isset($data['sender_user_id']) ? (int) $data['sender_user_id'] : null,
            ':sender_name'   => trim((string) ($data['sender_name'] ?? 'Allenatore')),
            ':sender_email'  => $senderEmail,
            ':recip_uid'     => $recipientUserId,
            ':recip_email'   => $recipientEmail,
            ':subject'       => trim((string) ($data['subject'] ?? 'Messaggio PokéMail')),
            ':body'          => trim((string) ($data['body'] ?? '')),
            ':type'          => in_array(($data['type'] ?? 'general'), ['battle_invite', 'system', 'general'], true) ? $data['type'] : 'general',
            ':battle_id'     => !empty($data['battle_id']) ? (int) $data['battle_id'] : null,
            ':challenge_id'  => !empty($data['challenge_id']) ? (int) $data['challenge_id'] : null,
            ':invite_token'  => !empty($data['invite_token']) ? (string) $data['invite_token'] : null,
            ':reply_token'   => $replyToken,
            ':invite_status' => in_array(($data['invite_status'] ?? 'pending'), ['pending', 'accepted', 'declined'], true) ? $data['invite_status'] : 'pending',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Save internal email in MySQL AND attempt real SMTP delivery if configured.
     *
     * @return array{mail_id: int, reply_token: string, smtp: array{ok: bool, status: string, error: string}}
     */
    public function sendWithSmtp(array $data): array
    {
        if (empty($data['reply_token'])) {
            $data['reply_token'] = bin2hex(random_bytes(12));
        }
        $replyToken = (string) $data['reply_token'];
        $mailId = $this->send($data);

        require_once __DIR__ . '/../SmtpMailer.php';
        $mailer = new \App\SmtpMailer();

        $recipientEmail = strtolower(trim((string) ($data['recipient_email'] ?? '')));
        $senderName = trim((string) ($data['sender_name'] ?? 'Allenatore'));
        $senderEmail = strtolower(trim((string) ($data['sender_email'] ?? '')));
        $subject = trim((string) ($data['subject'] ?? 'Messaggio PokéMail'));
        $body = trim((string) ($data['body'] ?? ''));

        $baseUrl = function_exists('getServerPublicBaseUrl')
            ? \getServerPublicBaseUrl()
            : ('http://' . (function_exists('getServerPublicHost') ? \getServerPublicHost() : '192.168.137.1'));

        $ctaUrl = null;
        $ctaLabel = null;
        $replyUrl = "{$baseUrl}/pokemon/public/?url=mail/reply&token=" . urlencode($replyToken);
        $declineUrl = null;

        if (!empty($data['challenge_id']) && !empty($data['invite_token'])) {
            $ctaUrl = "{$baseUrl}/pokemon/public/?url=challenges/join&token=" . urlencode((string) $data['invite_token']);
            $ctaLabel = '🎯 Accetta e Apri la Challenge';
            $declineUrl = $replyUrl . '&action=decline';
        } elseif (!empty($data['battle_id']) && !empty($data['invite_token'])) {
            $ctaUrl = "{$baseUrl}/pokemon/public/?url=battle/join&token=" . urlencode((string) $data['invite_token']);
            $ctaLabel = '⚔️ Accetta Invito e Scegli Pokémon';
            $declineUrl = $replyUrl . '&action=decline';
        } elseif (!empty($data['battle_id'])) {
            $ctaUrl = "{$baseUrl}/pokemon/public/?url=battle/play&id=" . (int) $data['battle_id'];
            $ctaLabel = '⚔️ Apri Battaglia nell\'Arena';
        } else {
            $ctaUrl = "{$baseUrl}/pokemon/public/?url=mail";
            $ctaLabel = '📧 Apri la tua PokéMail';
        }

        $plainWithLink = $body
            . "\n\n---\n"
            . "{$ctaLabel}:\n{$ctaUrl}\n\n"
            . "Rispondi direttamente all'invito:\n{$replyUrl}";

        $html = \App\SmtpMailer::buildBattleHtml(
            $subject,
            $body,
            $senderName,
            $ctaUrl,
            $ctaLabel,
            !empty($data['pokemon_id']) ? (int) $data['pokemon_id'] : null,
            !empty($data['pokemon_name']) ? (string) $data['pokemon_name'] : null,
            $replyUrl,
            $declineUrl
        );

        $smtpResult = $mailer->send(
            $recipientEmail,
            $subject,
            $plainWithLink,
            $html,
            $senderEmail ?: null,
            $senderName ?: null
        );

        $this->updateSmtpDelivery($mailId, (string) $smtpResult['status'], (string) $smtpResult['error']);

        return [
            'mail_id'     => $mailId,
            'reply_token' => $replyToken,
            'smtp'        => $smtpResult,
        ];
    }

    /**
     * Find an internal email by its unique reply token (for zero-login reply from email on any device).
     */
    public function getByReplyToken(string $replyToken): ?array
    {
        $replyToken = trim($replyToken);
        if ($replyToken === '') {
            return null;
        }
        $stmt = $this->pdo->prepare("
            SELECT m.*,
                   b.status AS battle_status,
                   b.pokemon_challenger_id,
                   b.pokemon_challenged_id,
                   b.admin_name AS battle_admin_name,
                   b.guest_name AS battle_guest_name,
                   p1.nome AS p1_nome,
                   p1.tipo_primario AS p1_tipo
            FROM internal_emails m
            LEFT JOIN battles b ON m.battle_id = b.id
            LEFT JOIN pokemons p1 ON b.pokemon_challenger_id = p1.id
            WHERE m.reply_token = :tok
            LIMIT 1
        ");
        $stmt->execute([':tok' => $replyToken]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Mark invite status on a specific email by ID.
     */
    public function updateInviteStatusById(int $mailId, string $status): void
    {
        if (!in_array($status, ['pending', 'accepted', 'declined'], true)) {
            return;
        }
        $stmt = $this->pdo->prepare("UPDATE internal_emails SET invite_status = :st, is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE id = :id");
        $stmt->execute([':st' => $status, ':id' => $mailId]);
    }

    public function updateSmtpDelivery(int $mailId, string $status, string $error = ''): void
    {
        try {
            $stmt = $this->pdo->prepare("UPDATE internal_emails SET smtp_status = :st, smtp_error = :err WHERE id = :id");
            $stmt->execute([
                ':st'  => substr($status, 0, 20),
                ':err' => $error !== '' ? substr($error, 0, 1000) : null,
                ':id'  => $mailId,
            ]);
        } catch (PDOException $e) {
            error_log('MailModel::updateSmtpDelivery error: ' . $e->getMessage());
        }
    }

    /**
     * Get inbox messages for a user (matched by recipient_email OR recipient_user_id).
     */
    public function getInbox(string $email, int $userId = 0, int $limit = 50): array
    {
        $email = strtolower(trim($email));
        $stmt = $this->pdo->prepare("
            SELECT m.*,
                   b.status AS battle_status,
                   b.pokemon_challenger_id,
                   b.pokemon_challenged_id,
                   b.admin_name AS battle_admin_name,
                   b.guest_name AS battle_guest_name,
                   p1.nome AS p1_nome,
                   p1.tipo_primario AS p1_tipo
            FROM internal_emails m
            LEFT JOIN battles b ON m.battle_id = b.id
            LEFT JOIN pokemons p1 ON b.pokemon_challenger_id = p1.id
            WHERE m.deleted_by_recipient = 0
              AND (LOWER(m.recipient_email) = :email OR (:uid > 0 AND m.recipient_user_id = :uid2))
            ORDER BY m.created_at DESC, m.id DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':uid2', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get sent messages for a user (matched by sender_email OR sender_user_id).
     */
    public function getSent(string $email, int $userId = 0, int $limit = 50): array
    {
        $email = strtolower(trim($email));
        $stmt = $this->pdo->prepare("
            SELECT m.*,
                   b.status AS battle_status,
                   b.pokemon_challenger_id,
                   b.pokemon_challenged_id,
                   b.admin_name AS battle_admin_name,
                   b.guest_name AS battle_guest_name,
                   p1.nome AS p1_nome,
                   p1.tipo_primario AS p1_tipo
            FROM internal_emails m
            LEFT JOIN battles b ON m.battle_id = b.id
            LEFT JOIN pokemons p1 ON b.pokemon_challenger_id = p1.id
            WHERE m.deleted_by_sender = 0
              AND (LOWER(m.sender_email) = :email OR (:uid > 0 AND m.sender_user_id = :uid2))
            ORDER BY m.created_at DESC, m.id DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':uid2', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Fetch a single message by ID, enriched with battle info.
     */
    public function getById(int $mailId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT m.*,
                   b.status AS battle_status,
                   b.pokemon_challenger_id,
                   b.pokemon_challenged_id,
                   b.admin_name AS battle_admin_name,
                   b.guest_name AS battle_guest_name,
                   p1.nome AS p1_nome,
                   p1.tipo_primario AS p1_tipo
            FROM internal_emails m
            LEFT JOIN battles b ON m.battle_id = b.id
            LEFT JOIN pokemons p1 ON b.pokemon_challenger_id = p1.id
            WHERE m.id = :id
        ");
        $stmt->execute([':id' => $mailId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Count unread inbox emails for a user.
     */
    public function countUnread(string $email, int $userId = 0): int
    {
        try {
            $email = strtolower(trim($email));
            $stmt = $this->pdo->prepare("
                SELECT COUNT(*)
                FROM internal_emails
                WHERE deleted_by_recipient = 0
                  AND is_read = 0
                  AND (LOWER(recipient_email) = :email OR (:uid > 0 AND recipient_user_id = :uid2))
            ");
            $stmt->execute([
                ':email' => $email,
                ':uid'   => $userId,
                ':uid2'  => $userId,
            ]);

            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('MailModel::countUnread error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Mark an email as read.
     */
    public function markRead(int $mailId): void
    {
        $stmt = $this->pdo->prepare("UPDATE internal_emails SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE id = :id");
        $stmt->execute([':id' => $mailId]);
    }

    /**
     * Update invite status for all invite emails matching a battle ID or token.
     */
    public function updateInviteStatusByBattle(int $battleId, string $status): void
    {
        if (!in_array($status, ['pending', 'accepted', 'declined'], true)) {
            return;
        }
        $stmt = $this->pdo->prepare("
            UPDATE internal_emails
            SET invite_status = :status, is_read = 1, read_at = COALESCE(read_at, NOW())
            WHERE battle_id = :bid AND type = 'battle_invite'
        ");
        $stmt->execute([':status' => $status, ':bid' => $battleId]);
    }

    /**
     * Soft-delete an email from either the recipient's inbox or the sender's sent folder.
     */
    public function deleteForUser(int $mailId, string $email, int $userId = 0): bool
    {
        $mail = $this->getById($mailId);
        if (!$mail) {
            return false;
        }
        $email = strtolower(trim($email));
        $isRecipient = (strtolower($mail['recipient_email']) === $email) || ($userId > 0 && (int) $mail['recipient_user_id'] === $userId);
        $isSender = (strtolower($mail['sender_email']) === $email) || ($userId > 0 && (int) $mail['sender_user_id'] === $userId);

        if (!$isRecipient && !$isSender) {
            return false;
        }

        if ($isRecipient && $isSender) {
            $stmt = $this->pdo->prepare("UPDATE internal_emails SET deleted_by_recipient = 1, deleted_by_sender = 1 WHERE id = :id");
        } elseif ($isRecipient) {
            $stmt = $this->pdo->prepare("UPDATE internal_emails SET deleted_by_recipient = 1 WHERE id = :id");
        } else {
            $stmt = $this->pdo->prepare("UPDATE internal_emails SET deleted_by_sender = 1 WHERE id = :id");
        }

        return $stmt->execute([':id' => $mailId]);
    }

    /**
     * List all known user emails (MySQL users table + JSON storage) for recipient autocomplete.
     */
    public function getKnownContacts(string $excludeEmail = ''): array
    {
        $excludeEmail = strtolower(trim($excludeEmail));
        $contacts = [];

        try {
            $stmt = $this->pdo->query("SELECT id, email, name, cognome FROM users ORDER BY name ASC");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
                $em = strtolower(trim((string) ($u['email'] ?? '')));
                if ($em !== '' && $em !== $excludeEmail) {
                    $fullName = trim(($u['name'] ?? '') . ' ' . ($u['cognome'] ?? ''));
                    $contacts[$em] = [
                        'id'    => (int) $u['id'],
                        'email' => $em,
                        'name'  => $fullName ?: $em,
                    ];
                }
            }
        } catch (PDOException $e) {
            // fallback to JSON users below
        }

        if (function_exists('getAllUsersData')) {
            foreach (\getAllUsersData() as $u) {
                $em = strtolower(trim((string) ($u['email'] ?? '')));
                if ($em !== '' && $em !== $excludeEmail && !isset($contacts[$em])) {
                    $fullName = trim(($u['name'] ?? '') . ' ' . ($u['cognome'] ?? ''));
                    $contacts[$em] = [
                        'id'    => (int) ($u['id'] ?? 0),
                        'email' => $em,
                        'name'  => $fullName ?: $em,
                    ];
                }
            }
        }

        return array_values($contacts);
    }

    private function resolveUserIdByEmail(string $email): ?int
    {
        try {
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE LOWER(email) = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $id = $stmt->fetchColumn();
            if ($id !== false) {
                return (int) $id;
            }
        } catch (PDOException $e) {
            // ignore
        }

        if (function_exists('getAllUsersData')) {
            foreach (\getAllUsersData() as $u) {
                if (strtolower(trim((string) ($u['email'] ?? ''))) === $email) {
                    return (int) ($u['id'] ?? 0) ?: null;
                }
            }
        }

        return null;
    }
}
