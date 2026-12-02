<?php

namespace App\Controllers;

use App\Models\BattleModel;
use App\Models\MailModel;

/**
 * Controller for managing Pokémon battles:
 * - CPU AI mode (Normal / Expert)
 * - Server-backed Admin vs Guest multiplayer mode with in-app PokéMail invites
 *   (creator = Admin/Host on P1; invited player = Guest on P2)
 * - Persistent server-side battle state (HP, Special Energy, Critical Hits, Log)
 */
class BattleController
{
    private const SPECIAL_ENERGY_COST = 50;
    private const PHYSICAL_ENERGY_GAIN = 35;
    private const STARTING_ENERGY = 50;
    private const MAX_ENERGY = 100;

    private BattleModel $battleModel;
    private MailModel $mailModel;

    public function __construct()
    {
        $this->battleModel = new BattleModel();
        $this->mailModel = new MailModel();
    }

    /** Show form to start a new battle */
    public function create(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $opponents = getOtherUsers((int) $user['id']);
        $contacts = $this->mailModel->getKnownContacts((string) ($user['email'] ?? ''));
        $pokemons = $this->battleModel->getAllPokemons();

        include __DIR__ . '/../Views/battle_create.php';
    }

    /** Store a new battle in MySQL (CPU or Server Admin->Guest Remote Email Invite) */
    public function store(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $challengerId = (int) ($user['id'] ?? 0);
        $adminEmail = strtolower(trim((string) ($user['email'] ?? '')));
        $adminName = trim((string) ($user['name'] ?? 'Admin'));

        $mode = ($_POST['mode'] ?? 'cpu') === 'remote' ? 'remote' : 'cpu';
        $difficulty = ($_POST['difficulty'] ?? 'normal') === 'expert' ? 'expert' : 'normal';
        $opponentEmail = strtolower(trim((string) ($_POST['opponent_email'] ?? '')));
        $inviteMessage = trim((string) ($_POST['invite_message'] ?? ''));
        $challengedId = (int) ($_POST['challenged_id'] ?? 0);
        $pokemonChallengerId = (int) ($_POST['pokemon_challenger_id'] ?? 0);
        $pokemonChallengedId = (int) ($_POST['pokemon_challenged_id'] ?? 0);

        if (!$challengerId || !$pokemonChallengerId) {
            $_SESSION['error'] = 'Seleziona il tuo Pokémon prima di iniziare!';
            header('Location: /pokemon/public/?url=battle/create');
            exit;
        }

        if ($mode === 'remote') {
            if ($opponentEmail === '' || !filter_var($opponentEmail, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error'] = 'Inserisci un indirizzo email valido per invitare il Guest!';
                header('Location: /pokemon/public/?url=battle/create');
                exit;
            }
            if ($adminEmail !== '' && $opponentEmail === $adminEmail) {
                $_SESSION['error'] = 'Non puoi invitare te stesso: inserisci l\'email di un altro allenatore Guest.';
                header('Location: /pokemon/public/?url=battle/create');
                exit;
            }
        }

        // Assicura che il Pokémon scelto esista nel DB (importandolo dal Pokédex Mondiale se necessario)
        $p1 = $this->battleModel->getPokemonById($pokemonChallengerId);

        if (!$pokemonChallengedId) {
            $epicPool = [3, 6, 9, 25, 94, 130, 149, 150, 248, 384, 445, 448, 658];
            $pool = array_values(array_filter($epicPool, fn($x) => $x !== $pokemonChallengerId));
            $pokemonChallengedId = $pool[array_rand($pool)];
        }
        $p2 = $this->battleModel->getPokemonById($pokemonChallengedId);

        $inviteToken = ($mode === 'remote') ? bin2hex(random_bytes(12)) : '';
        $initialStatus = ($mode === 'remote') ? 'waiting' : 'ongoing';

        $initialState = [
            'p1_max_hp'   => (int) ($p1['hp'] ?? 80),
            'p2_max_hp'   => (int) ($p2['hp'] ?? 80),
            'p1_hp'       => (int) ($p1['hp'] ?? 80),
            'p2_hp'       => (int) ($p2['hp'] ?? 80),
            'p1_energy'   => self::STARTING_ENERGY,
            'p2_energy'   => self::STARTING_ENERGY,
            'log'         => [],
            'last_attack' => null,
        ];

        $battleId = $this->battleModel->createBattle(
            $challengerId,
            $challengedId,
            $pokemonChallengerId,
            $pokemonChallengedId,
            [
                'mode'         => $mode,
                'difficulty'   => $difficulty,
                'status'       => $initialStatus,
                'admin_email'  => $adminEmail,
                'admin_name'   => $adminName,
                'guest_email'  => $opponentEmail,
                'invite_token' => $inviteToken,
                'state'        => $initialState,
            ]
        );

        // Invia automaticamente l'email di invito tramite PokéMail interna + SMTP reale (se configurato)
        if ($mode === 'remote' && $opponentEmail !== '') {
            $p1Name = $p1['nome'] ?? 'il mio Pokémon';
            $defaultBody = "Ciao!\n\nSono {$adminName} (Admin della stanza di battaglia #{$battleId}) e ti invito come Guest a partecipare a uno scontro Pokémon live su PokéChallenge Arena!\nHo scelto {$p1Name}.\n\nAccetta l'invito direttamente qui nella tua PokéMail per scegliere il tuo Pokémon e iniziare la battaglia in tempo reale!";
            $finalBody = $inviteMessage !== '' ? $inviteMessage : $defaultBody;

            $this->mailModel->sendWithSmtp([
                'sender_user_id'  => $challengerId,
                'sender_name'     => $adminName,
                'sender_email'    => $adminEmail,
                'recipient_email' => $opponentEmail,
                'subject'         => "⚔️ Invito Battaglia #{$battleId} da {$adminName} ({$p1Name})",
                'body'            => $finalBody,
                'type'            => 'battle_invite',
                'battle_id'       => $battleId,
                'invite_token'    => $inviteToken,
                'invite_status'   => 'pending',
                'pokemon_id'      => (int) ($p1['id'] ?? $pokemonChallengerId),
                'pokemon_name'    => $p1Name,
            ]);

            $_SESSION['success'] = "⏳ Invito inviato a {$opponentEmail}, in attesa di risposta!";
        }

        unset($_SESSION['battle_state'][$battleId]);

        $introParam = ($mode === 'remote') ? '' : '&intro=1';
        header('Location: /pokemon/public/?url=battle/play&id=' . $battleId . $introParam);
        exit;
    }

    /** Display battle arena and execute a physical or special attack when action=attack */
    public function play(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $userId = (int) ($user['id'] ?? 0);
        $userEmail = strtolower(trim((string) ($user['email'] ?? '')));
        $battleId = (int) ($_GET['id'] ?? 0);

        if ($battleId <= 0) {
            $userBattles = $this->battleModel->getBattlesByUser($userId, 10, $userEmail);
            $activeBattle = null;
            foreach ($userBattles as $ub) {
                if (($ub['status'] ?? '') !== 'completed') {
                    $activeBattle = $ub;
                    break;
                }
            }
            if ($activeBattle) {
                header('Location: /pokemon/public/?url=battle/play&id=' . (int) $activeBattle['id']);
                exit;
            }
            header('Location: /pokemon/public/?url=battle/create');
            exit;
        }

        $battle = $this->battleModel->getBattle($battleId);

        if (!$battle) {
            header('Location: /pokemon/public/?url=battle/create');
            exit;
        }

        if ($battle['status'] === 'completed') {
            header('Location: /pokemon/public/?url=battle/result&id=' . $battleId);
            exit;
        }

        $p1 = $this->battleModel->getPokemonById((int) $battle['pokemon_challenger_id']);
        $p2 = $this->battleModel->getPokemonById((int) $battle['pokemon_challenged_id']);

        if (!$p1 || !$p2) {
            $_SESSION['error'] = 'Pokémon della battaglia non trovati';
            header('Location: /pokemon/public/');
            exit;
        }

        // Determine battle mode and Admin / Guest role from DB
        $battleMode = ($battle['mode'] ?? 'cpu') === 'remote' ? 'remote' : 'cpu';
        $battle['mode'] = $battleMode;
        $battle['difficulty'] = ($battle['difficulty'] ?? 'normal') === 'expert' ? 'expert' : 'normal';
        $battle['opponent_email'] = (string) ($battle['guest_email'] ?? '');
        $battle['invite_token'] = (string) ($battle['invite_token'] ?? '');

        $adminUserId = (int) ($battle['admin_user_id'] ?: $battle['challenger_id']);
        $adminEmail = strtolower(trim((string) ($battle['admin_email'] ?? '')));
        $guestUserId = (int) ($battle['guest_user_id'] ?? $battle['challenged_id'] ?? 0);
        $guestEmail = strtolower(trim((string) ($battle['guest_email'] ?? '')));

        $isAdminPlayer = ($adminUserId > 0 && $userId === $adminUserId)
            || ($adminEmail !== '' && $userEmail === $adminEmail);
        $isGuestPlayer = !$isAdminPlayer && (
            ($guestUserId > 0 && $userId === $guestUserId)
            || ($guestEmail !== '' && $userEmail === $guestEmail)
            || !empty($_SESSION['guest_battles'][$battleId])
        );

        if ($battleMode === 'remote' && !$isAdminPlayer && !$isGuestPlayer) {
            $_SESSION['error'] = 'Non hai i permessi per accedere a questa stanza di battaglia.';
            header('Location: /pokemon/public/?url=dashboard');
            exit;
        }

        $myRole = ($battleMode === 'remote') ? ($isAdminPlayer ? 'admin' : 'guest') : 'admin';
        $mySide = ($myRole === 'guest') ? 'p2' : 'p1';

        $p1TrainerName = trim((string) ($battle['admin_name'] ?? '')) ?: ($isAdminPlayer ? ($user['name'] ?? 'Admin') : 'Admin');
        $p2TrainerName = ($battleMode === 'cpu')
            ? 'CPU AI'
            : (trim((string) ($battle['guest_name'] ?? '')) ?: ($guestEmail ?: 'Guest'));
        $battle['opponent_name'] = $p2TrainerName;

        // Load persistent state from DB (fallback to session or fresh state)
        $state = $this->battleModel->decodeState($battle);
        if (!$state) {
            $state = $_SESSION['battle_state'][$battleId] ?? [
                'p1_max_hp'   => (int) $p1['hp'],
                'p2_max_hp'   => (int) $p2['hp'],
                'p1_hp'       => (int) $p1['hp'],
                'p2_hp'       => (int) $p2['hp'],
                'p1_energy'   => self::STARTING_ENERGY,
                'p2_energy'   => self::STARTING_ENERGY,
                'log'         => [],
                'last_attack' => null,
            ];
            $this->battleModel->updateBattleState($battleId, (int) $battle['turn'], (string) $battle['status'], $state);
        }

        $state['p1_energy'] = $state['p1_energy'] ?? self::STARTING_ENERGY;
        $state['p2_energy'] = $state['p2_energy'] ?? self::STARTING_ENERGY;
        $state['log'] = is_array($state['log'] ?? null) ? $state['log'] : [];

        $p1['hp'] = (int) $state['p1_hp'];
        $p2['hp'] = (int) $state['p2_hp'];

        // Execute attack when explicitly requested or when CPU takes its turn
        $act = $_GET['action'] ?? '';
        if (($act === 'attack' || $act === 'cpu_attack') && ($battle['status'] ?? '') === 'ongoing') {
            $turn = (int) $battle['turn'];
            $isP1Turn = ($turn % 2 === 1);

            // Enforce strict server-side turn ownership in Admin vs Guest remote battles
            if ($battleMode === 'remote') {
                if ($act === 'cpu_attack') {
                    header('Location: /pokemon/public/?url=battle/play&id=' . $battleId);
                    exit;
                }
                if (($isP1Turn && $mySide !== 'p1') || (!$isP1Turn && $mySide !== 'p2')) {
                    $_SESSION['error'] = 'Attendi il turno del tuo avversario!';
                    header('Location: /pokemon/public/?url=battle/play&id=' . $battleId);
                    exit;
                }
            }

            if ($act === 'cpu_attack') {
                $cpuEn = (int) ($state['p2_energy'] ?? 50);
                $prob = (($battle['difficulty'] ?? 'normal') === 'expert') ? 85 : 60;
                $moveType = ($cpuEn >= self::SPECIAL_ENERGY_COST && random_int(1, 100) <= $prob) ? 'special' : 'physical';
            } else {
                $moveType = ($_GET['move_type'] ?? 'physical') === 'special' ? 'special' : 'physical';
            }

            $attacker = $isP1Turn ? $p1 : $p2;
            $defender = $isP1Turn ? $p2 : $p1;
            $energyKey = $isP1Turn ? 'p1_energy' : 'p2_energy';

            // Validate Special Attack energy cost
            if ($moveType === 'special' && $state[$energyKey] < self::SPECIAL_ENERGY_COST) {
                $_SESSION['error'] = "{$attacker['nome']} non ha abbastanza energia ({$state[$energyKey]}% / " . self::SPECIAL_ENERGY_COST . "%). Usa un Attacco Fisico per ricaricare!";
                header('Location: /pokemon/public/?url=battle/play&id=' . $battleId);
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
            $roleTag = ($battleMode === 'remote') ? ($isP1Turn ? ' [Admin]' : ' [Guest]') : '';
            $logEntry = "Turno {$turn}{$roleTag}: {$attacker['nome']} usa {$moveInfo['name']} ({$categoryLabel}) su {$defender['nome']} infliggendo {$damage} danni{$critLabel}{$effectivenessNote} (HP rimasti: {$remainingHp}).";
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
            $battle['turn'] = $nextTurn;

            if ($remainingHp <= 0) {
                $state['log'][] = "{$defender['nome']} è esausto! {$attacker['nome']} vince la battaglia!";
                $this->battleModel->completeBattle($battleId, (int) $attacker['id'], (int) $defender['id'], $state);
                $_SESSION['battle_state'][$battleId] = $state;
                header('Location: /pokemon/public/?url=battle/result&id=' . $battleId);
                exit;
            }

            $this->battleModel->updateBattleState($battleId, $nextTurn, 'ongoing', $state);
            $_SESSION['battle_state'][$battleId] = $state;

            header('Location: /pokemon/public/?url=battle/play&id=' . $battleId);
            exit;
        }

        $p1MaxHp = (int) $state['p1_max_hp'];
        $p2MaxHp = (int) $state['p2_max_hp'];
        $p1Energy = (int) $state['p1_energy'];
        $p2Energy = (int) $state['p2_energy'];
        $battleLog = $state['log'];

        // Show each attack animation once per client session (so both Admin & Guest see it!)
        $rawLastAttack = $state['last_attack'] ?? null;
        $lastAttack = null;
        if (!empty($rawLastAttack) && isset($rawLastAttack['turn'])) {
            $seenTurn = (int) ($_SESSION['seen_attack_turn'][$battleId] ?? 0);
            if ((int) $rawLastAttack['turn'] > $seenTurn) {
                $lastAttack = $rawLastAttack;
                $_SESSION['seen_attack_turn'][$battleId] = (int) $rawLastAttack['turn'];
            }
        }

        $currentTurn = (int) $battle['turn'];
        $isP1Turn = ($currentTurn % 2 === 1);
        $currentAttacker = $isP1Turn ? $p1 : $p2;
        $currentEnergy = $isP1Turn ? $p1Energy : $p2Energy;
        $canUseSpecial = $currentEnergy >= self::SPECIAL_ENERGY_COST;
        $specialCost = self::SPECIAL_ENERGY_COST;
        $physicalGain = self::PHYSICAL_ENERGY_GAIN;

        $physicalMove = $this->getMoveForPokemon($currentAttacker, 'physical');
        $specialMove = $this->getMoveForPokemon($currentAttacker, 'special');
        $recentBattles = $this->battleModel->getBattlesByUser($userId, 5, $userEmail);
        $contacts = ($myRole === 'admin' && $battleMode === 'remote')
            ? $this->mailModel->getKnownContacts($userEmail)
            : [];

        include __DIR__ . '/../Views/battle_play.php';
    }

    /** Show final result of the battle */
    public function result(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $battleId = (int) ($_GET['id'] ?? 0);
        $battle = $this->battleModel->getBattle($battleId);

        if (!$battle) {
            $_SESSION['error'] = 'Battaglia non trovata';
            header('Location: /pokemon/public/');
            exit;
        }

        $state = $this->battleModel->decodeState($battle) ?? ($_SESSION['battle_state'][$battleId] ?? []);
        $winnerPokemon = $this->battleModel->getPokemonById((int) $battle['pokemon_challenger_id']);
        $loserPokemon  = $this->battleModel->getPokemonById((int) $battle['pokemon_challenged_id']);
        $battleLog     = $state['log'] ?? [];
        $lastAttack    = $state['last_attack'] ?? null;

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
     * Delete a battle (only Admin/owner can delete in remote mode).
     */
    public function delete(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $userId = (int) ($user['id'] ?? 0);
        $userEmail = strtolower(trim((string) ($user['email'] ?? '')));
        $battleId = (int) ($_POST['battle_id'] ?? $_GET['id'] ?? 0);

        if ($battleId > 0) {
            $battle = $this->battleModel->getBattle($battleId);
            if ($battle && ($battle['mode'] ?? 'cpu') === 'remote') {
                $adminUid = (int) ($battle['admin_user_id'] ?: $battle['challenger_id']);
                $adminEmail = strtolower(trim((string) ($battle['admin_email'] ?? '')));
                $isAdmin = ($userId === $adminUid) || ($adminEmail !== '' && $userEmail === $adminEmail);
                if (!$isAdmin) {
                    $_SESSION['error'] = 'Solo l\'Admin che ha creato la battaglia può eliminarla.';
                    header('Location: /pokemon/public/?url=dashboard');
                    exit;
                }
            }
            $this->battleModel->deleteBattle($battleId);
            $_SESSION['success'] = 'Combattimento eliminato con successo!';
        } else {
            $_SESSION['error'] = 'ID combattimento non valido';
        }

        header('Location: /pokemon/public/?url=dashboard');
        exit;
    }

    /** Server-backed Guest invite acceptance flow (GET shows picker, POST joins as Guest) */
    public function join(): void
    {
        $battleId = (int) ($_GET['id'] ?? $_POST['battle_id'] ?? 0);
        $inviteToken = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));

        $battle = $inviteToken !== ''
            ? $this->battleModel->getBattleByToken($inviteToken)
            : ($battleId > 0 ? $this->battleModel->getBattle($battleId) : null);

        if (!$battle) {
            $_SESSION['error'] = 'Invito alla battaglia non trovato o scaduto.';
            header('Location: /pokemon/public/?url=' . (isLoggedIn() ? 'mail' : 'login'));
            exit;
        }

        $battleId = (int) $battle['id'];
        $inviteToken = (string) ($battle['invite_token'] ?? $inviteToken);

        // If battle is already completed, go to result
        if (($battle['status'] ?? '') === 'completed') {
            header('Location: /pokemon/public/?url=battle/result&id=' . $battleId);
            exit;
        }

        $currentUser = isLoggedIn() ? getCurrentUser() : null;
        $currentUserId = (int) ($currentUser['id'] ?? 0);
        $currentUserEmail = strtolower(trim((string) ($currentUser['email'] ?? '')));

        $adminUid = (int) ($battle['admin_user_id'] ?: $battle['challenger_id']);
        $adminEmail = strtolower(trim((string) ($battle['admin_email'] ?? '')));
        $isSelfAdmin = $currentUser && (
            ($currentUserId > 0 && $currentUserId === $adminUid)
            || ($adminEmail !== '' && $currentUserEmail === $adminEmail)
        );

        // If battle already started and this user is already the Guest, enter Arena directly
        if (($battle['status'] ?? '') === 'ongoing' && !$isSelfAdmin && $currentUser) {
            $guestUid = (int) ($battle['guest_user_id'] ?? 0);
            $guestEmail = strtolower(trim((string) ($battle['guest_email'] ?? '')));
            if (($guestUid > 0 && $guestUid === $currentUserId) || ($guestEmail !== '' && $guestEmail === $currentUserEmail)) {
                $_SESSION['guest_battles'][$battleId] = true;
                header('Location: /pokemon/public/?url=battle/play&id=' . $battleId);
                exit;
            }
        }

        $challengerPokemon = $this->battleModel->getPokemonById((int) $battle['pokemon_challenger_id']);
        $challengerName = trim((string) ($battle['admin_name'] ?? '')) ?: 'Admin';
        $inviteEmail = (string) ($battle['guest_email'] ?? '');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($isSelfAdmin) {
                $_SESSION['error'] = 'Sei l\'Admin di questa battaglia: attendi che il Guest accetti il tuo invito!';
                header('Location: /pokemon/public/?url=battle/play&id=' . $battleId);
                exit;
            }

            $guestName = trim((string) ($_POST['opponent_name'] ?? ''));
            $guestPokemonId = (int) ($_POST['pokemon_challenged_id'] ?? 0);

            if ($guestPokemonId <= 0) {
                $_SESSION['error'] = 'Scegli il tuo Pokémon prima di entrare in arena!';
                header('Location: /pokemon/public/?url=battle/join&token=' . urlencode($inviteToken));
                exit;
            }

            $p2 = $this->battleModel->getPokemonById($guestPokemonId);
            if (!$p2 || !$challengerPokemon) {
                $_SESSION['error'] = 'Impossibile caricare il Pokémon selezionato.';
                header('Location: /pokemon/public/?url=battle/join&token=' . urlencode($inviteToken));
                exit;
            }

            // If Guest is not logged in yet, create a lightweight Guest session tied to inviteEmail
            if (!$currentUser) {
                $guestSessionEmail = $inviteEmail ?: ('guest_' . $battleId . '@pokechallenge.local');
                $guestDisplayName = $guestName ?: ucfirst(explode('@', $guestSessionEmail)[0]);
                $guestSessionId = 900000 + $battleId;
                $_SESSION['user_id'] = $guestSessionId;
                $_SESSION['user'] = [
                    'id'       => $guestSessionId,
                    'email'    => $guestSessionEmail,
                    'name'     => $guestDisplayName,
                    'is_guest' => true,
                ];
                $currentUser = $_SESSION['user'];
                $currentUserId = $guestSessionId;
                $currentUserEmail = $guestSessionEmail;
            } else {
                $guestDisplayName = $guestName ?: ($currentUser['name'] ?? 'Guest');
            }

            $initialState = [
                'p1_max_hp'   => (int) $challengerPokemon['hp'],
                'p2_max_hp'   => (int) $p2['hp'],
                'p1_hp'       => (int) $challengerPokemon['hp'],
                'p2_hp'       => (int) $p2['hp'],
                'p1_energy'   => self::STARTING_ENERGY,
                'p2_energy'   => self::STARTING_ENERGY,
                'log'         => [
                    "🎮 {$guestDisplayName} (Guest) ha accettato l'invito di {$challengerName} (Admin) scegliendo {$p2['nome']}! Inizia lo scontro!",
                ],
                'last_attack' => null,
            ];

            $this->battleModel->acceptGuestInvite(
                $battleId,
                $currentUserId,
                $guestDisplayName,
                $currentUserEmail ?: $inviteEmail,
                (int) $p2['id'],
                $initialState
            );

            // Mark invite email accepted & send automatic PokéMail confirmation to Admin
            $this->mailModel->updateInviteStatusByBattle($battleId, 'accepted');
            if ($adminEmail !== '') {
                $this->mailModel->send([
                    'sender_user_id'  => $currentUserId,
                    'sender_name'     => $guestDisplayName,
                    'sender_email'    => $currentUserEmail ?: $inviteEmail,
                    'recipient_email' => $adminEmail,
                    'subject'         => "✅ {$guestDisplayName} ha accettato la Battaglia #{$battleId}!",
                    'body'            => "Ciao {$challengerName},\n\n{$guestDisplayName} (Guest) ha accettato il tuo invito per la Battaglia #{$battleId} e ha scelto {$p2['nome']}!\n\nEntra subito in Arena: è il tuo turno (Admin)!",
                    'type'            => 'system',
                    'battle_id'       => $battleId,
                    'invite_token'    => $inviteToken,
                    'invite_status'   => 'accepted',
                ]);
            }

            $_SESSION['guest_battles'][$battleId] = true;
            $_SESSION['success'] = "Sei entrato come Guest con {$p2['nome']}! Attendi il primo turno di {$challengerName} (Admin).";

            header('Location: /pokemon/public/?url=battle/play&id=' . $battleId . '&intro=1');
            exit;
        }

        include __DIR__ . '/../Views/battle_join.php';
    }

    /** JSON state endpoint for live server polling between Admin and Guest */
    public function apiState(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $battleId = (int) ($_GET['id'] ?? 0);
        $battle = $battleId > 0 ? $this->battleModel->getBattle($battleId) : null;
        $state = $battle ? ($this->battleModel->decodeState($battle) ?? []) : [];

        echo json_encode([
            'id'          => $battleId,
            'status'      => $battle['status'] ?? 'not_found',
            'mode'        => $battle['mode'] ?? 'cpu',
            'turn'        => (int) ($battle['turn'] ?? 0),
            'guest_name'  => $battle['guest_name'] ?? '',
            'guest_email' => $battle['guest_email'] ?? '',
            'p1_hp'       => isset($state['p1_hp']) ? (int) $state['p1_hp'] : null,
            'p2_hp'       => isset($state['p2_hp']) ? (int) $state['p2_hp'] : null,
            'updated_at'  => $battle['updated_at'] ?? null,
        ]);
        exit;
    }
}
