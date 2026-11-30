<?php $title = 'Risultato Battaglia - Challenge App'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
        <div class="challenge-form">
            <div class="dex-topbar">
                <div class="dex-tab dex-tab-user">
                    <?php include __DIR__ . '/layouts/account-tab.php'; ?>
                </div>
            </div>

            <h2>🏆 Battaglia #<?php echo (int) $battle['id']; ?> Conclusa!</h2>

            <div style="margin-bottom: 2cqw; padding: 2cqw; background: #e8f5e9; border: 2px solid #4caf50; border-radius: 8px; text-align: center;">
                <?php if (!empty($winnerPokemon)): ?>
                    <?php
                        $winId = (int) $winnerPokemon['id'];
                        $winSprite = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/versions/generation-v/black-white/animated/{$winId}.gif";
                        $winFallback = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$winId}.png";
                    ?>
                    <img src="<?php echo htmlspecialchars($winSprite); ?>"
                         onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($winFallback); ?>';"
                         alt="<?php echo htmlspecialchars($winnerPokemon['nome']); ?>"
                         style="max-height: 96px; margin-bottom: 10px; image-rendering: pixelated;">
                <?php endif; ?>
                <h3 style="color: #2e7d32; margin-bottom: 0.8cqw;">
                    🎉 Vincitore: <?php echo htmlspecialchars($winnerPokemon['nome'] ?? 'Sconosciuto'); ?>
                </h3>
                <?php if (!empty($winnerPokemon)): ?>
                    <p style="margin: 0; font-size: clamp(12px, 2cqw, 14px);">
                        <strong>Tipo:</strong>
                        <?php echo htmlspecialchars($winnerPokemon['tipo_primario']); ?>
                        <?php if (!empty($winnerPokemon['tipo_secondario'])): ?>
                            / <?php echo htmlspecialchars($winnerPokemon['tipo_secondario']); ?>
                        <?php endif; ?>
                        <br>
                        HP: <strong><?php echo (int) $winnerPokemon['hp']; ?></strong> |
                        ATK: <strong><?php echo (int) $winnerPokemon['attacco']; ?></strong> |
                        DEF: <strong><?php echo (int) $winnerPokemon['difesa']; ?></strong>
                    </p>
                <?php endif; ?>
            </div>

            <?php if (!empty($loserPokemon)): ?>
                <div style="margin-bottom: 2cqw; padding: 1.5cqw; background: #ffebee; border: 2px solid #ef9a9a; border-radius: 8px; text-align: center;">
                    <p style="margin: 0; font-size: clamp(12px, 2cqw, 14px); color: #b71c1c;">
                        💀 Sconfitto: <strong><?php echo htmlspecialchars($loserPokemon['nome']); ?></strong>
                    </p>
                </div>
            <?php endif; ?>

            <div style="margin-bottom: 2cqw; padding: 1.5cqw; background: #f5f5f5; border-radius: 8px;">
                <p style="margin: 0; font-size: clamp(12px, 2cqw, 14px);">
                    <strong>Turni giocati:</strong> <?php echo max(1, (int) ($battle['turn'] ?? 1) - 1); ?><br>
                    <strong>Stato:</strong> <?php echo htmlspecialchars($battle['status']); ?>
                </p>
            </div>

            <?php if (!empty($battleLog)): ?>
                <div style="margin-bottom: 2cqw; padding: 1.5cqw; background: #fff8e1; border: 2px solid #ffb74d; border-radius: 8px;">
                    <h4 style="font-size: clamp(13px, 2cqw, 15px); margin-bottom: 0.6cqw;">📜 Riepilogo Turni</h4>
                    <ul style="margin: 0; padding-left: 18px; font-size: clamp(11px, 1.8cqw, 13px); max-height: 180px; overflow-y: auto;">
                        <?php foreach ($battleLog as $entry): ?>
                            <li style="margin-bottom: 4px;"><?php echo htmlspecialchars($entry); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="form-actions" style="display: flex; gap: 1cqw; flex-wrap: wrap;">
                <a href="/pokemon/lan_challenge-/public/?url=battle/create" class="btn btn-primary" style="flex: 1; min-width: 150px;">⚔️ Nuova Battaglia</a>
                <a href="/pokemon/lan_challenge-/public/" class="btn btn-secondary">Torna alla Dashboard</a>
            </div>
        </div>

<?php require __DIR__ . '/layouts/footer.php'; ?>
