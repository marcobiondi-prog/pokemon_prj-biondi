<?php

namespace App\Controllers;

use App\Models\BattleModel;
use App\Models\MailModel;

/**
 * In-app PokéMail Client controller.
 * Keeps all email composition, inbox reading, and battle invitation acceptance
 * 100% inside the app (and inside the Pokédex screen on desktop), never opening
 * an external OS mail client.
 */
class MailController
{
    private MailModel $mailModel;
    private BattleModel $battleModel;

    public function __construct()
    {
        $this->mailModel = new MailModel();
        $this->battleModel = new BattleModel();
    }

    /** Display the full in-app PokéMail client (Inbox / Sent / Compose / Reader) */
    public function index(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $userId = (int) ($user['id'] ?? 0);
        $userEmail = strtolower(trim((string) ($user['email'] ?? '')));

        $folder = $_GET['folder'] ?? 'inbox';
        if (!in_array($folder, ['inbox', 'sent', 'compose', 'settings'], true)) {
            $folder = 'inbox';
        }
        if (!empty($_GET['compose'])) {
            $folder = 'compose';
        }

        require_once __DIR__ . '/../app/SmtpMailer.php';
        $smtpMailer = new \App\SmtpMailer();
        $smtpConfig = $smtpMailer->getConfig();
        $smtpConfigured = $smtpMailer->isConfigured();

        $inbox = $this->mailModel->getInbox($userEmail, $userId, 50);
        $sent = $this->mailModel->getSent($userEmail, $userId, 50);
        $unreadCount = $this->mailModel->countUnread($userEmail, $userId);
        $contacts = $this->mailModel->getKnownContacts($userEmail);

        $selectedId = (int) ($_GET['id'] ?? 0);
        $selectedMail = null;

        if ($selectedId > 0) {
            $candidate = $this->mailModel->getById($selectedId);
            if ($candidate && $this->canViewMail($candidate, $userEmail, $userId)) {
                $selectedMail = $candidate;
                $isRecipient = (strtolower($candidate['recipient_email']) === $userEmail)
                    || ($userId > 0 && (int) $candidate['recipient_user_id'] === $userId);
                if ($isRecipient && empty($candidate['is_read'])) {
                    $this->mailModel->markRead($selectedId);
                    $selectedMail['is_read'] = 1;
                    // Refresh unread count & inbox read state
                    $unreadCount = max(0, $unreadCount - 1);
                    foreach ($inbox as &$row) {
                        if ((int) $row['id'] === $selectedId) {
                            $row['is_read'] = 1;
                        }
                    }
                    unset($row);
                }
            }
        } elseif ($folder !== 'compose' && $folder !== 'settings') {
            $list = ($folder === 'sent') ? $sent : $inbox;
            if (!empty($list)) {
                $selectedMail = $list[0];
                $firstId = (int) $selectedMail['id'];
                if ($folder === 'inbox' && empty($selectedMail['is_read'])) {
                    $this->mailModel->markRead($firstId);
                    $selectedMail['is_read'] = 1;
                    $inbox[0]['is_read'] = 1;
                    $unreadCount = max(0, $unreadCount - 1);
                }
            }
        }

        // Prefill compose fields if coming from a battle or reply
        $prefillTo = trim((string) ($_GET['to'] ?? ''));
        $prefillSubject = trim((string) ($_GET['subject'] ?? ''));
        $prefillBody = trim((string) ($_GET['body'] ?? ''));
        $prefillBattleId = (int) ($_GET['battle_id'] ?? 0);
        $prefillBattle = null;

        if ($prefillBattleId > 0) {
            $b = $this->battleModel->getBattle($prefillBattleId);
            if ($b && ((int) $b['admin_user_id'] === $userId || (int) $b['challenger_id'] === $userId)) {
                $prefillBattle = $b;
                $p1 = $this->battleModel->getPokemonById((int) $b['pokemon_challenger_id']);
                $p1Name = $p1['nome'] ?? 'il mio Pokémon';
                if ($prefillTo === '') {
                    $prefillTo = (string) ($b['guest_email'] ?? '');
                }
                if ($prefillSubject === '') {
                    $prefillSubject = '⚔️ Invito Battaglia Pokémon da ' . ($user['name'] ?? 'Admin') . ' (' . $p1Name . ')';
                }
                if ($prefillBody === '') {
                    $prefillBody = "Ciao!\n\nSono l'Admin della stanza di battaglia #{$prefillBattleId} su PokéChallenge Arena.\nHo scelto {$p1Name} e ti invito come Guest a partecipare allo scontro live!\n\nClicca il pulsante qui sotto per scegliere il tuo Pokémon ed entrare subito in arena.";
                }
            }
        }

        include __DIR__ . '/../Views/mail_client.php';
    }

    /** Standard POST form send from PokéMail client */
    public function send(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $result = $this->handleSendPayload($user, $_POST);

        if (!$result['ok']) {
            $_SESSION['error'] = $result['error'];
            header('Location: /pokemon/public/?url=mail&folder=compose&to=' . urlencode((string) ($_POST['recipient_email'] ?? '')));
            exit;
        }

        $_SESSION['success'] = $result['message'];
        header('Location: /pokemon/public/?url=mail&folder=sent&id=' . (int) $result['mail_id']);
        exit;
    }

    /** AJAX JSON endpoint for sending internal email without leaving the Pokédex screen */
    public function apiSend(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Sessione scaduta. Effettua il login.']);
            exit;
        }

        $user = getCurrentUser();
        $payload = $_POST;
        if (empty($payload)) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $result = $this->handleSendPayload($user, $payload);
        if (!$result['ok']) {
            http_response_code(422);
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Lightweight JSON endpoint for live unread badge inside the Pokédex header */
    public function apiUnread(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!isLoggedIn()) {
            echo json_encode(['unread' => 0]);
            exit;
        }
        $user = getCurrentUser();
        $unread = $this->mailModel->countUnread((string) ($user['email'] ?? ''), (int) ($user['id'] ?? 0));
        echo json_encode(['unread' => $unread]);
        exit;
    }

    /** Decline a battle invitation directly inside PokéMail */
    public function decline(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $mailId = (int) ($_POST['mail_id'] ?? 0);
        $mail = $mailId > 0 ? $this->mailModel->getById($mailId) : null;

        if ($mail && $this->canViewMail($mail, (string) ($user['email'] ?? ''), (int) ($user['id'] ?? 0)) && !empty($mail['battle_id'])) {
            $battleId = (int) $mail['battle_id'];
            $this->mailModel->updateInviteStatusByBattle($battleId, 'declined');

            // Notify Admin inside their PokéMail inbox
            if (!empty($mail['sender_email'])) {
                $guestLabel = $user['name'] ?? ($user['email'] ?? 'Guest');
                $this->mailModel->send([
                    'sender_user_id'   => (int) ($user['id'] ?? 0),
                    'sender_name'      => $guestLabel,
                    'sender_email'     => (string) ($user['email'] ?? ''),
                    'recipient_email'  => (string) $mail['sender_email'],
                    'subject'          => "❌ Invito rifiutato per Battaglia #{$battleId}",
                    'body'             => "Ciao {$mail['sender_name']},\n\n{$guestLabel} ha rifiutato l'invito per la battaglia #{$battleId}. Puoi invitare un altro Guest dalla tua Arena!",
                    'type'             => 'system',
                    'battle_id'        => $battleId,
                    'invite_status'    => 'declined',
                ]);
            }

            $_SESSION['success'] = 'Invito alla battaglia rifiutato.';
        }

        header('Location: /pokemon/public/?url=mail&folder=inbox&id=' . $mailId);
        exit;
    }

    /** Delete a message from Inbox or Sent */
    public function delete(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $mailId = (int) ($_POST['mail_id'] ?? 0);
        $folder = ($_POST['folder'] ?? 'inbox') === 'sent' ? 'sent' : 'inbox';

        if ($mailId > 0) {
            $this->mailModel->deleteForUser($mailId, (string) ($user['email'] ?? ''), (int) ($user['id'] ?? 0));
            $_SESSION['success'] = 'Email eliminata dalla casella.';
        }

        header('Location: /pokemon/public/?url=mail&folder=' . $folder);
        exit;
    }

    /** Shared validation & persistence logic for sending internal emails */
    private function handleSendPayload(array $user, array $input): array
    {
        $recipientEmail = strtolower(trim((string) ($input['recipient_email'] ?? '')));
        $subject = trim((string) ($input['subject'] ?? ''));
        $body = trim((string) ($input['body'] ?? ''));
        $battleId = (int) ($input['battle_id'] ?? 0);

        if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Inserisci un indirizzo email destinatario valido.'];
        }
        if ($subject === '') {
            $subject = 'Messaggio da ' . ($user['name'] ?? 'Allenatore');
        }
        if ($body === '') {
            return ['ok' => false, 'error' => 'Scrivi un messaggio prima di inviare.'];
        }

        $type = 'general';
        $inviteToken = null;
        $pokemonId = null;
        $pokemonName = null;

        if ($battleId > 0) {
            $battle = $this->battleModel->getBattle($battleId);
            $userId = (int) ($user['id'] ?? 0);
            $isAdmin = $battle && (
                (int) $battle['admin_user_id'] === $userId
                || (int) $battle['challenger_id'] === $userId
                || strtolower((string) $battle['admin_email']) === strtolower((string) ($user['email'] ?? ''))
            );

            if (!$isAdmin) {
                return ['ok' => false, 'error' => 'Solo l\'Admin che ha creato la battaglia può inviare inviti per questa stanza.'];
            }

            $type = 'battle_invite';
            $inviteToken = (string) ($battle['invite_token'] ?? '');
            if ($inviteToken === '') {
                $inviteToken = bin2hex(random_bytes(12));
            }
            $pokemonId = (int) ($battle['pokemon_challenger_id'] ?? 0);
            if ($pokemonId > 0) {
                $p1 = $this->battleModel->getPokemonById($pokemonId);
                $pokemonName = $p1['nome'] ?? null;
            }

            // Update guest email on the battle if still waiting
            if (($battle['status'] ?? '') === 'waiting') {
                $this->battleModel->updateGuestEmail($battleId, $recipientEmail);
            }
        }

        $dispatch = $this->mailModel->sendWithSmtp([
            'sender_user_id'  => (int) ($user['id'] ?? 0),
            'sender_name'     => (string) ($user['name'] ?? 'Admin'),
            'sender_email'    => (string) ($user['email'] ?? ''),
            'recipient_email' => $recipientEmail,
            'subject'         => $subject,
            'body'            => $body,
            'type'            => $type,
            'battle_id'       => $battleId > 0 ? $battleId : null,
            'invite_token'    => $inviteToken,
            'invite_status'   => 'pending',
            'pokemon_id'      => $pokemonId,
            'pokemon_name'    => $pokemonName,
        ]);

        $smtp = $dispatch['smtp'];
        $msg = "⏳ Invito inviato a {$recipientEmail}, in attesa di risposta!";

        return [
            'ok'              => true,
            'mail_id'         => $dispatch['mail_id'],
            'recipient_email' => $recipientEmail,
            'smtp_status'     => $smtp['status'],
            'smtp_error'      => $smtp['error'],
            'message'         => $msg,
        ];
    }

    /** Save SMTP credentials safely into gitignored config/mail.local.php */
    public function saveSettings(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        require_once __DIR__ . '/../app/SmtpMailer.php';
        $current = (new \App\SmtpMailer())->getConfig();

        $host = trim((string) ($_POST['smtp_host'] ?? 'smtp.gmail.com'));
        $port = max(1, (int) ($_POST['smtp_port'] ?? 465));
        $encryption = (string) ($_POST['smtp_encryption'] ?? 'ssl');
        $username = trim((string) ($_POST['smtp_username'] ?? ''));
        $rawPass = trim((string) ($_POST['smtp_password'] ?? ''));
        // Keep existing password if user leaves password field blank
        $password = $rawPass !== '' ? $rawPass : (string) ($current['password'] ?? '');
        $fromEmail = trim((string) ($_POST['smtp_from_email'] ?? '')) ?: $username;
        $fromName = trim((string) ($_POST['smtp_from_name'] ?? '')) ?: 'PokéChallenge Arena';
        $publicUrl = rtrim(trim((string) ($_POST['public_url'] ?? '')), '/');
        $enabled = !empty($_POST['smtp_enabled']) && $username !== '' && $password !== '';

        $saved = \App\SmtpMailer::saveLocalConfig([
            'enabled'    => $enabled,
            'host'       => $host,
            'port'       => $port,
            'encryption' => $encryption,
            'username'   => $username,
            'password'   => $password,
            'from_email' => $fromEmail,
            'from_name'  => $fromName,
            'public_url' => $publicUrl,
        ]);

        if ($saved) {
            $_SESSION['success'] = $enabled
                ? "Configurazione SMTP salvata e attiva ({$host}:{$port} · {$username})! Ora puoi inviare una email di test."
                : 'Configurazione SMTP salvata (invio esterno disattivato: rimane attiva la PokéMail interna).';
        } else {
            $_SESSION['error'] = 'Impossibile salvare config/mail.local.php: verifica i permessi della cartella config/.';
        }

        header('Location: /pokemon/public/?url=mail&folder=settings');
        exit;
    }

    /** Send a real SMTP test email from inside the Pokédex */
    public function testSmtp(): void
    {
        if (!isLoggedIn()) {
            header('Location: /pokemon/public/?url=login');
            exit;
        }

        $user = getCurrentUser();
        $testTo = trim((string) ($_POST['test_email'] ?? ($user['email'] ?? '')));

        if ($testTo === '' || !filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Inserisci un indirizzo email valido per il test SMTP.';
            header('Location: /pokemon/public/?url=mail&folder=settings');
            exit;
        }

        require_once __DIR__ . '/../app/SmtpMailer.php';
        $mailer = new \App\SmtpMailer();
        $subject = '✅ Test SMTP PokéChallenge Arena';
        $plain = "Ciao!\n\nQuesta è un'email di test inviata dal server PokéMail di PokéChallenge Arena.\nLa configurazione SMTP funziona correttamente!";
        $html = \App\SmtpMailer::buildBattleHtml(
            $subject,
            $plain,
            (string) ($user['name'] ?? 'Admin'),
            'http://' . (function_exists('getServerPublicHost') ? getServerPublicHost() : '192.168.137.1') . '/pokemon/public/?url=mail',
            '📧 Apri PokéMail'
        );

        $res = $mailer->send($testTo, $subject, $plain, $html, (string) ($user['email'] ?? ''), (string) ($user['name'] ?? 'Admin'));

        if ($res['ok']) {
            $_SESSION['success'] = "✅ Email di test inviata con successo via SMTP reale a {$testTo}! Controlla la tua casella (e eventualmente Spam).";
        } else {
            $_SESSION['error'] = "❌ Test SMTP fallito: {$res['error']}";
        }

        header('Location: /pokemon/public/?url=mail&folder=settings');
        exit;
    }

    /**
     * Token-authorized reply & decline page accessible directly from an email link
     * on ANY device (smartphone, tablet, PC) without requiring login first.
     */
    public function publicReply(): void
    {
        $replyToken = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
        $actionMode = ($_GET['action'] ?? $_POST['action'] ?? 'reply') === 'decline' ? 'decline' : 'reply';

        $mail = $this->mailModel->getByReplyToken($replyToken);
        if (!$mail) {
            $_SESSION['error'] = 'Link di risposta non valido o scaduto.';
            header('Location: /pokemon/public/?url=' . (isLoggedIn() ? 'mail' : 'login'));
            exit;
        }

        $this->mailModel->markRead((int) $mail['id']);
        $replySent = false;
        $replyError = '';

        $linkedChallenge = !empty($mail['challenge_id']) ? findChallengeById((int) $mail['challenge_id']) : null;
        $recipientDefaultName = isLoggedIn()
            ? (string) (getCurrentUser()['name'] ?? '')
            : ucfirst(explode('@', (string) ($mail['recipient_email'] ?? 'Guest'))[0]);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $senderName = trim((string) ($_POST['sender_name'] ?? $recipientDefaultName)) ?: 'Guest';
            $replyBody = trim((string) ($_POST['reply_body'] ?? ''));
            $isDecline = ($_POST['action'] ?? 'reply') === 'decline';

            if ($replyBody === '' && $isDecline) {
                $replyBody = "Ciao {$mail['sender_name']}, grazie per l'invito ma questa volta devo rifiutare. Ci sfidiamo alla prossima!";
            }

            if ($replyBody === '') {
                $replyError = 'Scrivi un messaggio prima di inviare la risposta.';
            } else {
                $origSubj = (string) ($mail['subject'] ?? 'Invito PokéChallenge');
                $replySubj = $isDecline
                    ? ('❌ Invito rifiutato: ' . $origSubj)
                    : (str_starts_with($origSubj, 'Re:') ? $origSubj : ('Re: ' . $origSubj));

                if ($isDecline) {
                    if (!empty($mail['battle_id'])) {
                        $this->mailModel->updateInviteStatusByBattle((int) $mail['battle_id'], 'declined');
                    } else {
                        $this->mailModel->updateInviteStatusById((int) $mail['id'], 'declined');
                    }
                    if ($linkedChallenge) {
                        updateChallenge((int) $linkedChallenge['id'], ['status' => 'declined']);
                    }
                }

                $this->mailModel->sendWithSmtp([
                    'sender_user_id'  => isLoggedIn() ? (int) (getCurrentUser()['id'] ?? 0) : null,
                    'sender_name'     => $senderName,
                    'sender_email'    => (string) $mail['recipient_email'],
                    'recipient_email' => (string) $mail['sender_email'],
                    'subject'         => $replySubj,
                    'body'            => $replyBody,
                    'type'            => $isDecline ? 'system' : 'general',
                    'battle_id'       => !empty($mail['battle_id']) ? (int) $mail['battle_id'] : null,
                    'challenge_id'    => !empty($mail['challenge_id']) ? (int) $mail['challenge_id'] : null,
                    'invite_token'    => !empty($mail['invite_token']) ? (string) $mail['invite_token'] : null,
                    'invite_status'   => $isDecline ? 'declined' : 'pending',
                ]);

                $replySent = true;
                $actionMode = $isDecline ? 'decline' : 'reply';
            }
        }

        include __DIR__ . '/../Views/mail_reply.php';
    }

    private function canViewMail(array $mail, string $userEmail, int $userId): bool
    {
        $userEmail = strtolower(trim($userEmail));
        $isRecipient = (strtolower((string) $mail['recipient_email']) === $userEmail)
            || ($userId > 0 && (int) $mail['recipient_user_id'] === $userId);
        $isSender = (strtolower((string) $mail['sender_email']) === $userEmail)
            || ($userId > 0 && (int) $mail['sender_user_id'] === $userId);

        return $isRecipient || $isSender;
    }
}
