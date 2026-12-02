<?php $title = 'Rispondi all\'Invito - PokéMail'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
<?php
    $lp = $linkPrefix ?? '?url=';
    $mBattleId = (int) ($mail['battle_id'] ?? 0);
    $mChallengeId = (int) ($mail['challenge_id'] ?? 0);
    $mInviteToken = (string) ($mail['invite_token'] ?? '');
    $mP1Id = (int) ($mail['pokemon_challenger_id'] ?? ($linkedChallenge['pokemon_challenger_id'] ?? 0));
    $mP1Name = (string) ($mail['p1_nome'] ?? '');
    $isDeclineMode = ($actionMode ?? 'reply') === 'decline';
?>
<div class="challenge-form">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; margin-bottom:8px;">
        <h2 style="margin:0;"><?php echo $isDeclineMode ? '❌ Rifiuta Invito' : '💬 Rispondi all\'Invito'; ?></h2>
        <span class="pokemail-address-pill">Da: <?php echo htmlspecialchars((string) ($mail['sender_name'] ?: $mail['sender_email'])); ?></span>
    </div>

    <div class="pokemail-invite-card" style="margin-bottom: 14px;">
        <div class="pokemail-invite-card-top">
            <?php if ($mP1Id > 0): ?>
                <img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/<?php echo $mP1Id; ?>.gif"
                     onerror="this.onerror=null;this.src='https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/<?php echo $mP1Id; ?>.png';"
                     alt="Pokémon" class="pokemail-invite-sprite" onclick="openPokemonSheet(<?php echo $mP1Id; ?>)">
            <?php endif; ?>
            <div class="pokemail-invite-info">
                <div class="pokemail-invite-kicker">
                    👑 <?php echo htmlspecialchars((string) ($mail['sender_name'] ?: 'Admin')); ?> · <?php echo htmlspecialchars((string) $mail['sender_email']); ?>
                </div>
                <div class="pokemail-invite-headline"><?php echo htmlspecialchars((string) $mail['subject']); ?></div>
                <div class="pokemail-invite-status-line"><?php echo nl2br(htmlspecialchars((string) $mail['body'])); ?></div>
            </div>
        </div>

        <?php if ($mInviteToken !== '' && ($mBattleId > 0 || $mChallengeId > 0)): ?>
            <div class="pokemail-invite-actions">
                <?php if ($mChallengeId > 0): ?>
                    <a href="<?php echo $lp; ?>challenges/join&token=<?php echo urlencode($mInviteToken); ?>" class="dex-action-btn dex-action-primary">
                        🎯 Accetta e Apri la Challenge
                    </a>
                <?php elseif ($mBattleId > 0): ?>
                    <a href="<?php echo $lp; ?>battle/join&token=<?php echo urlencode($mInviteToken); ?>" class="dex-action-btn dex-action-primary">
                        ⚔️ Accetta Invito e Scegli Pokémon
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($replySent)): ?>
        <div class="alert alert-success" style="margin-bottom: 14px;">
            <?php if ($isDeclineMode): ?>
                ✅ Risposta inviata: hai rifiutato l'invito. <strong><?php echo htmlspecialchars((string) $mail['sender_name']); ?></strong> è stato avvisato via PokéMail ed email!
            <?php else: ?>
                ✅ Risposta inviata con successo a <strong><?php echo htmlspecialchars((string) ($mail['sender_name'] ?: $mail['sender_email'])); ?></strong> (consegnata in PokéMail ed email)!
            <?php endif; ?>
        </div>
        <div class="form-actions">
            <?php if ($mChallengeId > 0 && $mInviteToken !== '' && !$isDeclineMode): ?>
                <a href="<?php echo $lp; ?>challenges/join&token=<?php echo urlencode($mInviteToken); ?>" class="btn btn-primary">🎯 Entra nella Challenge</a>
            <?php elseif ($mBattleId > 0 && $mInviteToken !== '' && !$isDeclineMode): ?>
                <a href="<?php echo $lp; ?>battle/join&token=<?php echo urlencode($mInviteToken); ?>" class="btn btn-primary">⚔️ Entra nella Battaglia</a>
            <?php endif; ?>
            <a href="<?php echo $lp; ?><?php echo isLoggedIn() ? 'mail' : 'login'; ?>" class="btn btn-secondary">
                <?php echo isLoggedIn() ? '📧 Apri PokéMail' : '🔐 Vai al Login'; ?>
            </a>
        </div>
    <?php else: ?>
        <?php if (!empty($replyError)): ?>
            <div class="alert alert-danger" style="margin-bottom: 12px;"><?php echo htmlspecialchars($replyError); ?></div>
        <?php endif; ?>

        <form method="POST" action="<?php echo $lp; ?>mail/reply&token=<?php echo urlencode($replyToken); ?>" class="pokemail-form">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($replyToken); ?>">

            <div class="pokemail-field">
                <label for="reply_sender_name">Il tuo nome</label>
                <input type="text" id="reply_sender_name" name="sender_name"
                       value="<?php echo htmlspecialchars($recipientDefaultName); ?>" required class="form-control">
            </div>

            <div class="pokemail-field">
                <label for="reply_body"><?php echo $isDeclineMode ? 'Motivo del rifiuto (opzionale)' : 'La tua risposta per ' . htmlspecialchars((string) ($mail['sender_name'] ?: 'Admin')); ?></label>
                <textarea id="reply_body" name="reply_body" rows="3" <?php echo $isDeclineMode ? '' : 'required'; ?> class="form-control"
                          placeholder="<?php echo $isDeclineMode ? 'Es. Non riesco adesso, giochiamo più tardi!' : 'Es. Accetto la sfida! Arrivo subito in arena!'; ?>"></textarea>
            </div>

            <div class="pokemail-compose-actions" style="flex-wrap: wrap;">
                <?php if ($isDeclineMode): ?>
                    <button type="submit" name="action" value="decline" class="btn btn-danger">❌ Conferma Rifiuto</button>
                    <button type="submit" name="action" value="reply" class="btn btn-primary">💬 Invia invece una Risposta</button>
                <?php else: ?>
                    <button type="submit" name="action" value="reply" class="btn btn-primary">📨 Invia Risposta</button>
                    <button type="submit" name="action" value="decline" class="btn btn-secondary">❌ Rifiuta Invito</button>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/layouts/footer.php'; ?>
