<?php

namespace App\Controllers;

class ChallengeController
{
    public function create()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $opponents = getOtherUsers((int) $user['id']);
        include __DIR__ . '/../Views/create_challenge.php';
    }

    public function store()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $challengedId = (int) ($_POST['challenged_id'] ?? 0);
        $pokemonChallengerID = (int) ($_POST['pokemon_challenger_id'] ?? 0);

        if (empty($title) || empty($description) || !$challengedId) {
            $_SESSION['error'] = 'Tutti i campi sono obbligatori';
            header('Location: /pokemon/lan_challenge-/public/?url=challenges/create');
            exit;
        }

        $user = getCurrentUser();
        $challenge = [
            'title' => $title,
            'description' => $description,
            'challenger_id' => (int) $user['id'],
            'challenged_id' => $challengedId,
            'pokemon_challenger_id' => $pokemonChallengerID,
            'pokemon_challenged_id' => null,
            'progress_challenger' => 0,
            'progress_challenged' => 0,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ];

        saveChallenge($challenge);

        $_SESSION['success'] = 'Challenge creata con successo!';
        header('Location: /pokemon/lan_challenge-/public/');
        exit;
    }

    public function show()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $challengeId = (int) ($_GET['id'] ?? 0);
        if (!$challengeId) {
            $_SESSION['error'] = 'Challenge non trovata';
            header('Location: /pokemon/lan_challenge-/public/');
            exit;
        }

        $challenge = findChallengeById($challengeId);
        if (!$challenge) {
            $_SESSION['error'] = 'Challenge non trovata';
            header('Location: /pokemon/lan_challenge-/public/');
            exit;
        }

        $user = getCurrentUser();
        $opponent = getOpponent($challenge, (int) $user['id']);
        include __DIR__ . '/../Views/challenge_detail.php';
    }

    public function accept()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $_SESSION['success'] = 'Challenge accettata!';
        header('Location: /pokemon/lan_challenge-/public/');
        exit;
    }

    public function delete()
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/lan_challenge-/public/?url=login');
            exit;
        }

        $challengeId = (int) ($_POST['challenge_id'] ?? 0);
        if (!$challengeId) {
            $_SESSION['error'] = 'Challenge non trovata';
            header('Location: /pokemon/lan_challenge-/public/');
            exit;
        }

        $challenge = findChallengeById($challengeId);
        if (!$challenge) {
            $_SESSION['error'] = 'Challenge non trovata';
            header('Location: /pokemon/lan_challenge-/public/');
            exit;
        }

        $user = getCurrentUser();
        // Verifica che l'utente sia lo sfidante della challenge
        if ((int) $challenge['challenger_id'] !== (int) $user['id']) {
            $_SESSION['error'] = 'Non hai il permesso di eliminare questa challenge';
            header('Location: /pokemon/lan_challenge-/public/');
            exit;
        }

        if (deleteChallenge($challengeId)) {
            $_SESSION['success'] = 'Challenge eliminata con successo!';
        } else {
            $_SESSION['error'] = 'Errore durante l\'eliminazione della challenge';
        }

        header('Location: /pokemon/lan_challenge-/public/');
        exit;
    }
}
