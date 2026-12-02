<?php

namespace App\Controllers;

use App\Models\BattleModel;
use App\Models\MailModel;

class ChallengeController
{
    public function create()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $opponents = getOtherUsers((int) $user['id']);
        $contacts = (new MailModel())->getKnownContacts((string) ($user['email'] ?? ''));
        include __DIR__ . '/../Views/create_challenge.php';
    }

    public function store()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $challengedId = (int) ($_POST['challenged_id'] ?? 0);
        $guestEmail = strtolower(trim((string) ($_POST['guest_email'] ?? '')));
        $pokemonChallengerID = (int) ($_POST['pokemon_challenger_id'] ?? 0);

        if ($guestEmail === '' && $challengedId > 0) {
            $opp = findUserById($challengedId);
            if ($opp && !empty($opp['email'])) {
                $guestEmail = strtolower(trim((string) $opp['email']));
            }
        }

        if ($title === '' || $description === '' || ($challengedId <= 0 && $guestEmail === '')) {
            $_SESSION['error'] = 'Compila titolo, descrizione e scegli un avversario (o inserisci la sua email).';
            header('Location: /pokemon/public/?url=challenges/create');
            exit;
        }

        if ($guestEmail !== '' && !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Inserisci un indirizzo email valido per il Guest.';
            header('Location: /pokemon/public/?url=challenges/create');
            exit;
        }

        $user = getCurrentUser();
        $inviteToken = bin2hex(random_bytes(12));

        $challenge = [
            'title'                 => $title,
            'description'           => $description,
            'challenger_id'         => (int) $user['id'],
            'challenger_name'       => (string) ($user['name'] ?? 'Admin'),
            'challenger_email'      => strtolower(trim((string) ($user['email'] ?? ''))),
            'challenged_id'         => $challengedId,
            'guest_email'           => $guestEmail,
            'guest_name'            => '',
            'invite_token'          => $inviteToken,
            'pokemon_challenger_id' => $pokemonChallengerID ?: null,
            'pokemon_challenged_id' => null,
            'progress_challenger'   => 0,
            'progress_challenged'   => 0,
            'status'                => 'pending',
            'created_at'            => date('Y-m-d H:i:s'),
        ];

        $challengeId = saveChallenge($challenge);

        // Invia automaticamente l'invito via PokéMail interna + SMTP reale
        if ($guestEmail !== '') {
            $p1Name = null;
            if ($pokemonChallengerID > 0) {
                $p1 = findPokemonById($pokemonChallengerID);
                $p1Name = $p1['nome'] ?? null;
            }
            $adminName = (string) ($user['name'] ?? 'Admin');
            $body = "Ciao!\n\n{$adminName} ti ha sfidato nella Challenge \"{$title}\" su PokéChallenge Arena!\n\nDescrizione:\n{$description}\n\nPuoi accettare e accedere alla Challenge direttamente da qualsiasi dispositivo (smartphone, tablet o PC) oppure rispondere a questo invito usando i pulsanti qui sotto!";

            $mailModel = new MailModel();
            $mailModel->sendWithSmtp([
                'sender_user_id'  => (int) $user['id'],
                'sender_name'     => $adminName,
                'sender_email'    => (string) ($user['email'] ?? ''),
                'recipient_email' => $guestEmail,
                'subject'         => "🎯 Invito Challenge: {$title} (da {$adminName})",
                'body'            => $body,
                'type'            => 'battle_invite',
                'challenge_id'    => $challengeId,
                'invite_token'    => $inviteToken,
                'invite_status'   => 'pending',
                'pokemon_id'      => $pokemonChallengerID ?: null,
                'pokemon_name'    => $p1Name,
            ]);

            $_SESSION['success'] = "⏳ Invito Challenge inviato a {$guestEmail}, in attesa di risposta!";
        } else {
            $_SESSION['success'] = 'Challenge creata con successo!';
        }

        header('Location: /pokemon/public/?url=challenges/show&id=' . $challengeId);
        exit;
    }

    /** Zero-login Guest entry point from email link (`?url=challenges/join&token=...`) on any device */
    public function join()
    {
        $token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
        $challenge = findChallengeByToken($token);

        if (!$challenge) {
            $_SESSION['error'] = 'Invito Challenge non trovato o scaduto.';
            header('Location: /pokemon/public/?url=' . (isLoggedIn() ? 'dashboard' : 'login'));
            exit;
        }

        $challengeId = (int) $challenge['id'];
        $currentUser = isLoggedIn() ? getCurrentUser() : null;
        $guestEmail = (string) ($challenge['guest_email'] ?? '');
        $defaultGuestName = $currentUser
            ? (string) ($currentUser['name'] ?? 'Guest')
            : ($guestEmail ? ucfirst(explode('@', $guestEmail)[0]) : 'Guest');
        $challengerPokemon = !empty($challenge['pokemon_challenger_id'])
            ? findPokemonById((int) $challenge['pokemon_challenger_id'])
            : null;
        $challengerName = (string) ($challenge['challenger_name'] ?? 'Admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $guestName = trim((string) ($_POST['guest_name'] ?? $defaultGuestName)) ?: 'Guest';
            $guestPokemonId = (int) ($_POST['pokemon_challenged_id'] ?? 0);

            if (!$currentUser) {
                $gEmail = $guestEmail ?: ('guest_ch_' . $challengeId . '@pokechallenge.local');
                $gId = 800000 + $challengeId;
                $_SESSION['user_id'] = $gId;
                $_SESSION['user'] = [
                    'id'       => $gId,
                    'email'    => $gEmail,
                    'name'     => $guestName,
                    'is_guest' => true,
                ];
                $currentUser = $_SESSION['user'];
            }

            $changes = [
                'status'       => 'accepted',
                'guest_name'   => $guestName,
                'challenged_id'=> (int) ($challenge['challenged_id'] ?: ($currentUser['id'] ?? 0)),
            ];
            if ($guestPokemonId > 0) {
                $changes['pokemon_challenged_id'] = $guestPokemonId;
            }
            updateChallenge($challengeId, $changes);

            // Also notify Admin via PokéMail + SMTP
            $adminEmail = trim((string) ($challenge['challenger_email'] ?? ''));
            if ($adminEmail !== '') {
                $p2 = $guestPokemonId > 0 ? findPokemonById($guestPokemonId) : null;
                $p2Label = $p2 ? " con {$p2['nome']}" : '';
                (new MailModel())->sendWithSmtp([
                    'sender_user_id'  => (int) ($currentUser['id'] ?? 0),
                    'sender_name'     => $guestName,
                    'sender_email'    => (string) ($currentUser['email'] ?? $guestEmail),
                    'recipient_email' => $adminEmail,
                    'subject'         => "✅ {$guestName} ha accettato la Challenge \"{$challenge['title']}\"!",
                    'body'            => "Ciao {$challengerName},\n\n{$guestName} ha accettato la tua Challenge \"{$challenge['title']}\"{$p2Label}!\nApri la Challenge per seguire i progressi o scendere in Arena!",
                    'type'            => 'system',
                    'challenge_id'    => $challengeId,
                    'invite_token'    => $token,
                    'invite_status'   => 'accepted',
                    'pokemon_id'      => $guestPokemonId ?: null,
                    'pokemon_name'    => $p2['nome'] ?? null,
                ]);
            }

            $_SESSION['guest_challenges'][$challengeId] = true;
            $_SESSION['success'] = "✅ Hai accettato la Challenge \"{$challenge['title']}\"! Benvenuto!";
            header('Location: /pokemon/public/?url=challenges/show&id=' . $challengeId . '&token=' . urlencode($token));
            exit;
        }

        include __DIR__ . '/../Views/challenge_join.php';
    }

    public function show()
    {
        $challengeId = (int) ($_GET['id'] ?? 0);
        $token = trim((string) ($_GET['token'] ?? ''));

        $challenge = $token !== '' ? findChallengeByToken($token) : ($challengeId > 0 ? findChallengeById($challengeId) : null);
        if (!$challenge) {
            $_SESSION['error'] = 'Challenge non trovata';
            header('Location: /pokemon/public/?url=' . (isLoggedIn() ? 'dashboard' : 'login'));
            exit;
        }

        // Allow token-based Guest access from any device without login wall
        if (!isLoggedIn()) {
            if ($token !== '' && !empty($challenge['invite_token']) && hash_equals((string) $challenge['invite_token'], $token)) {
                $gEmail = (string) ($challenge['guest_email'] ?? ('guest_ch_' . (int) $challenge['id'] . '@pokechallenge.local'));
                $gName = (string) ($challenge['guest_name'] ?: ucfirst(explode('@', $gEmail)[0]));
                $gId = 800000 + (int) $challenge['id'];
                $_SESSION['user_id'] = $gId;
                $_SESSION['user'] = ['id' => $gId, 'email' => $gEmail, 'name' => $gName, 'is_guest' => true];
            } else {
                header('Location: /pokemon/public/?url=login');
                exit;
            }
        }

        $user = getCurrentUser();
        $opponent = getOpponent($challenge, (int) $user['id']);
        include __DIR__ . '/../Views/challenge_detail.php';
    }

    public function accept()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $challengeId = (int) ($_POST['challenge_id'] ?? $_GET['id'] ?? 0);
        if ($challengeId > 0) {
            updateChallenge($challengeId, ['status' => 'accepted']);
        }

        $_SESSION['success'] = 'Challenge accettata!';
        header('Location: /pokemon/public/');
        exit;
    }

    public function delete()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $challengeId = (int) ($_POST['challenge_id'] ?? 0);
        if (!$challengeId) {
            $_SESSION['error'] = 'Challenge non trovata';
            header('Location: /pokemon/public/');
            exit;
        }

        $challenge = findChallengeById($challengeId);
        if (!$challenge) {
            $_SESSION['error'] = 'Challenge non trovata';
            header('Location: /pokemon/public/');
            exit;
        }

        $user = getCurrentUser();
        if ((int) $challenge['challenger_id'] !== (int) $user['id']) {
            $_SESSION['error'] = 'Non hai il permesso di eliminare questa challenge';
            header('Location: /pokemon/public/');
            exit;
        }

        if (deleteChallenge($challengeId)) {
            $_SESSION['success'] = 'Challenge eliminata con successo!';
        } else {
            $_SESSION['error'] = 'Errore durante l\'eliminazione della challenge';
        }

        header('Location: /pokemon/public/');
        exit;
    }
}
