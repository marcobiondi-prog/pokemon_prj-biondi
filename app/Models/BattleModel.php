<?php

namespace App\Models;

use Core\Database;
use PDO;
use PDOException;

/**
 * Model for handling Pokémon battles (CPU & Server Admin/Guest multiplayer)
 * and querying the pokemons table.
 * Automatically creates/migrates `pokemons` and `battles` tables.
 */
class BattleModel
{
    private static bool $schemaChecked = false;
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
        if (!self::$schemaChecked) {
            $this->ensureTablesExist();
            self::$schemaChecked = true;
        }
    }

    /**
     * Ensure `pokemons` (with seed data) and `battles` tables exist and have
     * all server-side Admin/Guest & live state columns.
     */
    private function ensureTablesExist(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS pokemons (
                id INT PRIMARY KEY AUTO_INCREMENT,
                nome VARCHAR(100) NOT NULL UNIQUE,
                tipo_primario VARCHAR(50) NOT NULL,
                tipo_secondario VARCHAR(50),
                hp INT NOT NULL,
                attacco INT NOT NULL,
                difesa INT NOT NULL,
                sp_attacco INT NOT NULL,
                sp_difesa INT NOT NULL,
                velocita INT NOT NULL,
                descrizionr TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $count = (int) $this->pdo->query("SELECT COUNT(*) FROM pokemons")->fetchColumn();
        if ($count === 0) {
            $this->pdo->exec("
                INSERT IGNORE INTO pokemons (id, nome, tipo_primario, tipo_secondario, hp, attacco, difesa, sp_attacco, sp_difesa, velocita, descrizionr) VALUES
                    (1, 'Bulbasaur', 'Erba', 'Veleno', 45, 49, 49, 65, 65, 45, 'Pokémon seme. Ha un bulbo sulla schiena.'),
                    (2, 'Ivysaur', 'Erba', 'Veleno', 60, 62, 63, 80, 80, 60, 'Pokémon germoglio. Il bulbo è cresciuto.'),
                    (3, 'Venusaur', 'Erba', 'Veleno', 80, 82, 83, 100, 100, 80, 'Pokémon fiore. Ha un fiore sbocciato sulla schiena.'),
                    (4, 'Charmander', 'Fuoco', NULL, 39, 52, 43, 60, 50, 65, 'Pokémon lucertola. Ha una fiamma sulla coda.'),
                    (5, 'Charmeleon', 'Fuoco', NULL, 58, 64, 58, 80, 65, 80, 'Pokémon fuoco. Più grande e più potente.'),
                    (6, 'Charizard', 'Fuoco', 'Volante', 78, 84, 78, 109, 85, 100, 'Pokémon fuoco. Può volare e sputare fuoco.'),
                    (7, 'Squirtle', 'Acqua', NULL, 44, 48, 65, 50, 64, 43, 'Pokémon tartaruga. Ha un guscio sulla schiena.'),
                    (8, 'Wartortle', 'Acqua', NULL, 59, 63, 80, 65, 80, 58, 'Pokémon tartaruga. Più grande e più forte.'),
                    (9, 'Blastoise', 'Acqua', NULL, 79, 83, 100, 85, 105, 78, 'Pokémon tartaruga. Ha cannoni d''acqua sul guscio.'),
                    (10, 'Caterpie', 'Insetto', NULL, 45, 52, 43, 60, 50, 65, 'Pokémon bruco. Si muove lentamente.')
            ");
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS battles (
                id INT PRIMARY KEY AUTO_INCREMENT,
                challenger_id INT NOT NULL,
                challenged_id INT NOT NULL DEFAULT 0,
                pokemon_challenger_id INT,
                pokemon_challenged_id INT,
                turn INT DEFAULT 1,
                status ENUM('pending','waiting','ongoing','completed') DEFAULT 'ongoing',
                mode VARCHAR(20) NOT NULL DEFAULT 'cpu',
                difficulty VARCHAR(20) NOT NULL DEFAULT 'normal',
                admin_user_id INT NOT NULL DEFAULT 0,
                admin_email VARCHAR(255) DEFAULT '',
                admin_name VARCHAR(120) DEFAULT '',
                guest_user_id INT NULL DEFAULT NULL,
                guest_email VARCHAR(255) DEFAULT '',
                guest_name VARCHAR(120) DEFAULT '',
                invite_token VARCHAR(64) DEFAULT NULL,
                state_json LONGTEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_status (status),
                INDEX idx_invite_token (invite_token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->migrateBattlesColumns();
    }

    /**
     * Add Admin/Guest multiplayer columns to pre-existing `battles` tables safely.
     * Uses `ADD COLUMN IF NOT EXISTS` (avoiding `SHOW COLUMNS` which triggers a known
     * MariaDB 10.4 Windows `get_column_grant` crash).
     */
    private function migrateBattlesColumns(): void
    {
        try {
            // Fast probe: if state_json already exists, skip ALTER TABLE completely
            $this->pdo->query("SELECT mode, admin_user_id, guest_email, invite_token, state_json FROM battles LIMIT 1");
            return;
        } catch (PDOException $e) {
            // Missing one or more columns -> apply idempotent migration below
        }

        try {
            $this->pdo->exec("
                ALTER TABLE battles
                    MODIFY COLUMN status ENUM('pending','waiting','ongoing','completed') DEFAULT 'ongoing',
                    ADD COLUMN IF NOT EXISTS mode VARCHAR(20) NOT NULL DEFAULT 'cpu',
                    ADD COLUMN IF NOT EXISTS difficulty VARCHAR(20) NOT NULL DEFAULT 'normal',
                    ADD COLUMN IF NOT EXISTS admin_user_id INT NOT NULL DEFAULT 0,
                    ADD COLUMN IF NOT EXISTS admin_email VARCHAR(255) DEFAULT '',
                    ADD COLUMN IF NOT EXISTS admin_name VARCHAR(120) DEFAULT '',
                    ADD COLUMN IF NOT EXISTS guest_user_id INT NULL DEFAULT NULL,
                    ADD COLUMN IF NOT EXISTS guest_email VARCHAR(255) DEFAULT '',
                    ADD COLUMN IF NOT EXISTS guest_name VARCHAR(120) DEFAULT '',
                    ADD COLUMN IF NOT EXISTS invite_token VARCHAR(64) DEFAULT NULL,
                    ADD COLUMN IF NOT EXISTS state_json LONGTEXT DEFAULT NULL,
                    ADD INDEX IF NOT EXISTS idx_invite_token (invite_token)
            ");
        } catch (PDOException $e) {
            error_log('BattleModel::migrateBattlesColumns error: ' . $e->getMessage());
        }
    }

    /**
     * Create a new battle record (CPU or Remote Admin/Guest server battle).
     */
    public function createBattle(
        int $challengerId,
        int $challengedId,
        int $pokemonChallengerId,
        int $pokemonChallengedId,
        array $meta = []
    ): int {
        $mode = ($meta['mode'] ?? 'cpu') === 'remote' ? 'remote' : 'cpu';
        $difficulty = ($meta['difficulty'] ?? 'normal') === 'expert' ? 'expert' : 'normal';
        $status = $meta['status'] ?? ($mode === 'remote' ? 'waiting' : 'ongoing');
        $adminEmail = strtolower(trim((string) ($meta['admin_email'] ?? '')));
        $adminName = trim((string) ($meta['admin_name'] ?? 'Admin'));
        $guestEmail = strtolower(trim((string) ($meta['guest_email'] ?? '')));
        $inviteToken = !empty($meta['invite_token']) ? (string) $meta['invite_token'] : null;
        $stateJson = isset($meta['state']) ? json_encode($meta['state'], JSON_UNESCAPED_UNICODE) : null;

        $stmt = $this->pdo->prepare("
            INSERT INTO battles (
                challenger_id, challenged_id, pokemon_challenger_id, pokemon_challenged_id,
                turn, status, mode, difficulty,
                admin_user_id, admin_email, admin_name,
                guest_user_id, guest_email, guest_name,
                invite_token, state_json
            ) VALUES (
                :c1, :c2, :p1, :p2,
                1, :status, :mode, :diff,
                :admin_uid, :admin_email, :admin_name,
                NULL, :guest_email, '',
                :token, :state_json
            )
        ");

        $stmt->execute([
            ':c1'          => $challengerId,
            ':c2'          => $challengedId,
            ':p1'          => $pokemonChallengerId,
            ':p2'          => $pokemonChallengedId,
            ':status'      => $status,
            ':mode'        => $mode,
            ':diff'        => $difficulty,
            ':admin_uid'   => $challengerId,
            ':admin_email' => $adminEmail,
            ':admin_name'  => $adminName,
            ':guest_email' => $guestEmail,
            ':token'       => $inviteToken,
            ':state_json'  => $stateJson,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Retrieve a battle by its ID.
     */
    public function getBattle(int $battleId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM battles WHERE id = :id");
        $stmt->execute([':id' => $battleId]);
        $battle = $stmt->fetch(PDO::FETCH_ASSOC);

        return $battle ?: null;
    }

    /**
     * Retrieve a remote battle by its invite token.
     */
    public function getBattleByToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }
        $stmt = $this->pdo->prepare("SELECT * FROM battles WHERE invite_token = :token LIMIT 1");
        $stmt->execute([':token' => $token]);
        $battle = $stmt->fetch(PDO::FETCH_ASSOC);

        return $battle ?: null;
    }

    /**
     * Decode server-persisted battle state JSON.
     */
    public function decodeState(array $battle): ?array
    {
        if (empty($battle['state_json'])) {
            return null;
        }
        $decoded = json_decode((string) $battle['state_json'], true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Accept a Guest invitation: lock in the Guest trainer, Guest Pokémon, initial HP/energy state,
     * and transition the battle to `ongoing`.
     */
    public function acceptGuestInvite(
        int $battleId,
        int $guestUserId,
        string $guestName,
        string $guestEmail,
        int $pokemonChallengedId,
        array $initialState
    ): bool {
        $stmt = $this->pdo->prepare("
            UPDATE battles
            SET challenged_id = :g_uid,
                guest_user_id = :g_uid2,
                guest_name = :g_name,
                guest_email = CASE WHEN :g_email <> '' THEN :g_email2 ELSE guest_email END,
                pokemon_challenged_id = :p2,
                status = 'ongoing',
                turn = 1,
                state_json = :state_json
            WHERE id = :id
        ");

        $cleanEmail = strtolower(trim($guestEmail));

        return $stmt->execute([
            ':g_uid'      => $guestUserId,
            ':g_uid2'     => $guestUserId > 0 ? $guestUserId : null,
            ':g_name'     => trim($guestName) ?: 'Guest',
            ':g_email'    => $cleanEmail,
            ':g_email2'   => $cleanEmail,
            ':p2'         => $pokemonChallengedId,
            ':state_json' => json_encode($initialState, JSON_UNESCAPED_UNICODE),
            ':id'         => $battleId,
        ]);
    }

    /**
     * Update guest email on a waiting battle when Admin resends an invite to another address.
     */
    public function updateGuestEmail(int $battleId, string $guestEmail): void
    {
        $stmt = $this->pdo->prepare("UPDATE battles SET guest_email = :email WHERE id = :id");
        $stmt->execute([
            ':email' => strtolower(trim($guestEmail)),
            ':id'    => $battleId,
        ]);
    }

    /**
     * Update turn, status, and full serialized state on the server.
     */
    public function updateBattleState(int $battleId, int $turn, string $status, array $state): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE battles SET turn = :turn, status = :status, state_json = :state_json WHERE id = :id"
        );
        $stmt->execute([
            ':turn'       => $turn,
            ':status'     => $status,
            ':state_json' => json_encode($state, JSON_UNESCAPED_UNICODE),
            ':id'         => $battleId,
        ]);
    }

    /**
     * Update the turn and status of a battle.
     */
    public function updateTurn(int $battleId, int $turn, string $status = 'ongoing'): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE battles SET turn = :turn, status = :status WHERE id = :id"
        );
        $stmt->execute([
            ':turn'   => $turn,
            ':status' => $status,
            ':id'     => $battleId,
        ]);
    }

    /**
     * Mark a battle as completed and store winner/loser Pokémon IDs and final server state.
     */
    public function completeBattle(int $battleId, int $winnerPokemonId, int $loserPokemonId, ?array $state = null): void
    {
        if ($state !== null) {
            $stmt = $this->pdo->prepare(
                "UPDATE battles SET status = 'completed', pokemon_challenger_id = :winner, pokemon_challenged_id = :loser, state_json = :state_json WHERE id = :id"
            );
            $stmt->execute([
                ':winner'     => $winnerPokemonId,
                ':loser'      => $loserPokemonId,
                ':state_json' => json_encode($state, JSON_UNESCAPED_UNICODE),
                ':id'         => $battleId,
            ]);
            return;
        }

        $stmt = $this->pdo->prepare(
            "UPDATE battles SET status = 'completed', pokemon_challenger_id = :winner, pokemon_challenged_id = :loser WHERE id = :id"
        );
        $stmt->execute([
            ':winner' => $winnerPokemonId,
            ':loser'  => $loserPokemonId,
            ':id'     => $battleId,
        ]);
    }

    /**
     * Retrieve all Pokémon from the database (with fallback to static helper).
     */
    public function getAllPokemons(): array
    {
        try {
            $stmt = $this->pdo->query("SELECT * FROM pokemons ORDER BY id ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($rows)) {
                return $rows;
            }
        } catch (PDOException $e) {
            error_log('BattleModel::getAllPokemons error: ' . $e->getMessage());
        }

        return function_exists('getAllPokemons') ? \getAllPokemons() : [];
    }

    /**
     * Retrieve recent battles involving a user (as Admin/challenger or Guest/challenged, by ID or email).
     */
    public function getBattlesByUser(int $userId, int $limit = 10, string $userEmail = ''): array
    {
        try {
            $cleanEmail = strtolower(trim($userEmail));
            $stmt = $this->pdo->prepare("
                SELECT b.*,
                       p1.nome AS p1_nome, p1.tipo_primario AS p1_tipo,
                       p2.nome AS p2_nome, p2.tipo_primario AS p2_tipo
                FROM battles b
                LEFT JOIN pokemons p1 ON b.pokemon_challenger_id = p1.id
                LEFT JOIN pokemons p2 ON b.pokemon_challenged_id = p2.id
                WHERE b.challenger_id = :u1
                   OR b.challenged_id = :u2
                   OR b.admin_user_id = :u3
                   OR b.guest_user_id = :u4
                   OR (:e1 <> '' AND LOWER(b.guest_email) = :e2)
                   OR (:e3 <> '' AND LOWER(b.admin_email) = :e4)
                ORDER BY b.updated_at DESC, b.id DESC
                LIMIT :lim
            ");
            $stmt->bindValue(':u1', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':u2', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':u3', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':u4', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':e1', $cleanEmail);
            $stmt->bindValue(':e2', $cleanEmail);
            $stmt->bindValue(':e3', $cleanEmail);
            $stmt->bindValue(':e4', $cleanEmail);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('BattleModel::getBattlesByUser error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retrieve a single Pokémon by ID from the database (auto-fetching from worldwide PokéAPI if not yet cached).
     */
    public function getPokemonById(int $pokemonId): ?array
    {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM pokemons WHERE id = :id");
            $stmt->execute([':id' => $pokemonId]);
            $pokemon = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($pokemon) {
                return $pokemon;
            }
        } catch (PDOException $e) {
            error_log('BattleModel::getPokemonById error: ' . $e->getMessage());
        }

        // Fetch from worldwide PokéAPI database and cache into local pokemons table
        require_once __DIR__ . '/../PokeApiService.php';
        $apiPokemon = \App\PokeApiService::getPokemonByIdOrName($pokemonId);
        if ($apiPokemon) {
            try {
                $ins = $this->pdo->prepare("
                    INSERT IGNORE INTO pokemons (id, nome, tipo_primario, tipo_secondario, hp, attacco, difesa, sp_attacco, sp_difesa, velocita, descrizionr)
                    VALUES (:id, :nome, :t1, :t2, :hp, :atk, :def, :spa, :spd, :vel, :desc)
                ");
                $ins->execute([
                    ':id'   => (int) $apiPokemon['id'],
                    ':nome' => $apiPokemon['nome'],
                    ':t1'   => $apiPokemon['tipo_primario'],
                    ':t2'   => $apiPokemon['tipo_secondario'],
                    ':hp'   => (int) $apiPokemon['hp'],
                    ':atk'  => (int) $apiPokemon['attacco'],
                    ':def'  => (int) $apiPokemon['difesa'],
                    ':spa'  => (int) $apiPokemon['sp_attacco'],
                    ':spd'  => (int) $apiPokemon['sp_difesa'],
                    ':vel'  => (int) $apiPokemon['velocita'],
                    ':desc' => $apiPokemon['descrizionr'] ?? '',
                ]);
            } catch (PDOException $e) {
                error_log('BattleModel::getPokemonById insert error: ' . $e->getMessage());
            }
            return $apiPokemon;
        }

        return null;
    }

    /**
     * Delete a battle by ID.
     */
    public function deleteBattle(int $battleId): bool
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM battles WHERE id = :id");
            return $stmt->execute([':id' => $battleId]);
        } catch (PDOException $e) {
            error_log('BattleModel::deleteBattle error: ' . $e->getMessage());
            return false;
        }
    }
}
