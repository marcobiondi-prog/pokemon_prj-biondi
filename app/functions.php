<?php

// Funzioni di utilità per autenticazione

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function getCurrentUser()
{
    return $_SESSION['user'] ?? null;
}

function login(string $email, string $password): bool
{
    // Dati di test (senza database)
    $users = [
        [
            'id' => 1,
            'email' => 'user@example.com',
            'password' => '123456', // In produzione: password_hash()
            'name' => 'Mario Rossi'
        ],
        [
            'id' => 2,
            'email' => 'test@test.com',
            'password' => 'test123',
            'name' => 'Test User'
        ]
    ];

    foreach ($users as $user) {
        if ($user['email'] === $email && $user['password'] === $password) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user'] = [
                'id' => $user['id'],
                'email' => $user['email'],
                'name' => $user['name']
            ];
            return true;
        }
    }

    return false;
}

function logout(): void
{
    session_destroy();
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /pokemon/public/?url=login');
        exit;
    }
}

function redirectToDashboard(): void
{
    header('Location: /pokemon/public/');
    exit;
}

function redirectToLogin(): void
{
    header('Location: /pokemon/public/?url=login');
    exit;
}

// Funzioni di relazione User <-> Challenge (storage su file JSON)

function getAllUsersData(): array
{
    $users = [
        ['id' => 1, 'email' => 'user@example.com', 'password' => '123456', 'name' => 'Mario', 'cognome' => 'Rossi', 'telefono' => ''],
        ['id' => 2, 'email' => 'test@test.com', 'password' => 'test123', 'name' => 'Test', 'cognome' => 'User', 'telefono' => ''],
    ];

    $usersFile = __DIR__ . '/../users.json';
    if (file_exists($usersFile)) {
        $data = json_decode(file_get_contents($usersFile), true);
        if (is_array($data)) {
            $users = array_merge($users, $data);
        }
    }

    return $users;
}

function findUserById(int $id): ?array
{
    foreach (getAllUsersData() as $user) {
        if ((int) $user['id'] === $id) {
            return $user;
        }
    }

    return null;
}

function updateUserInStorage(int $userId, array $changes): bool
{
    $usersFile = __DIR__ . '/../users.json';
    $customUsers = [];

    if (file_exists($usersFile)) {
        $data = json_decode(file_get_contents($usersFile), true);
        if (is_array($data)) {
            $customUsers = $data;
        }
    }

    $updated = false;
    foreach ($customUsers as &$user) {
        if ((int) $user['id'] === $userId) {
            $user = array_merge($user, $changes);
            $updated = true;
            break;
        }
    }
    unset($user);

    if ($updated) {
        file_put_contents($usersFile, json_encode($customUsers, JSON_PRETTY_PRINT));
    }

    return $updated;
}

function getOtherUsers(int $excludeUserId): array
{
    return array_values(array_filter(
        getAllUsersData(),
        fn($user) => (int) $user['id'] !== $excludeUserId
    ));
}

function getChallengesFilePath(): string
{
    return __DIR__ . '/../challenges.json';
}

function getAllChallenges(): array
{
    $file = getChallengesFilePath();
    if (!file_exists($file)) {
        return [];
    }

    $data = json_decode(file_get_contents($file), true);

    return is_array($data) ? $data : [];
}

function saveChallenge(array $challenge): int
{
    $challenges = getAllChallenges();
    $challenge['id'] = count($challenges) > 0 ? max(array_column($challenges, 'id')) + 1 : 1;
    $challenges[] = $challenge;

    file_put_contents(getChallengesFilePath(), json_encode($challenges, JSON_PRETTY_PRINT));

    return $challenge['id'];
}

function updateChallenge(int $challengeId, array $changes): bool
{
    $challenges = getAllChallenges();

    foreach ($challenges as &$challenge) {
        if ((int) $challenge['id'] === $challengeId) {
            $challenge = array_merge($challenge, $changes);
            file_put_contents(getChallengesFilePath(), json_encode($challenges, JSON_PRETTY_PRINT));
            return true;
        }
    }

    return false;
}

function deleteChallenge(int $challengeId): bool
{
    $challenges = getAllChallenges();
    $remaining = array_values(array_filter(
        $challenges,
        fn($challenge) => (int) $challenge['id'] !== $challengeId
    ));

    if (count($remaining) === count($challenges)) {
        return false;
    }

    file_put_contents(getChallengesFilePath(), json_encode($remaining, JSON_PRETTY_PRINT));

    return true;
}

function findChallengeById(int $challengeId): ?array
{
    foreach (getAllChallenges() as $challenge) {
        if ((int) $challenge['id'] === $challengeId) {
            return $challenge;
        }
    }

    return null;
}

// Relazione: le challenge in cui l'utente è coinvolto, come sfidante o sfidato
function getChallengesByUser(int $userId): array
{
    return array_values(array_filter(
        getAllChallenges(),
        fn($challenge) => (int) $challenge['challenger_id'] === $userId || (int) $challenge['challenged_id'] === $userId
    ));
}

// Relazione: la challenge appartiene (belongsTo) all'utente che l'ha creata
function getChallengerUser(array $challenge): ?array
{
    return findUserById((int) $challenge['challenger_id']);
}

// Relazione: la challenge appartiene (belongsTo) all'utente sfidato
function getChallengedUser(array $challenge): ?array
{
    return findUserById((int) $challenge['challenged_id']);
}

// Relazione: dato un utente coinvolto in una challenge, trova l'avversario
function getOpponent(array $challenge, int $currentUserId): ?array
{
    if ((int) $challenge['challenger_id'] === $currentUserId) {
        return getChallengedUser($challenge);
    }

    return getChallengerUser($challenge);
}

// Funzioni per i Pokemon
function getAllPokemons(): array
{
    $pokemons = [
        ['id' => 1, 'nome' => 'Bulbsaur', 'tipo_primario' => 'Erba', 'tipo_secondario' => 'Veleno', 'hp' => 45, 'attacco' => 49, 'difesa' => 49, 'sp_attacco' => 65, 'sp_difesa' => 65, 'velocita' => 45],
        ['id' => 2, 'nome' => 'Ivysaur', 'tipo_primario' => 'Erba', 'tipo_secondario' => 'Veleno', 'hp' => 60, 'attacco' => 62, 'difesa' => 63, 'sp_attacco' => 80, 'sp_difesa' => 80, 'velocita' => 60],
        ['id' => 3, 'nome' => 'Venusaur', 'tipo_primario' => 'Erba', 'tipo_secondario' => 'Veleno', 'hp' => 80, 'attacco' => 82, 'difesa' => 83, 'sp_attacco' => 100, 'sp_difesa' => 100, 'velocita' => 80],
        ['id' => 4, 'nome' => 'Charmander', 'tipo_primario' => 'Fuoco', 'tipo_secondario' => null, 'hp' => 39, 'attacco' => 52, 'difesa' => 43, 'sp_attacco' => 60, 'sp_difesa' => 50, 'velocita' => 65],
        ['id' => 5, 'nome' => 'Charmeleon', 'tipo_primario' => 'Fuoco', 'tipo_secondario' => null, 'hp' => 58, 'attacco' => 64, 'difesa' => 58, 'sp_attacco' => 80, 'sp_difesa' => 65, 'velocita' => 80],
        ['id' => 6, 'nome' => 'Charizard', 'tipo_primario' => 'Fuoco', 'tipo_secondario' => 'Volante', 'hp' => 78, 'attacco' => 84, 'difesa' => 78, 'sp_attacco' => 109, 'sp_difesa' => 85, 'velocita' => 100],
        ['id' => 7, 'nome' => 'Squirtle', 'tipo_primario' => 'Acqua', 'tipo_secondario' => null, 'hp' => 44, 'attacco' => 48, 'difesa' => 65, 'sp_attacco' => 50, 'sp_difesa' => 64, 'velocita' => 43],
        ['id' => 8, 'nome' => 'Wartortle', 'tipo_primario' => 'Acqua', 'tipo_secondario' => null, 'hp' => 59, 'attacco' => 63, 'difesa' => 80, 'sp_attacco' => 65, 'sp_difesa' => 80, 'velocita' => 58],
        ['id' => 9, 'nome' => 'Blastoise', 'tipo_primario' => 'Acqua', 'tipo_secondario' => null, 'hp' => 79, 'attacco' => 83, 'difesa' => 100, 'sp_attacco' => 85, 'sp_difesa' => 105, 'velocita' => 78],
        ['id' => 10, 'nome' => 'Caterpie', 'tipo_primario' => 'Insetto', 'tipo_secondario' => null, 'hp' => 45, 'attacco' => 52, 'difesa' => 43, 'sp_attacco' => 60, 'sp_difesa' => 50, 'velocita' => 65],
    ];

    return $pokemons;
}

function findPokemonById(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    if (class_exists('\App\PokeApiService')) {
        $apiPokemon = \App\PokeApiService::getPokemonByIdOrName($id);
        if (is_array($apiPokemon) && !empty($apiPokemon['id'])) {
            return $apiPokemon;
        }
    }

    foreach (getAllPokemons() as $pokemon) {
        if ((int) $pokemon['id'] === $id) {
            return $pokemon;
        }
    }

    return null;
}

function updateChallengeProgress(int $challengeId, int $progressChallenger, int $progressChallenged): bool
{
    $challenges = getAllChallenges();

    foreach ($challenges as &$challenge) {
        if ((int) $challenge['id'] === $challengeId) {
            $challenge['progress_challenger'] = max(0, min(100, $progressChallenger));
            $challenge['progress_challenged'] = max(0, min(100, $progressChallenged));
            file_put_contents(getChallengesFilePath(), json_encode($challenges, JSON_PRETTY_PRINT));
            return true;
        }
    }

    return false;
}


/**
 * Restituisce l'host raggiungibile in rete LAN/Hotspot per i link di invito Guest.
 * Se l'app viene aperta da localhost/127.0.0.1, sostituisce automaticamente con l'IP LAN del server (default 192.168.137.1).
 */
function getServerPublicHost(): string
{
    $envHost = trim((string) (getenv('APP_PUBLIC_HOST') ?: ''));
    if ($envHost !== '') {
        return $envHost;
    }

    $rawHost = trim((string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost'));
    $defaultLanIp = '192.168.137.1';

    if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/i', $rawHost, $m)) {
        $port = $m[2] ?? '';
        return $defaultLanIp . $port;
    }

    return $rawHost !== '' ? $rawHost : $defaultLanIp;
}

/**
 * Restituisce lo URL base pubblico completo (es. https://xxxx.lhr.life oppure http://192.168.137.1)
 * usato nei link dentro le email così che funzionino da qualsiasi dispositivo.
 */
function getServerPublicBaseUrl(): string
{
    $envUrl = trim((string) (getenv('APP_PUBLIC_URL') ?: ''));
    if ($envUrl !== '') {
        return rtrim($envUrl, '/');
    }

    $mailConfigFile = __DIR__ . '/../config/mail.php';
    if (file_exists($mailConfigFile)) {
        $cfg = require $mailConfigFile;
        $cfgUrl = trim((string) ($cfg['public_url'] ?? ''));
        if ($cfgUrl !== '') {
            return rtrim($cfgUrl, '/');
        }
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $scheme = $isHttps ? 'https' : 'http';
    $host = getServerPublicHost();

    return $scheme . '://' . $host;
}

function findChallengeByToken(string $token): ?array
{
    $token = trim($token);
    if ($token === '') {
        return null;
    }
    foreach (getAllChallenges() as $ch) {
        if (!empty($ch['invite_token']) && hash_equals((string) $ch['invite_token'], $token)) {
            return $ch;
        }
    }
    return null;
}
