<?php

namespace App\Models;

use Core\Database;
use PDO;
use PDOException;

/**
 * Model for handling Pokémon battles and querying the pokemons table.
 * Automatically creates/seeds the `pokemons` and `battles` tables if they don't exist yet.
 */
class BattleModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
        $this->ensureTablesExist();
    }

    /**
     * Ensure `pokemons` (with seed data) and `battles` tables exist in the database.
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
                challenged_id INT NOT NULL,
                pokemon_challenger_id INT,
                pokemon_challenged_id INT,
                turn INT DEFAULT 1,
                status ENUM('pending','ongoing','completed') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    /**
     * Create a new battle record.
     */
    public function createBattle(int $challengerId, int $challengedId, int $pokemonChallengerId, int $pokemonChallengedId): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO battles (challenger_id, challenged_id, pokemon_challenger_id, pokemon_challenged_id, turn, status) " .
            "VALUES (:c1, :c2, :p1, :p2, 1, 'ongoing')"
        );
        $stmt->execute([
            ':c1' => $challengerId,
            ':c2' => $challengedId,
            ':p1' => $pokemonChallengerId,
            ':p2' => $pokemonChallengedId,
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
     * Mark a battle as completed and store winner/loser Pokémon IDs.
     */
    public function completeBattle(int $battleId, int $winnerPokemonId, int $loserPokemonId): void
    {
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
     * Retrieve recent battles involving a user, enriched with Pokémon names.
     */
    public function getBattlesByUser(int $userId, int $limit = 10): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT b.*,
                       p1.nome AS p1_nome, p1.tipo_primario AS p1_tipo,
                       p2.nome AS p2_nome, p2.tipo_primario AS p2_tipo
                FROM battles b
                LEFT JOIN pokemons p1 ON b.pokemon_challenger_id = p1.id
                LEFT JOIN pokemons p2 ON b.pokemon_challenged_id = p2.id
                WHERE b.challenger_id = :u1 OR b.challenged_id = :u2
                ORDER BY b.updated_at DESC, b.id DESC
                LIMIT :lim
            ");
            $stmt->bindValue(':u1', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':u2', $userId, PDO::PARAM_INT);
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

