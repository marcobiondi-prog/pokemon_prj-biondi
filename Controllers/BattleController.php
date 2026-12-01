<?php

namespace App\Controllers;

use App\Models\BattleModel;

/**
 * Controller for managing Pokémon battles with:
 * - Physical vs Special moves
 * - Animated GIF effects
 * - Critical hits (scaled by Speed)
 * - Special Energy bar (0-100%, +35% on Physical, -50% on Special)
 */
class BattleController
{
    private const SPECIAL_ENERGY_COST = 50;
    private const PHYSICAL_ENERGY_GAIN = 35;
    private const STARTING_ENERGY = 50;
    private const MAX_ENERGY = 100;

    private BattleModel $battleModel;

    public function __construct()
    {
        $this->battleModel = new BattleModel();
    }

    /** Show form to start a new battle */
    public function create(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $opponents = getOtherUsers((int) $user['id']);
        $pokemons = $this->battleModel->getAllPokemons();

        include __DIR__ . '/../Views/battle_create.php';
    }

    /** Store a new battle in the DB (CPU or Remote Email Invite) */
    public function store(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $challengerId = (int) ($user['id'] ?? 0);
        $mode = ($_POST['mode'] ?? 'cpu') === 'remote' ? 'remote' : 'cpu';
        $difficulty = ($_POST['difficulty'] ?? 'normal') === 'expert' ? 'expert' : 'normal';
        $opponentEmail = trim((string) ($_POST['opponent_email'] ?? ''));
        $challengedId = (int) ($_POST['challenged_id'] ?? 0);
        $pokemonChallengerId = (int) ($_POST['pokemon_challenger_id'] ?? 0);
        $pokemonChallengedId = (int) ($_POST['pokemon_challenged_id'] ?? 0);

        if (!$challengerId || !$pokemonChallengerId) {
            $_SESSION['error'] = 'Seleziona il tuo Pokémon prima di iniziare!';
            header('Location: /pokemon/lan_challenge-/public/?url=battle/create');
            exit;
        }

        // Assicura che il Pokémon scelto esista nel DB (importandolo dal Pokédex Mondiale se necessario)
        $this->battleModel->getPokemonById($pokemonChallengerId);

        if (!$pokemonChallengedId) {
            $epicPool = [3, 6, 9, 25, 94, 130, 149, 150, 248, 384, 445, 448, 658];
            $pool = array_values(array_filter($epicPool, fn($x) => $x !== $pokemonChallengerId));
            $pokemonChallengedId = $pool[array_rand($pool)];
        }
        $this->battleModel->getPokemonById($pokemonChallengedId);

        $battleId = $this->battleModel->createBattle(
            $challengerId,
            $challengedId,
            $pokemonChallengerId,
            $pokemonChallengedId
        );

        $inviteToken = ($mode === 'remote') ? bin2hex(random_bytes(8)) : '';
        $_SESSION['battle_meta'][$battleId] = [
            'mode'           => $mode,
            'difficulty'     => $difficulty,
            'opponent_email' => $opponentEmail,
            'invite_token'   => $inviteToken,
            'status'         => ($mode === 'remote') ? 'waiting' : 'ongoing',
        ];

        unset($_SESSION['battle_state'][$battleId]);

        header('Location: /pokemon/lan_challenge-/public/?url=battle/play&id=' . $battleId . '&intro=1');
        exit;
    }

    /** Display battle arena and execute a physical or special attack when action=attack */
    public function play(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $battleId = (int) ($_GET['id'] ?? 0);

        if ($battleId <= 0) {
            $userBattles = $this->battleModel->getBattlesByUser((int) $user['id'], 10);
            $activeBattle = null;
            foreach ($userBattles as $ub) {
                if (($ub['status'] ?? '') !== 'completed') {
                    $activeBattle = $ub;
                    break;
                }
            }
            if ($activeBattle) {
                header('Location: /pokemon/lan_challenge-/public/?url=battle/play&id=' . (int) $activeBattle['id']);
                exit;
            }
            header('Location: /pokemon/lan_challenge-/public/?url=battle/create');
            exit;
        }

        $battle = $this->battleModel->getBattle($battleId);

        if (!$battle) {
            header('Location: /pokemon/lan_challenge-/public/?url=battle/create');
            exit;
        }

        if ($battle['status'] === 'completed') {
            header('Location: /pokemon/lan_challenge-/public/?url=battle/result&id=' . $battleId);
            exit;
        }

        $p1 = $this->battleModel->getPokemonById((int) $battle['pokemon_challenger_id']);
        $p2 = $this->battleModel->getPokemonById((int) $battle['pokemon_challenged_id']);

        if (!$p1 || !$p2) {
            $_SESSION['error'] = 'Pokémon della battaglia non trovati';
            header('Location: /pokemon/lan_challenge-/public/');
            exit;
        }

        if (!isset($_SESSION['battle_state'][$battleId])) {
            $_SESSION['battle_state'][$battleId] = [
                'p1_max_hp'   => (int) $p1['hp'],
                'p2_max_hp'   => (int) $p2['hp'],
                'p1_hp'       => (int) $p1['hp'],
                'p2_hp'       => (int) $p2['hp'],
                'p1_energy'   => self::STARTING_ENERGY,
                'p2_energy'   => self::STARTING_ENERGY,
                'log'         => [],
                'last_attack' => null,
            ];
        }

        $state = &$_SESSION['battle_state'][$battleId];
        // Ensure energy keys exist for older sessions
        $state['p1_energy'] = $state['p1_energy'] ?? self::STARTING_ENERGY;
        $state['p2_energy'] = $state['p2_energy'] ?? self::STARTING_ENERGY;

        $p1['hp'] = $state['p1_hp'];
        $p2['hp'] = $state['p2_hp'];

        $meta = $_SESSION['battle_meta'][$battleId] ?? [];
        $battle['mode'] = $meta['mode'] ?? 'cpu';
        $battle['difficulty'] = $meta['difficulty'] ?? 'normal';
        $battle['opponent_email'] = $meta['opponent_email'] ?? '';
        $battle['invite_token'] = $meta['invite_token'] ?? '';

        // Execute attack when explicitly requested or when CPU takes its turn
        $act = $_GET['action'] ?? '';
        if ($act === 'attack' || $act === 'cpu_attack') {
            if ($act === 'cpu_attack') {
                $cpuEn = (int) ($state['p2_energy'] ?? 50);
                $prob = (($battle['difficulty'] ?? 'normal') === 'expert') ? 85 : 60;
                $moveType = ($cpuEn >= self::SPECIAL_ENERGY_COST && random_int(1, 100) <= $prob) ? 'special' : 'physical';
            } else {
                $moveType = ($_GET['move_type'] ?? 'physical') === 'special' ? 'special' : 'physical';
            }
            $turn = (int) $battle['turn'];
            $isP1Turn = ($turn % 2 === 1);

            $attacker = $isP1Turn ? $p1 : $p2;
            $defender = $isP1Turn ? $p2 : $p1;
            $energyKey = $isP1Turn ? 'p1_energy' : 'p2_energy';

            // Validate Special Attack energy cost
            if ($moveType === 'special' && $state[$energyKey] < self::SPECIAL_ENERGY_COST) {
                $_SESSION['error'] = "{$attacker['nome']} non ha abbastanza energia ({$state[$energyKey]}% / " . self::SPECIAL_ENERGY_COST . "%). Usa un Attacco Fisico per ricaricare!";
                header('Location: /pokemon/lan_challenge-/public/?url=battle/play&id=' . $battleId);
                exit;
            }

            // Update energy bar
            if ($moveType === 'special') {
                $state[$energyKey] = max(0, $state[$energyKey] - self::SPECIAL_ENERGY_COST);
            } else {
                $state[$energyKey] = min(self::MAX_ENERGY, $state[$energyKey] + self::PHYSICAL_ENERGY_GAIN);
            }

            $moveInfo = $this->getMoveForPokemon($attacker, $moveType);
            [$damage, $effectivenessNote, $isCrit] = $this->calculateDamage($attacker, $defender, $moveType);

            if ($isP1Turn) {
                $state['p2_hp'] = max(0, $state['p2_hp'] - $damage);
                $p2['hp'] = $state['p2_hp'];
                $remainingHp = $p2['hp'];
                $targetSide = 'p2';
            } else {
                $state['p1_hp'] = max(0, $state['p1_hp'] - $damage);
                $p1['hp'] = $state['p1_hp'];
                $remainingHp = $p1['hp'];
                $targetSide = 'p1';
            }

            $categoryLabel = $moveType === 'special' ? 'Speciale' : 'Fisico';
            $critLabel = $isCrit ? ' 💥 COLPO CRITICO!' : '';
            $logEntry = "Turno {$turn}: {$attacker['nome']} usa {$moveInfo['name']} ({$categoryLabel}) su {$defender['nome']} infliggendo {$damage} danni{$critLabel}{$effectivenessNote} (HP rimasti: {$remainingHp}).";
            $state['log'][] = $logEntry;

            $state['last_attack'] = [
                'target'        => $targetSide,
                'attacker_name' => $attacker['nome'],
                'defender_name' => $defender['nome'],
                'move_name'     => $moveInfo['name'],
                'category'      => $categoryLabel,
                'move_type'     => $moveType,
                'damage'        => $damage,
                'is_crit'       => $isCrit,
                'note'          => $effectivenessNote,
                'gif'           => $moveInfo['gif'],
                'turn'          => $turn,
            ];

            $nextTurn = $turn + 1;
            $this->battleModel->updateTurn($battleId, $nextTurn, 'ongoing');
            $battle['turn'] = $nextTurn;

            if ($remainingHp <= 0) {
                $state['log'][] = "{$defender['nome']} è esausto! {$attacker['nome']} vince la battaglia!";
                $this->battleModel->completeBattle($battleId, (int) $attacker['id'], (int) $defender['id']);
                header('Location: /pokemon/lan_challenge-/public/?url=battle/result&id=' . $battleId);
                exit;
            }

            header('Location: /pokemon/lan_challenge-/public/?url=battle/play&id=' . $battleId);
            exit;
        }

        $p1MaxHp = $state['p1_max_hp'];
        $p2MaxHp = $state['p2_max_hp'];
        $p1Energy = $state['p1_energy'];
        $p2Energy = $state['p2_energy'];
        $battleLog = $state['log'];
        $lastAttack = $state['last_attack'] ?? null;
        $state['last_attack'] = null;

        $currentTurn = (int) $battle['turn'];
        $isP1Turn = ($currentTurn % 2 === 1);
        $currentAttacker = $isP1Turn ? $p1 : $p2;
        $currentEnergy = $isP1Turn ? $p1Energy : $p2Energy;
        $canUseSpecial = $currentEnergy >= self::SPECIAL_ENERGY_COST;
        $specialCost = self::SPECIAL_ENERGY_COST;
        $physicalGain = self::PHYSICAL_ENERGY_GAIN;

        $physicalMove = $this->getMoveForPokemon($currentAttacker, 'physical');
        $specialMove = $this->getMoveForPokemon($currentAttacker, 'special');
        $recentBattles = $this->battleModel->getBattlesByUser((int) $user['id'], 5);

        include __DIR__ . '/../Views/battle_play.php';
    }

    /** Show final result of the battle */
    public function result(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $battleId = (int) ($_GET['id'] ?? 0);
        $battle = $this->battleModel->getBattle($battleId);

        if (!$battle) {
            $_SESSION['error'] = 'Battaglia non trovata';
            header('Location: /pokemon/lan_challenge-/public/');
            exit;
        }

        $winnerPokemon = $this->battleModel->getPokemonById((int) $battle['pokemon_challenger_id']);
        $loserPokemon  = $this->battleModel->getPokemonById((int) $battle['pokemon_challenged_id']);
        $battleLog     = $_SESSION['battle_state'][$battleId]['log'] ?? [];
        $lastAttack    = $_SESSION['battle_state'][$battleId]['last_attack'] ?? null;

        include __DIR__ . '/../Views/battle_result.php';
    }

    /**
     * Returns move name, category, and animated GIF URL for a Pokémon's physical or special attack.
     */
    private function getMoveForPokemon(array $pokemon, string $moveType): array
    {
        $tipo = (string) ($pokemon['tipo_primario'] ?? '');

        require_once __DIR__ . '/../app/PokeApiService.php';
        $chosen = \App\PokeApiService::getMoveForType($tipo, $moveType);

        return [
            'name'     => $chosen['name'],
            'category' => $moveType === 'special' ? 'Speciale' : 'Fisico',
            'gif'      => $chosen['gif'],
            'stat'     => (int) ($moveType === 'special' ? ($pokemon['sp_attacco'] ?? 50) : ($pokemon['attacco'] ?? 50)),
        ];
    }

    /**
     * Calculate damage based on Physical (ATK vs DEF) or Special (SP.ATK vs SP.DEF + type effectiveness)
     * plus Speed-scaled critical hit chance (1.5x damage).
     *
     * @return array{0: int, 1: string, 2: bool}
     */
    private function calculateDamage(array $attacker, array $defender, string $moveType): array
    {
        if ($moveType === 'special') {
            $atkStat = (int) ($attacker['sp_attacco'] ?? $attacker['attacco'] ?? 50);
            $defStat = (int) ($defender['sp_difesa'] ?? $defender['difesa'] ?? 50);
            $base = max(6, (int) round(($atkStat * 0.52) - ($defStat * 0.24)));
            $multiplier = $this->getTypeMultiplier(
                (string) ($attacker['tipo_primario'] ?? ''),
                (string) ($defender['tipo_primario'] ?? '')
            );
        } else {
            $atkStat = (int) ($attacker['attacco'] ?? 50);
            $defStat = (int) ($defender['difesa'] ?? 50);
            $base = max(5, (int) round(($atkStat * 0.5) - ($defStat * 0.25)));
            $multiplier = 1.0;
        }

        $speed = (int) ($attacker['velocita'] ?? 50);
        $critChance = min(35, max(12, (int) round(10 + ($speed / 5))));
        $isCrit = random_int(1, 100) <= $critChance;
        $critMultiplier = $isCrit ? 1.5 : 1.0;

        $damage = max(1, (int) round($base * $multiplier * $critMultiplier));
        $note = '';
        if ($multiplier > 1.0) {
            $note = ' — È superefficace!';
        } elseif ($multiplier < 1.0) {
            $note = ' — Non è molto efficace...';
        }

        return [$damage, $note, $isCrit];
    }

    private function getTypeMultiplier(string $atkType, string $defType): float
    {
        $chart = [
            'Fuoco'    => ['Erba' => 1.5, 'Insetto' => 1.5, 'Ghiaccio' => 1.5, 'Acciaio' => 1.5, 'Acqua' => 0.75, 'Fuoco' => 0.75, 'Roccia' => 0.75, 'Drago' => 0.75],
            'Acqua'    => ['Fuoco' => 1.5, 'Terra' => 1.5, 'Roccia' => 1.5, 'Erba' => 0.75, 'Acqua' => 0.75, 'Drago' => 0.75],
            'Erba'     => ['Acqua' => 1.5, 'Terra' => 1.5, 'Roccia' => 1.5, 'Fuoco' => 0.75, 'Insetto' => 0.75, 'Erba' => 0.75, 'Volante' => 0.75, 'Veleno' => 0.75, 'Drago' => 0.75],
            'Elettro'  => ['Acqua' => 1.5, 'Volante' => 1.5, 'Erba' => 0.75, 'Elettro' => 0.75, 'Drago' => 0.75, 'Terra' => 0.5],
            'Ghiaccio' => ['Erba' => 1.5, 'Terra' => 1.5, 'Volante' => 1.5, 'Drago' => 1.5, 'Fuoco' => 0.75, 'Acqua' => 0.75, 'Acciaio' => 0.75],
            'Lotta'    => ['Normale' => 1.5, 'Ghiaccio' => 1.5, 'Roccia' => 1.5, 'Buio' => 1.5, 'Acciaio' => 1.5, 'Psico' => 0.75, 'Folletto' => 0.75, 'Volante' => 0.75],
            'Veleno'   => ['Erba' => 1.5, 'Folletto' => 1.5, 'Veleno' => 0.75, 'Terra' => 0.75, 'Roccia' => 0.75, 'Spettro' => 0.75],
            'Terra'    => ['Fuoco' => 1.5, 'Elettro' => 1.5, 'Veleno' => 1.5, 'Roccia' => 1.5, 'Acciaio' => 1.5, 'Erba' => 0.75, 'Insetto' => 0.75],
            'Volante'  => ['Erba' => 1.5, 'Lotta' => 1.5, 'Insetto' => 1.5, 'Elettro' => 0.75, 'Roccia' => 0.75, 'Acciaio' => 0.75],
            'Psico'    => ['Lotta' => 1.5, 'Veleno' => 1.5, 'Psico' => 0.75, 'Acciaio' => 0.75, 'Buio' => 0.5],
            'Insetto'  => ['Erba' => 1.5, 'Psico' => 1.5, 'Buio' => 1.5, 'Fuoco' => 0.75, 'Lotta' => 0.75, 'Volante' => 0.75, 'Folletto' => 0.75],
            'Roccia'   => ['Fuoco' => 1.5, 'Ghiaccio' => 1.5, 'Volante' => 1.5, 'Insetto' => 1.5, 'Lotta' => 0.75, 'Terra' => 0.75, 'Acciaio' => 0.75],
            'Spettro'  => ['Psico' => 1.5, 'Spettro' => 1.5, 'Buio' => 0.75],
            'Drago'    => ['Drago' => 1.5, 'Acciaio' => 0.75, 'Folletto' => 0.5],
            'Buio'     => ['Psico' => 1.5, 'Spettro' => 1.5, 'Lotta' => 0.75, 'Buio' => 0.75, 'Folletto' => 0.75],
            'Acciaio'  => ['Ghiaccio' => 1.5, 'Roccia' => 1.5, 'Folletto' => 1.5, 'Fuoco' => 0.75, 'Acqua' => 0.75, 'Elettro' => 0.75, 'Acciaio' => 0.75],
            'Folletto' => ['Lotta' => 1.5, 'Drago' => 1.5, 'Buio' => 1.5, 'Fuoco' => 0.75, 'Veleno' => 0.75, 'Acciaio' => 0.75],
        ];

        return $chart[$atkType][$defType] ?? 1.0;
    }

    /**
     * Delete a battle and redirect back.
     */
    public function delete(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $battleId = (int) ($_POST['battle_id'] ?? $_GET['id'] ?? 0);
        if ($battleId > 0) {
            $this->battleModel->deleteBattle($battleId);
            $_SESSION['success'] = 'Combattimento eliminato con successo!';
        } else {
            $_SESSION['error'] = 'ID combattimento non valido';
        }

        header('Location: /pokemon/lan_challenge-/public/?url=dashboard');
        exit;
    }

    /** Remote invite acceptance flow */
    public function join(): void
    {
        $battleId = (int) ($_GET['id'] ?? $_POST['battle_id'] ?? 0);
        $inviteToken = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
        $battle = $battleId > 0 ? $this->battleModel->getBattle($battleId) : null;
        if (!$battle) {
            $_SESSION['error'] = 'Invito non trovato.';
            header('Location: /pokemon/lan_challenge-/public/');
            exit;
        }
        $challengerPokemon = $this->battleModel->getPokemonById((int) $battle['pokemon_challenger_id']);
        $challengerName = 'Allenatore';
        $inviteEmail = $_SESSION['battle_meta'][$battleId]['opponent_email'] ?? '';
        include __DIR__ . '/../Views/battle_join.php';
    }

    /** JSON state endpoint for live remote polling */
    public function apiState(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $battleId = (int) ($_GET['id'] ?? 0);
        $battle = $battleId > 0 ? $this->battleModel->getBattle($battleId) : null;
        echo json_encode([
            'id'     => $battleId,
            'status' => $battle['status'] ?? 'not_found',
            'turn'   => (int) ($battle['turn'] ?? 0),
        ]);
        exit;
    }
}

