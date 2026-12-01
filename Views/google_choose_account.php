<?php $title = 'Accedi - Account Google | PokéChallenge'; require __DIR__ . '/layouts/header.php'; ?>
<?php
    $avatarColors = ['#2563eb', '#5d4037', '#ea4335', '#34a853', '#7c3aed', '#0ea5e9', '#f97316'];
?>
        <style>
            .gdark-stage {
                width: 100%;
                min-height: 100%;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 8px 0;
            }
            .gdark-card {
                width: 100%;
                max-width: 760px;
                background: #0e0e0e;
                color: #e3e3e3;
                border-radius: 22px;
                border: 1px solid #2b2b2b;
                box-shadow: 0 18px 42px rgba(0, 0, 0, 0.35);
                overflow: hidden;
            }
            .gdark-topbar {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 13px 24px;
                border-bottom: 1px solid #262626;
                font-size: 13px;
                font-weight: 500;
                color: #d4d4d4;
            }
            .gdark-topbar svg {
                width: 18px;
                height: 18px;
                flex-shrink: 0;
            }
            .gdark-body {
                display: grid;
                grid-template-columns: 0.9fr 1.1fr;
                gap: 28px;
                padding: 26px 28px 24px;
                align-items: start;
            }
            .gdark-left h2 {
                margin: 0 0 10px 0;
                font-size: 28px;
                font-weight: 400;
                color: #f5f5f5;
                letter-spacing: -0.01em;
            }
            .gdark-left p {
                margin: 0 0 18px 0;
                font-size: 14px;
                color: #c4c7c5;
            }
            .gdark-left p strong {
                color: #8ab4f8;
                font-weight: 600;
            }
            .gdark-account-list {
                display: flex;
                flex-direction: column;
                max-height: 245px;
                overflow-y: auto;
            }
            .gdark-account-row {
                width: 100%;
                display: flex;
                align-items: center;
                gap: 13px;
                padding: 12px 10px;
                background: transparent;
                border: none;
                border-bottom: 1px solid #262626;
                color: #e3e3e3;
                cursor: pointer;
                text-align: left;
                text-decoration: none;
                transition: background 0.14s ease;
            }
            .gdark-account-row:hover {
                background: #1d1e20;
                color: #ffffff;
            }
            .gdark-avatar {
                width: 34px;
                height: 34px;
                border-radius: 50%;
                color: #ffffff;
                font-weight: 600;
                font-size: 14px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                object-fit: cover;
            }
            .gdark-name {
                display: block;
                font-size: 14px;
                font-weight: 500;
                color: #f1f3f4;
                line-height: 1.25;
            }
            .gdark-email {
                display: block;
                font-size: 12px;
                color: #9aa0a6;
            }
            .gdark-footer {
                width: 100%;
                max-width: 760px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 10px 6px 0;
                font-size: 12px;
                color: #6b7280;
            }
            .gdark-footer a {
                color: #6b7280;
                text-decoration: none;
                font-weight: 600;
            }
            .gdark-footer a:hover {
                color: #141b2d;
            }
            @media (max-width: 680px) {
                .gdark-body {
                    grid-template-columns: 1fr;
                    gap: 16px;
                }
            }
        </style>

        <div class="gdark-stage">
            <div class="gdark-card">
                <div class="gdark-topbar">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.52 12.27c0-.85-.08-1.67-.22-2.45H12v4.63h6.46c-.28 1.5-1.13 2.78-2.4 3.63v3.02h3.88c2.27-2.09 3.58-5.17 3.58-8.83z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.96-1.07 7.94-2.9l-3.88-3.02c-1.08.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.94H1.28v3.11C3.25 21.3 7.31 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.29 14.29A7.2 7.2 0 0 1 4.9 12c0-.8.14-1.57.39-2.29V6.6H1.28A11.98 11.98 0 0 0 0 12c0 1.93.46 3.76 1.28 5.4z"/>
                        <path fill="#EA4335" d="M12 4.77c1.77 0 3.35.61 4.6 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0 7.31 0 3.25 2.7 1.28 6.6l4.01 3.11C6.23 6.88 8.88 4.77 12 4.77z"/>
                    </svg>
                    <span>Accedi con Google</span>
                </div>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" style="margin: 14px 24px 0;">
                        ⚠️ <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="gdark-body">
                    <div class="gdark-left">
                        <h2>Scegli un account</h2>
                        <p>Continua su <strong>Pokémon</strong></p>

                        <?php if (!empty($googleOauthReady) && !empty($googleClientId)): ?>
                            <div id="pokedexGoogleMount" style="position: relative; margin-top: 8px;"></div>
                            <div id="g_id_onload"
                                 data-client_id="<?php echo htmlspecialchars($googleClientId); ?>"
                                 data-login_uri="http://localhost/pokemon/public/?url=auth/google/token"
                                 data-prompt_parent_id="pokedexGoogleMount"
                                 data-ux_mode="redirect"
                                 data-auto_prompt="true"
                                 data-cancel_on_tap_outside="false">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="gdark-account-list">
                        <?php foreach ($googleAccounts as $idx => $acc):
                            $fullName = trim(($acc['name'] ?? '') . ' ' . ($acc['cognome'] ?? ''));
                            $initial = strtoupper(substr($fullName ?: ($acc['email'] ?? 'G'), 0, 1));
                            $bg = $avatarColors[$idx % count($avatarColors)];
                        ?>
                            <form method="POST" action="/pokemon/public/?url=auth/google" style="margin: 0;">
                                <input type="hidden" name="account_id" value="<?php echo (int) $acc['id']; ?>">
                                <button type="submit" class="gdark-account-row">
                                    <?php if (!empty($acc['avatar'])): ?>
                                        <img src="<?php echo htmlspecialchars($acc['avatar']); ?>" alt="Avatar" referrerpolicy="no-referrer" class="gdark-avatar">
                                    <?php else: ?>
                                        <span class="gdark-avatar" style="background: <?php echo $bg; ?>;"><?php echo htmlspecialchars($initial); ?></span>
                                    <?php endif; ?>
                                    <span>
                                        <span class="gdark-name"><?php echo htmlspecialchars($fullName ?: 'Utente'); ?></span>
                                        <span class="gdark-email"><?php echo htmlspecialchars($acc['email']); ?></span>
                                    </span>
                                </button>
                            </form>
                        <?php endforeach; ?>

                        <?php if (!empty($googleOauthReady)): ?>
                            <a href="/pokemon/public/?url=auth/google&oauth=1" class="gdark-account-row" style="border-bottom: none;">
                                <span class="gdark-avatar" style="background: transparent; border: 1.5px solid #9aa0a6; color: #c4c7c5; font-size: 15px;">👤</span>
                                <span class="gdark-name">Usa un altro account</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="gdark-footer">
                <span>Italiano</span>
                <a href="/pokemon/public/?url=login">← Torna al login</a>
            </div>
        </div>

        <?php if (!empty($googleOauthReady) && !empty($googleClientId)): ?>
        <script src="https://accounts.google.com/gsi/client" async defer></script>
        <?php endif; ?>

<?php require __DIR__ . '/layouts/footer.php'; ?>
