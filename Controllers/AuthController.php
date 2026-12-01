<?php

namespace App\Controllers;

class AuthController
{
    private array $users = [
        [
            'id' => 1,
            'email' => 'user@example.com',
            'password' => '123456',
            'name' => 'Mario',
            'cognome' => 'Rossi',
            'telefono' => ''
        ],
        [
            'id' => 2,
            'email' => 'test@test.com',
            'password' => 'test123',
            'name' => 'Test',
            'cognome' => 'User',
            'telefono' => ''
        ]
    ];

    private string $usersFile;

    public function __construct()
    {
        $this->usersFile = __DIR__ . '/../users.json';
        $this->loadUsers();
    }

    private function loadUsers()
    {
        if (file_exists($this->usersFile)) {
            $data = json_decode(file_get_contents($this->usersFile), true);
            if (is_array($data)) {
                $this->users = array_merge($this->users, $data);
            }
        }
    }

    private function saveUsers()
    {
        // Salva solo gli utenti custom (non i default)
        $customUsers = array_slice($this->users, 2);
        file_put_contents($this->usersFile, json_encode($customUsers, JSON_PRETTY_PRINT));
    }

    public function showLogin()
    {
        if (isLoggedIn()) {
            header('Location: ?url=');
            exit;
        }

        $error = '';
        include __DIR__ . '/../Views/login.php';
    }

    public function login()
    {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $error = '';

        // Validazione
        if (empty($email) || empty($password)) {
            $error = 'Inserisci email e password';
            include __DIR__ . '/../Views/login.php';
            return;
        }

        // Valida email inline
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'Email non valida';
            include __DIR__ . '/../Views/login.php';
            return;
        }

        // Cerca utente nei dati di test
        foreach ($this->users as $user) {
            if (strtolower($user['email']) === strtolower($email)) {
                // Verifica password (senza hashing per test)
                if ($user['password'] === $password) {
                    // Login riuscito
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user'] = [
                        'id' => $user['id'],
                        'name' => $user['name'],
                        'cognome' => $user['cognome'],
                        'email' => $user['email'],
                        'telefono' => $user['telefono']
                    ];

                    header('Location: ?url=');
                    exit;
                } else {
                    $error = 'Email o password non corretti';
                    include __DIR__ . '/../Views/login.php';
                    return;
                }
            }
        }

        // Email non trovata
        $error = 'Email o password non corretti';
        include __DIR__ . '/../Views/login.php';
    }

    public function showRegister()
    {
        if (isLoggedIn()) {
            header('Location: ?url=');
            exit;
        }

        $error = '';
        include __DIR__ . '/../Views/register.php';
    }

    public function register()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?url=register');
            exit;
        }

        $nome = trim($_POST['nome'] ?? '');
        $cognome = trim($_POST['cognome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $password = $_POST['password'] ?? '';
        $conferma_password = $_POST['conferma_password'] ?? '';

        $error = '';

        // Validazioni
        if (empty($nome) || empty($cognome)) {
            $error = 'missing_name';
            include __DIR__ . '/../Views/register.php';
            return;
        }

        if (empty($email)) {
            $error = 'email_required';
            include __DIR__ . '/../Views/register.php';
            return;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'email_invalid';
            include __DIR__ . '/../Views/register.php';
            return;
        }

        // Controllo email duplicata
        foreach ($this->users as $user) {
            if (strtolower($user['email']) === strtolower($email)) {
                $error = 'email_exists';
                include __DIR__ . '/../Views/register.php';
                return;
            }
        }

        if (empty($password)) {
            $error = 'password_required';
            include __DIR__ . '/../Views/register.php';
            return;
        }

        if ($password !== $conferma_password) {
            $error = 'password_mismatch';
            include __DIR__ . '/../Views/register.php';
            return;
        }

        // Registrazione riuscita - salva nuovo utente
        $newUser = [
            'id' => count($this->users) + 1,
            'email' => $email,
            'password' => $password,
            'name' => $nome,
            'cognome' => $cognome,
            'telefono' => $telefono
        ];

        $this->users[] = $newUser;
        $this->saveUsers();

        // Login automatico
        $_SESSION['user_id'] = $newUser['id'];
        $_SESSION['user'] = [
            'id' => $newUser['id'],
            'name' => $newUser['name'],
            'cognome' => $newUser['cognome'],
            'email' => $newUser['email'],
            'telefono' => $newUser['telefono']
        ];

        // Reindirizza al dashboard con messaggio di successo
        header('Location: ?url=');
        exit;
    }

    public function logout()
    {
        session_destroy();
        header('Location: ?url=login');
        exit;
    }

    private function getGoogleConfig(): array
    {
        $configFile = __DIR__ . '/../config/google.php';
        if (!file_exists($configFile)) {
            return ['client_id' => '', 'client_secret' => '', 'redirect_uri' => ''];
        }

        $cfg = require $configFile;
        return is_array($cfg) ? $cfg : ['client_id' => '', 'client_secret' => '', 'redirect_uri' => ''];
    }

    private function isGoogleOAuthReady(array $google): bool
    {
        $cid = trim($google['client_id'] ?? '');
        $sec = trim($google['client_secret'] ?? '');

        return $cid !== ''
            && $sec !== ''
            && !str_contains($cid, 'IL_TUO_')
            && !str_contains($sec, 'IL_TUO_');
    }

    public function loginWithGoogle()
    {
        if (isLoggedIn()) {
            header('Location: ?url=');
            exit;
        }

        $google = $this->getGoogleConfig();
        $googleOauthReady = $this->isGoogleOAuthReady($google);

        // Quando richiesto dal popup (?oauth=1), avvia il vero flusso Google OAuth con scelta account
        if ($googleOauthReady && (($_GET['oauth'] ?? '') === '1')) {
            $state = bin2hex(random_bytes(16));
            $_SESSION['google_oauth_state'] = $state;

            $params = http_build_query([
                'client_id'     => $google['client_id'],
                'redirect_uri'  => $google['redirect_uri'],
                'response_type' => 'code',
                'scope'         => 'openid email profile',
                'prompt'        => 'select_account',
                'state'         => $state,
            ]);

            header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
            exit;
        }

        // Mostra sempre la pagina di scelta account DENTRO lo schermo del Pokédex
        $googleAccounts = $this->users;
        $googleClientId = $googleOauthReady ? trim($google['client_id']) : '';
        $error = $_SESSION['error'] ?? '';
        unset($_SESSION['error']);

        include __DIR__ . '/../Views/google_choose_account.php';
    }

    public function googleOneTapCallback()
    {
        $google = $this->getGoogleConfig();
        $idToken = trim($_POST['credential'] ?? '');

        if (empty($idToken) || !$this->isGoogleOAuthReady($google)) {
            $_SESSION['error'] = 'Token Google non valido.';
            header('Location: ?url=auth/google');
            exit;
        }

        $infoJson = $this->httpRequest('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken), 'GET');
        $profile = json_decode($infoJson ?: '', true);

        if (empty($profile['email']) || ($profile['aud'] ?? '') !== trim($google['client_id'])) {
            $_SESSION['error'] = 'Verifica account Google non riuscita.';
            header('Location: ?url=auth/google');
            exit;
        }

        $email = trim($profile['email']);
        $givenName = trim($profile['given_name'] ?? ($profile['name'] ?? ''));
        $familyName = trim($profile['family_name'] ?? '');
        $avatar = trim($profile['picture'] ?? '');

        $matchedIndex = null;
        foreach ($this->users as $idx => $user) {
            if (strtolower($user['email']) === strtolower($email)) {
                $matchedIndex = $idx;
                break;
            }
        }

        if ($matchedIndex !== null) {
            if ($avatar !== '') {
                $this->users[$matchedIndex]['avatar'] = $avatar;
            }
            if ($matchedIndex >= 2) {
                $this->saveUsers();
            }
            $loggedUser = $this->users[$matchedIndex];
        } else {
            $nextId = count($this->users) > 0 ? max(array_column($this->users, 'id')) + 1 : 1;
            $loggedUser = [
                'id'       => $nextId,
                'email'    => $email,
                'password' => bin2hex(random_bytes(8)),
                'name'     => $givenName ?: ucfirst(explode('@', $email)[0]),
                'cognome'  => $familyName,
                'telefono' => '',
                'avatar'   => $avatar,
                'provider' => 'google',
            ];
            $this->users[] = $loggedUser;
            $this->saveUsers();
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $loggedUser['id'];
        $_SESSION['user'] = [
            'id'       => (int) $loggedUser['id'],
            'name'     => $loggedUser['name'],
            'cognome'  => $loggedUser['cognome'] ?? '',
            'email'    => $loggedUser['email'],
            'telefono' => $loggedUser['telefono'] ?? '',
            'avatar'   => $loggedUser['avatar'] ?? $avatar,
        ];
        $_SESSION['success'] = "Accesso con Google completato ({$loggedUser['email']}).";
        header('Location: ?url=');
        exit;
    }

    public function googleCallback()
    {
        $google = $this->getGoogleConfig();
        $code = $_GET['code'] ?? '';
        $state = $_GET['state'] ?? '';

        if (empty($code) || empty($state) || !hash_equals($_SESSION['google_oauth_state'] ?? '', $state)) {
            $_SESSION['error'] = 'Accesso con Google annullato o non valido.';
            header('Location: ?url=login');
            exit;
        }
        unset($_SESSION['google_oauth_state']);

        // 1. Scambia il code con l'access_token
        $tokenPayload = http_build_query([
            'code'          => $code,
            'client_id'     => $google['client_id'],
            'client_secret' => $google['client_secret'],
            'redirect_uri'  => $google['redirect_uri'],
            'grant_type'    => 'authorization_code',
        ]);

        $tokenResponse = $this->httpRequest('https://oauth2.googleapis.com/token', 'POST', $tokenPayload, [
            'Content-Type: application/x-www-form-urlencoded',
        ]);

        $tokenData = json_decode($tokenResponse ?: '', true);
        $accessToken = $tokenData['access_token'] ?? '';

        if (empty($accessToken)) {
            $_SESSION['error'] = 'Impossibile completare l\'autenticazione con Google.';
            header('Location: ?url=login');
            exit;
        }

        // 2. Recupera profilo reale Google (nome, cognome, email, avatar/picture)
        $profileResponse = $this->httpRequest('https://www.googleapis.com/oauth2/v3/userinfo', 'GET', null, [
            'Authorization: Bearer ' . $accessToken,
        ]);

        $profile = json_decode($profileResponse ?: '', true);
        $email = trim($profile['email'] ?? '');
        $givenName = trim($profile['given_name'] ?? ($profile['name'] ?? ''));
        $familyName = trim($profile['family_name'] ?? '');
        $avatar = trim($profile['picture'] ?? '');

        if (empty($email)) {
            $_SESSION['error'] = 'Google non ha restituito un indirizzo email valido.';
            header('Location: ?url=login');
            exit;
        }

        // 3. Trova o crea l'utente salvando l'avatar reale di Google
        $matchedIndex = null;
        foreach ($this->users as $idx => $user) {
            if (strtolower($user['email']) === strtolower($email)) {
                $matchedIndex = $idx;
                break;
            }
        }

        if ($matchedIndex !== null) {
            if ($avatar !== '') {
                $this->users[$matchedIndex]['avatar'] = $avatar;
            }
            if ($givenName !== '' && empty($this->users[$matchedIndex]['name'])) {
                $this->users[$matchedIndex]['name'] = $givenName;
            }
            if ($familyName !== '' && empty($this->users[$matchedIndex]['cognome'])) {
                $this->users[$matchedIndex]['cognome'] = $familyName;
            }
            if ($matchedIndex >= 2) {
                $this->saveUsers();
            }
            $loggedUser = $this->users[$matchedIndex];
        } else {
            $nextId = count($this->users) > 0 ? max(array_column($this->users, 'id')) + 1 : 1;
            $loggedUser = [
                'id'       => $nextId,
                'email'    => $email,
                'password' => bin2hex(random_bytes(8)),
                'name'     => $givenName ?: ucfirst(explode('@', $email)[0]),
                'cognome'  => $familyName,
                'telefono' => '',
                'avatar'   => $avatar,
                'provider' => 'google',
            ];
            $this->users[] = $loggedUser;
            $this->saveUsers();
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $loggedUser['id'];
        $_SESSION['user'] = [
            'id'       => (int) $loggedUser['id'],
            'name'     => $loggedUser['name'],
            'cognome'  => $loggedUser['cognome'] ?? '',
            'email'    => $loggedUser['email'],
            'telefono' => $loggedUser['telefono'] ?? '',
            'avatar'   => $loggedUser['avatar'] ?? $avatar,
        ];
        $_SESSION['success'] = "Accesso con Google completato ({$loggedUser['email']}).";

        // Se aperto dal popup sopra il Pokédex, aggiorna lo schermo del Pokédex e chiude il popup
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Accesso completato</title></head><body>';
        echo '<script>
            if (window.opener && !window.opener.closed) {
                window.opener.location.href = "/pokemon/public/";
                window.close();
            } else {
                window.location.href = "/pokemon/public/";
            }
        </script>';
        echo '</body></html>';
        exit;
    }

    private function httpRequest(string $url, string $method = 'GET', ?string $body = null, array $headers = []): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            if ($method === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body ?? '');
            }
            if (!empty($headers)) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            }
            $res = curl_exec($ch);
            curl_close($ch);
            return is_string($res) ? $res : null;
        }

        $opts = [
            'http' => [
                'method'  => $method,
                'header'  => implode("\r\n", $headers),
                'content' => $body ?? '',
                'timeout' => 15,
            ],
        ];
        $res = @file_get_contents($url, false, stream_context_create($opts));
        return is_string($res) ? $res : null;
    }

    public function handleGoogleAccount()
    {
        $selectedId = (int) ($_POST['account_id'] ?? 0);
        $customEmail = trim($_POST['custom_email'] ?? '');
        $customName = trim($_POST['custom_name'] ?? '');
        $customCognome = trim($_POST['custom_cognome'] ?? '');

        // Caso 1: selezione di un account esistente dalla lista
        if ($selectedId > 0) {
            foreach ($this->users as $user) {
                if ((int) $user['id'] === $selectedId) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['user'] = [
                        'id' => (int) $user['id'],
                        'name' => $user['name'],
                        'cognome' => $user['cognome'] ?? '',
                        'email' => $user['email'],
                        'telefono' => $user['telefono'] ?? '',
                        'avatar' => $user['avatar'] ?? '',
                    ];
                    $_SESSION['success'] = "Accesso con Google completato ({$user['email']}).";
                    header('Location: ?url=');
                    exit;
                }
            }
        }

        // Caso 2: "Usa un altro account" (accesso o nuova registrazione con Google)
        if (!empty($customEmail)) {
            if (filter_var($customEmail, FILTER_VALIDATE_EMAIL) === false) {
                $_SESSION['error'] = 'Inserisci un indirizzo email Google valido.';
                header('Location: ?url=auth/google');
                exit;
            }

            // Se l'email esiste già, effettua l'accesso diretto
            foreach ($this->users as $user) {
                if (strtolower($user['email']) === strtolower($customEmail)) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['user'] = [
                        'id' => (int) $user['id'],
                        'name' => $user['name'],
                        'cognome' => $user['cognome'] ?? '',
                        'email' => $user['email'],
                        'telefono' => $user['telefono'] ?? '',
                        'avatar' => $user['avatar'] ?? '',
                    ];
                    $_SESSION['success'] = "Bentornato! Accesso con Google completato ({$user['email']}).";
                    header('Location: ?url=');
                    exit;
                }
            }

            // Altrimenti registra e salva il nuovo account Google in users.json
            $fallbackName = ucfirst(explode('@', $customEmail)[0]);
            $nextId = count($this->users) > 0 ? max(array_column($this->users, 'id')) + 1 : 1;

            $newUser = [
                'id' => $nextId,
                'email' => $customEmail,
                'password' => bin2hex(random_bytes(8)),
                'name' => $customName !== '' ? $customName : $fallbackName,
                'cognome' => $customCognome,
                'telefono' => '',
                'provider' => 'google',
            ];

            $this->users[] = $newUser;
            $this->saveUsers();

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $newUser['id'];
            $_SESSION['user'] = [
                'id' => (int) $newUser['id'],
                'name' => $newUser['name'],
                'cognome' => $newUser['cognome'],
                'email' => $newUser['email'],
                'telefono' => '',
            ];
            $_SESSION['success'] = "Account Google registrato e collegato ({$newUser['email']}).";
            header('Location: ?url=');
            exit;
        }

        $_SESSION['error'] = 'Seleziona un account o inserisci una nuova email Google.';
        header('Location: ?url=auth/google');
        exit;
    }

    public function loginWithGithub()
    {
            $this->socialLogin('GitHub', 'github@example.com', 'GitHub User');
    }


        private function socialLogin(string $provider, string $email, string $name): void
    {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $provider === 'Google' ? 9001 : 9002;
            $_SESSION['user'] = [
                'id' => $_SESSION['user_id'],
                'name' => $name,
                'cognome' => '',
                'email' => $email,
                'telefono' => '',
            ];
            $_SESSION['success'] = "Accesso con {$provider} completato.";
            header('Location: ?url=');
        exit;
    }
}
