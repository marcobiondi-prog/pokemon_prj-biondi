<?php $title = 'PokéMail - Client Interno'; require __DIR__ . '/layouts/header.php'; ?>
<?php
    $lp = $linkPrefix ?? '?url=';
    $activeList = ($folder === 'sent') ? $sent : $inbox;
    $myEmail = strtolower(trim((string) ($user['email'] ?? '')));
?>
<div class="pokemail-shell">
    <!-- Topbar PokéMail -->
    <div class="pokemail-header">
        <div class="pokemail-header-left">
            <h2 class="pokemail-title">📧 PokéMail</h2>
            <span class="pokemail-address-pill" title="Il tuo indirizzo email interno"><?php echo htmlspecialchars($myEmail ?: 'Allenatore'); ?></span>
        </div>
        <div class="pokemail-folder-tabs" role="tablist">
            <a href="<?php echo $lp; ?>mail&folder=inbox" class="pokemail-tab <?php echo $folder === 'inbox' ? 'is-active' : ''; ?>">
                📥 Ricevuti
                <?php if ($unreadCount > 0): ?>
                    <span class="pokemail-tab-count"><?php echo (int) $unreadCount; ?></span>
                <?php endif; ?>
            </a>
            <a href="<?php echo $lp; ?>mail&folder=sent" class="pokemail-tab <?php echo $folder === 'sent' ? 'is-active' : ''; ?>">
                📤 Inviati
                <span class="pokemail-tab-count muted"><?php echo count($sent); ?></span>
            </a>
            <a href="<?php echo $lp; ?>mail&folder=compose" class="pokemail-tab pokemail-tab-compose <?php echo $folder === 'compose' ? 'is-active' : ''; ?>">
                ✍️ Scrivi Email
            </a>
            <a href="<?php echo $lp; ?>mail&folder=settings" class="pokemail-tab <?php echo $folder === 'settings' ? 'is-active' : ''; ?>" title="Configura server SMTP per invio reale su Gmail/caselle esterne">
                ⚙️ SMTP
                <span class="smtp-status-dot <?php echo !empty($smtpConfigured) ? 'is-on' : 'is-off'; ?>"></span>
            </a>
        </div>
    </div>

    <?php if (!empty($_SESSION['success'])): ?>
        <div class="alert alert-success pokemail-alert">
            <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger pokemail-alert">
            <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <?php if ($folder === 'settings'): ?>
        <!-- Pannello Configurazione Server SMTP Reale (dentro lo schermo Pokédex) -->
        <div class="pokemail-compose-card">
            <div class="pokemail-compose-top">
                <strong>⚙️ Configurazione Server SMTP Reale (Gmail / Outlook)</strong>
                <span class="pokemail-internal-badge <?php echo !empty($smtpConfigured) ? '' : 'is-warn'; ?>">
                    <?php echo !empty($smtpConfigured) ? '✅ SMTP Attivo (' . htmlspecialchars((string) ($smtpConfig['username'] ?? '')) . ')' : '⚠️ SMTP non configurato (solo PokéMail interna)'; ?>
                </span>
            </div>

            <div class="smtp-presets-row">
                <span class="pokemail-chips-label">Preset rapidi:</span>
                <button type="button" class="pokemail-contact-chip" onclick="applySmtpPreset('smtp.gmail.com', 465, 'ssl')">Gmail (SSL 465)</button>
                <button type="button" class="pokemail-contact-chip" onclick="applySmtpPreset('smtp.gmail.com', 587, 'tls')">Gmail (STARTTLS 587)</button>
                <button type="button" class="pokemail-contact-chip" onclick="applySmtpPreset('smtp.office365.com', 587, 'tls')">Outlook / Office365 (587)</button>
            </div>

            <form method="POST" action="<?php echo $lp; ?>mail/settings" class="pokemail-form" style="margin-top: 10px;">
                <div class="smtp-grid-3">
                    <div class="pokemail-field">
                        <label for="smtp_host">Server SMTP</label>
                        <input type="text" id="smtp_host" name="smtp_host" value="<?php echo htmlspecialchars((string) ($smtpConfig['host'] ?? 'smtp.gmail.com')); ?>" required class="form-control">
                    </div>
                    <div class="pokemail-field">
                        <label for="smtp_port">Porta</label>
                        <input type="number" id="smtp_port" name="smtp_port" value="<?php echo (int) ($smtpConfig['port'] ?? 465); ?>" required class="form-control">
                    </div>
                    <div class="pokemail-field">
                        <label for="smtp_encryption">Crittografia</label>
                        <select id="smtp_encryption" name="smtp_encryption" class="form-control">
                            <option value="ssl" <?php echo ($smtpConfig['encryption'] ?? 'ssl') === 'ssl' ? 'selected' : ''; ?>>SSL (porta 465)</option>
                            <option value="tls" <?php echo ($smtpConfig['encryption'] ?? '') === 'tls' ? 'selected' : ''; ?>>STARTTLS (porta 587)</option>
                            <option value="none" <?php echo ($smtpConfig['encryption'] ?? '') === 'none' ? 'selected' : ''; ?>>Nessuna</option>
                        </select>
                    </div>
                </div>

                <div class="smtp-grid-2">
                    <div class="pokemail-field">
                        <label for="smtp_username">Email Account SMTP (es. tua Gmail)</label>
                        <input type="email" id="smtp_username" name="smtp_username"
                               value="<?php echo htmlspecialchars((string) (($smtpConfig['username'] ?? '') ?: $myEmail)); ?>"
                               placeholder="es. mabiondi82@gmail.com" required class="form-control">
                    </div>
                    <div class="pokemail-field">
                        <label for="smtp_password">Password per le App (16 caratteri Google)</label>
                        <input type="password" id="smtp_password" name="smtp_password"
                               placeholder="<?php echo !empty($smtpConfig['password']) ? '•••••••••••• (lascia vuoto per mantenerla)' : 'xxxx xxxx xxxx xxxx'; ?>"
                               autocomplete="new-password" class="form-control">
                    </div>
                </div>

                <div class="smtp-grid-2">
                    <div class="pokemail-field">
                        <label for="smtp_from_name">Nome Mittente</label>
                        <input type="text" id="smtp_from_name" name="smtp_from_name"
                               value="<?php echo htmlspecialchars((string) ($smtpConfig['from_name'] ?? 'PokéChallenge Arena')); ?>"
                               class="form-control">
                    </div>
                    <div class="pokemail-field" style="display:flex; align-items:flex-end; padding-bottom: 6px;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; margin:0;">
                            <input type="checkbox" name="smtp_enabled" value="1" <?php echo (!empty($smtpConfig['enabled']) || empty($smtpConfig['username'])) ? 'checked' : ''; ?>>
                            <span><strong>Attiva invio SMTP reale</strong> (oltre alla PokéMail interna)</span>
                        </label>
                    </div>
                </div>

                <div class="pokemail-field">
                    <label for="public_url">🌐 URL Pubblico del Server (per aprire gli inviti da qualsiasi dispositivo / 4G / Internet)</label>
                    <input type="url" id="public_url" name="public_url"
                           value="<?php echo htmlspecialchars((string) ($smtpConfig['public_url'] ?? '')); ?>"
                           placeholder="es. https://xxxx.lhr.life (vuoto = usa rete locale http://192.168.137.1)"
                           class="form-control">
                </div>

                <div class="smtp-help-note">
                    💡 <strong>Per Gmail:</strong> serve una <strong>Password per le app</strong> (non la password normale). Generala su <strong>Account Google → Sicurezza → Verifica in 2 passaggi → Password per le app</strong>. Le credenziali vengono salvate solo in locale in <code>config/mail.local.php</code> (escluso da Git).
                </div>

                <div class="pokemail-compose-actions">
                    <button type="submit" class="btn btn-primary">💾 Salva Configurazione SMTP</button>
                    <a href="<?php echo $lp; ?>mail&folder=inbox" class="btn btn-secondary">Torna alla Posta</a>
                </div>
            </form>

            <?php if (!empty($smtpConfigured)): ?>
                <form method="POST" action="<?php echo $lp; ?>mail/test-smtp" class="smtp-test-box">
                    <div style="flex:1; min-width: 200px;">
                        <label for="test_email" style="font-size:12px; font-weight:700; color:#1e293b; display:block; margin-bottom:4px;">🧪 Invia una email reale di test via SMTP:</label>
                        <input type="email" id="test_email" name="test_email" value="<?php echo htmlspecialchars($myEmail); ?>" required class="form-control" placeholder="destinatario@gmail.com">
                    </div>
                    <button type="submit" class="dex-action-btn dex-action-primary" style="height:38px;">🚀 Invia Test SMTP</button>
                </form>
            <?php endif; ?>
        </div>
    <?php elseif ($folder === 'compose'): ?>
        <!-- Composizione Email Interna (tutto dentro il Pokédex) -->
        <div class="pokemail-compose-card">
            <div class="pokemail-compose-top">
                <strong>✍️ Nuova Email Interna (PokéMail)</strong>
                <span class="pokemail-internal-badge">🔒 Client Interno · Nessuna app esterna</span>
            </div>

            <?php if (!empty($prefillBattle)): ?>
                <div class="pokemail-attached-battle">
                    <span>👑 <strong>Invito Admin allegato:</strong> Battaglia #<?php echo (int) $prefillBattle['id']; ?></span>
                    <a href="<?php echo $lp; ?>battle/play&id=<?php echo (int) $prefillBattle['id']; ?>" class="dex-action-btn">⚔️ Torna all'Arena</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo $lp; ?>mail/send" class="pokemail-form">
                <?php if (!empty($prefillBattle)): ?>
                    <input type="hidden" name="battle_id" value="<?php echo (int) $prefillBattle['id']; ?>">
                <?php endif; ?>

                <div class="pokemail-field">
                    <label for="pm_recipient">A (Email Guest / Destinatario)</label>
                    <input type="email" id="pm_recipient" name="recipient_email" list="pm-contacts-list"
                           value="<?php echo htmlspecialchars($prefillTo); ?>"
                           placeholder="es. test@test.com" required class="form-control">
                    <datalist id="pm-contacts-list">
                        <?php foreach ($contacts as $c): ?>
                            <option value="<?php echo htmlspecialchars($c['email']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </datalist>
                    <?php if (!empty($contacts)): ?>
                        <div class="pokemail-contact-chips">
                            <span class="pokemail-chips-label">Contatti rapidi:</span>
                            <?php foreach (array_slice($contacts, 0, 5) as $c): ?>
                                <button type="button" class="pokemail-contact-chip"
                                        onclick="document.getElementById('pm_recipient').value='<?php echo htmlspecialchars($c['email'], ENT_QUOTES); ?>'">
                                    <?php echo htmlspecialchars($c['name']); ?> <small>(<?php echo htmlspecialchars($c['email']); ?>)</small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="pokemail-field">
                    <label for="pm_subject">Oggetto</label>
                    <input type="text" id="pm_subject" name="subject"
                           value="<?php echo htmlspecialchars($prefillSubject); ?>"
                           placeholder="es. Invito a una sfida Pokémon!" required class="form-control">
                </div>

                <div class="pokemail-field">
                    <label for="pm_body">Messaggio</label>
                    <textarea id="pm_body" name="body" rows="4" required class="form-control"
                              placeholder="Scrivi qui il tuo messaggio..."><?php echo htmlspecialchars($prefillBody); ?></textarea>
                </div>

                <div class="pokemail-compose-actions">
                    <button type="submit" class="btn btn-primary">📨 Invia nella PokéMail</button>
                    <a href="<?php echo $lp; ?>mail&folder=inbox" class="btn btn-secondary">Annulla</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Vista Split-Pane Desktop (Lista + Lettore dentro lo schermo Pokédex) -->
        <div class="pokemail-workspace">
            <aside class="pokemail-list-pane" aria-label="Elenco messaggi">
                <?php if (empty($activeList)): ?>
                    <div class="pokemail-empty">
                        <div class="pokemail-empty-icon"><?php echo $folder === 'sent' ? '📤' : '📭'; ?></div>
                        <strong><?php echo $folder === 'sent' ? 'Nessuna email inviata' : 'Casella vuota'; ?></strong>
                        <p><?php echo $folder === 'sent' ? 'Crea una battaglia come Admin per invitare un Guest!' : 'Qui appariranno gli inviti alle battaglie dagli Admin.'; ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($activeList as $item):
                        $itemId = (int) $item['id'];
                        $isSelected = $selectedMail && (int) $selectedMail['id'] === $itemId;
                        $isUnread = ($folder === 'inbox') && empty($item['is_read']);
                        $isInvite = ($item['type'] ?? '') === 'battle_invite';
                        $peerLabel = ($folder === 'sent')
                            ? ('A: ' . ($item['recipient_email'] ?? ''))
                            : (($item['sender_name'] ?: $item['sender_email']) ?? 'Admin');
                        $invStatus = $item['invite_status'] ?? 'pending';
                        $bStatus = $item['battle_status'] ?? '';
                        $dateFmt = !empty($item['created_at']) ? date('d/m H:i', strtotime($item['created_at'])) : '';
                    ?>
                        <a href="<?php echo $lp; ?>mail&folder=<?php echo htmlspecialchars($folder); ?>&id=<?php echo $itemId; ?>"
                           class="pokemail-row <?php echo $isSelected ? 'is-selected' : ''; ?> <?php echo $isUnread ? 'is-unread' : ''; ?>">
                            <div class="pokemail-row-top">
                                <span class="pokemail-row-peer">
                                    <?php if ($isUnread): ?><span class="pokemail-unread-dot" aria-label="Non letta"></span><?php endif; ?>
                                    <?php echo htmlspecialchars($peerLabel); ?>
                                </span>
                                <span class="pokemail-row-date"><?php echo htmlspecialchars($dateFmt); ?></span>
                            </div>
                            <div class="pokemail-row-subject"><?php echo htmlspecialchars($item['subject']); ?></div>
                            <div class="pokemail-row-meta">
                                <?php if ($isInvite): ?>
                                    <span class="pokemail-tag invite">⚔️ Invito Battaglia</span>
                                    <?php if ($bStatus === 'completed'): ?>
                                        <span class="pokemail-tag done">🏆 Conclusa</span>
                                    <?php elseif ($invStatus === 'accepted' || $bStatus === 'ongoing'): ?>
                                        <span class="pokemail-tag accepted">✅ Accettato</span>
                                    <?php elseif ($invStatus === 'declined'): ?>
                                        <span class="pokemail-tag declined">❌ Rifiutato</span>
                                    <?php else: ?>
                                        <span class="pokemail-tag pending">⏳ In attesa</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="pokemail-tag system">💬 Messaggio</span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </aside>

            <section class="pokemail-reader-pane" aria-label="Lettura messaggio">
                <?php if (!$selectedMail): ?>
                    <div class="pokemail-empty reader-empty">
                        <div class="pokemail-empty-icon">✉️</div>
                        <strong>Seleziona un'email</strong>
                        <p>Scegli un messaggio dall'elenco per leggerlo o accettare un invito di battaglia direttamente qui nel Pokédex.</p>
                    </div>
                <?php else:
                    $mId = (int) $selectedMail['id'];
                    $mIsInvite = ($selectedMail['type'] ?? '') === 'battle_invite';
                    $mBattleId = (int) ($selectedMail['battle_id'] ?? 0);
                    $mChallengeId = (int) ($selectedMail['challenge_id'] ?? 0);
                    $mToken = (string) ($selectedMail['invite_token'] ?? '');
                    $mReplyToken = (string) ($selectedMail['reply_token'] ?? '');
                    $mBattleStatus = (string) ($selectedMail['battle_status'] ?? '');
                    $mInviteStatus = (string) ($selectedMail['invite_status'] ?? 'pending');
                    $mP1Id = (int) ($selectedMail['pokemon_challenger_id'] ?? 0);
                    $mP1Name = (string) ($selectedMail['p1_nome'] ?? '');
                    $mIsRecipient = strtolower((string) $selectedMail['recipient_email']) === $myEmail
                        || ((int) ($selectedMail['recipient_user_id'] ?? 0) === (int) ($user['id'] ?? 0));
                    $mDateFull = !empty($selectedMail['created_at']) ? date('d/m/Y H:i', strtotime($selectedMail['created_at'])) : '';
                    $replyTo = $mIsRecipient ? (string) $selectedMail['sender_email'] : (string) $selectedMail['recipient_email'];
                    $replySubj = str_starts_with((string) $selectedMail['subject'], 'Re:') ? (string) $selectedMail['subject'] : ('Re: ' . $selectedMail['subject']);
                ?>
                    <div class="pokemail-reader-head">
                        <h3 class="pokemail-reader-subject"><?php echo htmlspecialchars($selectedMail['subject']); ?></h3>
                        <div class="pokemail-reader-meta">
                            <div><strong>Da:</strong> <?php echo htmlspecialchars($selectedMail['sender_name'] ?: 'Allenatore'); ?> &lt;<?php echo htmlspecialchars($selectedMail['sender_email']); ?>&gt;</div>
                            <div><strong>A:</strong> &lt;<?php echo htmlspecialchars($selectedMail['recipient_email']); ?>&gt; · <span><?php echo htmlspecialchars($mDateFull); ?></span></div>
                            <?php
                                $mSmtpStatus = (string) ($selectedMail['smtp_status'] ?? 'not_configured');
                                $mSmtpError = (string) ($selectedMail['smtp_error'] ?? '');
                            ?>
                            <div class="smtp-delivery-line">
                                <?php if ($mSmtpStatus === 'sent'): ?>
                                    <span class="pokemail-tag accepted">✅ Inviata anche via SMTP</span>
                                <?php elseif ($mSmtpStatus === 'failed'): ?>
                                    <span class="pokemail-tag pending">⏳ Invito inviato in PokéMail · <a href="<?php echo $lp; ?>mail&folder=settings" style="color:inherit;text-decoration:underline;">Verifica credenziali SMTP</a></span>
                                <?php else: ?>
                                    <span class="pokemail-tag pending">⏳ Invito inviato in PokéMail · In attesa di risposta</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($mChallengeId > 0):
                        $mCh = findChallengeById($mChallengeId);
                        $mChP1Id = (int) ($mCh['pokemon_challenger_id'] ?? 0);
                    ?>
                        <!-- Card Invito Challenge Integrata nell'Email -->
                        <div class="pokemail-invite-card">
                            <div class="pokemail-invite-card-top">
                                <?php if ($mChP1Id > 0): ?>
                                    <img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/<?php echo $mChP1Id; ?>.gif"
                                         onerror="this.onerror=null;this.src='https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/<?php echo $mChP1Id; ?>.png';"
                                         alt="Pokémon Challenge" class="pokemail-invite-sprite" onclick="openPokemonSheet(<?php echo $mChP1Id; ?>)">
                                <?php endif; ?>
                                <div class="pokemail-invite-info">
                                    <div class="pokemail-invite-kicker">🎯 CHALLENGE #<?php echo $mChallengeId; ?> · ADMIN: <?php echo htmlspecialchars((string) ($selectedMail['sender_name'] ?: 'Admin')); ?></div>
                                    <div class="pokemail-invite-headline"><?php echo htmlspecialchars((string) ($mCh['title'] ?? $selectedMail['subject'])); ?></div>
                                    <div class="pokemail-invite-status-line">
                                        Stato: <?php echo ($mCh['status'] ?? 'pending') === 'accepted' ? '✅ Accettata' : (($mCh['status'] ?? '') === 'declined' ? '❌ Rifiutata' : '⏳ In attesa di risposta'); ?>
                                    </div>
                                </div>
                            </div>
                            <div class="pokemail-invite-actions">
                                <?php if ($mToken !== ''): ?>
                                    <a href="<?php echo $lp; ?>challenges/join&token=<?php echo urlencode($mToken); ?>" class="dex-action-btn dex-action-primary">
                                        🎯 Accetta e Apri la Challenge
                                    </a>
                                <?php else: ?>
                                    <a href="<?php echo $lp; ?>challenges/show&id=<?php echo $mChallengeId; ?>" class="dex-action-btn dex-action-primary">
                                        🎯 Apri Challenge
                                    </a>
                                <?php endif; ?>
                                <?php if ($mReplyToken !== ''): ?>
                                    <a href="<?php echo $lp; ?>mail/reply&token=<?php echo urlencode($mReplyToken); ?>" class="dex-action-btn">💬 Rispondi all'Invito</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php elseif ($mBattleId > 0): ?>
                        <!-- Card Invito Battaglia Integrata nell'Email -->
                        <div class="pokemail-invite-card">
                            <div class="pokemail-invite-card-top">
                                <?php if ($mP1Id > 0): ?>
                                    <img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/<?php echo $mP1Id; ?>.gif"
                                         onerror="this.onerror=null;this.src='https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/<?php echo $mP1Id; ?>.png';"
                                         alt="<?php echo htmlspecialchars($mP1Name ?: 'Pokémon'); ?>"
                                         class="pokemail-invite-sprite"
                                         onclick="openPokemonSheet(<?php echo $mP1Id; ?>)">
                                <?php endif; ?>
                                <div class="pokemail-invite-info">
                                    <div class="pokemail-invite-kicker">
                                        👑 ADMIN: <?php echo htmlspecialchars($selectedMail['battle_admin_name'] ?: $selectedMail['sender_name'] ?: 'Admin'); ?>
                                        · STANZA #<?php echo $mBattleId; ?>
                                    </div>
                                    <div class="pokemail-invite-headline">
                                        <?php echo $mP1Name ? ('Pokémon Admin: ' . htmlspecialchars($mP1Name)) : ('Battaglia Pokémon #' . $mBattleId); ?>
                                    </div>
                                    <div class="pokemail-invite-status-line">
                                        <?php if ($mBattleStatus === 'completed'): ?>
                                            🏆 Battaglia conclusa
                                        <?php elseif ($mBattleStatus === 'ongoing'): ?>
                                            ⚔️ Battaglia in corso (Admin vs <?php echo htmlspecialchars($selectedMail['battle_guest_name'] ?: 'Guest'); ?>)
                                        <?php elseif ($mInviteStatus === 'declined'): ?>
                                            ❌ Invito rifiutato
                                        <?php elseif ($mBattleStatus === 'waiting'): ?>
                                            ⏳ In attesa che il Guest accetti l'invito
                                        <?php else: ?>
                                            ℹ️ Stanza non più attiva
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="pokemail-invite-actions">
                                <?php if ($mIsInvite && $mIsRecipient && $mBattleStatus === 'waiting' && $mInviteStatus === 'pending' && $mToken !== ''): ?>
                                    <a href="<?php echo $lp; ?>battle/join&token=<?php echo urlencode($mToken); ?>" class="dex-action-btn dex-action-primary">
                                        ⚔️ Accetta come Guest e Scegli Pokémon
                                    </a>
                                    <form method="POST" action="<?php echo $lp; ?>mail/decline" style="display:inline;" onsubmit="return confirmMailAction(event, this, '❌ Rifiuta Invito', 'Vuoi davvero rifiutare questo invito di battaglia?');">
                                        <input type="hidden" name="mail_id" value="<?php echo $mId; ?>">
                                        <button type="submit" class="dex-action-btn dex-action-danger">❌ Rifiuta</button>
                                    </form>
                                <?php elseif ($mBattleStatus === 'ongoing'): ?>
                                    <a href="<?php echo $lp; ?>battle/play&id=<?php echo $mBattleId; ?>" class="dex-action-btn dex-action-primary">
                                        ⚔️ Entra nell'Arena Live
                                    </a>
                                <?php elseif ($mBattleStatus === 'waiting' && !$mIsRecipient): ?>
                                    <a href="<?php echo $lp; ?>battle/play&id=<?php echo $mBattleId; ?>" class="dex-action-btn dex-action-primary">
                                        👑 Apri Stanza Admin
                                    </a>
                                <?php elseif ($mBattleStatus === 'completed'): ?>
                                    <a href="<?php echo $lp; ?>battle/result&id=<?php echo $mBattleId; ?>" class="dex-action-btn">
                                        🏆 Vedi Risultato
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="pokemail-reader-body"><?php echo nl2br(htmlspecialchars((string) $selectedMail['body'])); ?></div>

                    <div class="pokemail-reader-footer">
                        <?php if ($replyTo !== ''): ?>
                            <a href="<?php echo $lp; ?>mail&folder=compose&to=<?php echo urlencode($replyTo); ?>&subject=<?php echo urlencode($replySubj); ?>" class="dex-action-btn">
                                ↩️ Rispondi
                            </a>
                        <?php endif; ?>
                        <form method="POST" action="<?php echo $lp; ?>mail/delete" style="display:inline;" onsubmit="return confirmMailAction(event, this, '🗑️ Elimina Email', 'Vuoi eliminare questa email dalla tua casella PokéMail?');">
                            <input type="hidden" name="mail_id" value="<?php echo $mId; ?>">
                            <input type="hidden" name="folder" value="<?php echo htmlspecialchars($folder); ?>">
                            <button type="submit" class="dex-action-btn dex-action-danger">🗑️ Elimina</button>
                        </form>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    <?php endif; ?>
</div>

<script>
function applySmtpPreset(host, port, enc) {
    const h = document.getElementById('smtp_host');
    const p = document.getElementById('smtp_port');
    const e = document.getElementById('smtp_encryption');
    if (h) h.value = host;
    if (p) p.value = port;
    if (e) e.value = enc;
}

function confirmMailAction(event, formEl, title, message) {
    event.preventDefault();
    if (typeof window.pokedexConfirm === 'function') {
        window.pokedexConfirm(title, message, function () {
            formEl.submit();
        }, { danger: true, confirmText: 'Conferma' });
    } else {
        formEl.submit();
    }
    return false;
}
</script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
