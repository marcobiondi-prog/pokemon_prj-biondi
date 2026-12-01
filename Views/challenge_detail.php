<?php $title = 'Dettagli Challenge - Challenge App'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
        <div class="challenge-form">
            <h2><?php echo htmlspecialchars($challenge['title']); ?></h2>

            <div style="margin-bottom: 2cqw; padding: 1.5cqw; background: #f0f0f0; border-radius: 8px;">
                <h3 style="font-size: clamp(14px, 2.4cqw, 16px); margin-bottom: 1cqw;">Descrizione</h3>
                <p style="font-size: clamp(12px, 2cqw, 14px); line-height: 1.6;">
                    <?php echo htmlspecialchars($challenge['description']); ?>
                </p>
            </div>

            <!-- Barra di Progresso della Sfida -->
            <?php
                $progressChallenger = $challenge['progress_challenger'] ?? 0;
                $progressChallenged = $challenge['progress_challenged'] ?? 0;
                $createdAt = $challenge['created_at'] ?? date('Y-m-d H:i:s');
                $createdTime = strtotime($createdAt);
            ?>
            <div style="margin-bottom: 2.5cqw; padding: 1.5cqw; background: #fff3e0; border-radius: 8px; border: 2px solid #ffb74d;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5cqw;">
                    <h3 style="font-size: clamp(14px, 2.4cqw, 16px); margin: 0;">⚡ Avanzamento Sfida</h3>
                    <div style="font-size: clamp(12px, 2cqw, 14px); font-weight: bold; color: #ff6b35;">
                        ⏱️ <span id="challenge-timer">00:00:00</span>
                    </div>
                </div>

                <!-- Avanzamento Sfidante -->
                <div style="margin-bottom: 1.5cqw;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5cqw; font-size: clamp(11px, 1.8cqw, 13px);">
                        <span><strong>Sfidante</strong></span>
                        <span style="color: #d32f2f;"><?php echo (int)$progressChallenger; ?>%</span>
                    </div>
                    <div style="width: 100%; height: 8px; background: #ddd; border-radius: 4px; overflow: hidden;">
                        <div style="width: <?php echo (int)$progressChallenger; ?>%; height: 100%; background: linear-gradient(90deg, #ff6b6b, #ff8e72); transition: width 0.3s ease;"></div>
                    </div>
                </div>

                <!-- Avanzamento Sfidato -->
                <div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5cqw; font-size: clamp(11px, 1.8cqw, 13px);">
                        <span><strong>Sfidato</strong></span>
                        <span style="color: #1976d2;"><?php echo (int)$progressChallenged; ?>%</span>
                    </div>
                    <div style="width: 100%; height: 8px; background: #ddd; border-radius: 4px; overflow: hidden;">
                        <div style="width: <?php echo (int)$progressChallenged; ?>%; height: 100%; background: linear-gradient(90deg, #42a5f5, #64b5f6); transition: width 0.3s ease;"></div>
                    </div>
                </div>
            </div>

            <!-- Pokémon Selezionati -->
            <div style="margin-bottom: 2cqw; display: grid; grid-template-columns: 1fr 1fr; gap: 1cqw;">
                <!-- Pokemon Sfidante -->
                <?php
                    $pokemonChallenger = isset($challenge['pokemon_challenger_id']) ? findPokemonById((int)$challenge['pokemon_challenger_id']) : null;
                    if ($pokemonChallenger):
                ?>
                <div style="padding: 1.5cqw; background: #ffebee; border-radius: 8px; border: 2px solid #ff6b6b;">
                    <h4 style="font-size: clamp(13px, 2.2cqw, 15px); margin-bottom: 0.8cqw; color: #c62828;">
                        🔴 <?php echo htmlspecialchars($pokemonChallenger['nome']); ?>
                    </h4>
                    <p style="font-size: clamp(10px, 1.8cqw, 12px); margin-bottom: 0.6cqw;">
                        <strong>Tipo:</strong> <?php echo htmlspecialchars($pokemonChallenger['tipo_primario']);
                            if (!empty($pokemonChallenger['tipo_secondario'])):
                                echo ' / ' . htmlspecialchars($pokemonChallenger['tipo_secondario']);
                            endif;
                        ?>
                    </p>
                    <div style="font-size: clamp(9px, 1.6cqw, 11px); line-height: 1.5;">
                        HP: <strong><?php echo (int)$pokemonChallenger['hp']; ?></strong> |
                        ATK: <strong><?php echo (int)$pokemonChallenger['attacco']; ?></strong> |
                        DEF: <strong><?php echo (int)$pokemonChallenger['difesa']; ?></strong><br>
                        SP.ATK: <strong><?php echo (int)$pokemonChallenger['sp_attacco']; ?></strong> |
                        SP.DEF: <strong><?php echo (int)$pokemonChallenger['sp_difesa']; ?></strong> |
                        SPD: <strong><?php echo (int)$pokemonChallenger['velocita']; ?></strong>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Pokemon Sfidato -->
                <?php
                    $pokemonChallenged = isset($challenge['pokemon_challenged_id']) ? findPokemonById((int)$challenge['pokemon_challenged_id']) : null;
                    if ($pokemonChallenged):
                ?>
                <div style="padding: 1.5cqw; background: #e3f2fd; border-radius: 8px; border: 2px solid #42a5f5;">
                    <h4 style="font-size: clamp(13px, 2.2cqw, 15px); margin-bottom: 0.8cqw; color: #1565c0;">
                        🔵 <?php echo htmlspecialchars($pokemonChallenged['nome']); ?>
                    </h4>
                    <p style="font-size: clamp(10px, 1.8cqw, 12px); margin-bottom: 0.6cqw;">
                        <strong>Tipo:</strong> <?php echo htmlspecialchars($pokemonChallenged['tipo_primario']);
                            if (!empty($pokemonChallenged['tipo_secondario'])):
                                echo ' / ' . htmlspecialchars($pokemonChallenged['tipo_secondario']);
                            endif;
                        ?>
                    </p>
                    <div style="font-size: clamp(9px, 1.6cqw, 11px); line-height: 1.5;">
                        HP: <strong><?php echo (int)$pokemonChallenged['hp']; ?></strong> |
                        ATK: <strong><?php echo (int)$pokemonChallenged['attacco']; ?></strong> |
                        DEF: <strong><?php echo (int)$pokemonChallenged['difesa']; ?></strong><br>
                        SP.ATK: <strong><?php echo (int)$pokemonChallenged['sp_attacco']; ?></strong> |
                        SP.DEF: <strong><?php echo (int)$pokemonChallenged['sp_difesa']; ?></strong> |
                        SPD: <strong><?php echo (int)$pokemonChallenged['velocita']; ?></strong>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div style="margin-bottom: 2cqw; padding: 1.5cqw; background: #e8f4f8; border-radius: 8px;">
                <h3 style="font-size: clamp(14px, 2.4cqw, 16px); margin-bottom: 1cqw;">Avversario</h3>
                <p style="font-size: clamp(12px, 2cqw, 14px);">
                    <strong><?php echo htmlspecialchars($opponent['name'] . ' ' . $opponent['cognome']); ?></strong><br>
                    Email: <?php echo htmlspecialchars($opponent['email']); ?>
                    <?php if (!empty($opponent['telefono'])): ?>
                        <br>Telefono: <?php echo htmlspecialchars($opponent['telefono']); ?>
                    <?php endif; ?>
                </p>
            </div>

            <div style="margin-bottom: 2cqw; padding: 1.5cqw; background: #f8f0e8; border-radius: 8px;">
                <h3 style="font-size: clamp(14px, 2.4cqw, 16px); margin-bottom: 1cqw;">Stato</h3>
                <p style="font-size: clamp(12px, 2cqw, 14px);">
                    <strong><?php echo $challenge['status'] === 'accepted' ? '✓ Accettata' : '⏳ In attesa'; ?></strong><br>
                    Creata il: <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($challenge['created_at']))); ?>
                </p>
            </div>

            <div style="display: flex; gap: 1cqw; flex-wrap: wrap;">
                <a href="<?php echo $homeUrl ?? './?url=dashboard'; ?>" class="btn btn-primary" style="flex: 1; min-width: 120px;">Torna alla Dashboard</a>
                <?php if ($challenge['status'] === 'pending' && (int)$challenge['challenged_id'] === (int)$user['id']): ?>
                    <form method="POST" action="?url=challenges/accept" style="flex: 1; min-width: 120px;">
                        <input type="hidden" name="challenge_id" value="<?php echo (int)$challenge['id']; ?>">
                        <button type="submit" class="btn btn-secondary" style="width: 100%;">Accetta Challenge</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <script>
        // Timer per l'avanzamento della sfida
        const createdAtTime = <?php echo $createdTime * 1000; ?>; // Milliseconds

        function updateTimer() {
            const now = Date.now();
            const elapsedMs = now - createdAtTime;

            const seconds = Math.floor((elapsedMs / 1000) % 60);
            const minutes = Math.floor((elapsedMs / (1000 * 60)) % 60);
            const hours = Math.floor((elapsedMs / (1000 * 60 * 60)) % 24);
            const days = Math.floor(elapsedMs / (1000 * 60 * 60 * 24));

            let timerText = '';
            if (days > 0) {
                timerText = `${days}d ${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            } else {
                timerText = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            }

            document.getElementById('challenge-timer').textContent = timerText;
        }

        // Aggiorna il timer ogni secondo
        updateTimer();
        setInterval(updateTimer, 1000);
        </script>
<?php require __DIR__ . '/layouts/footer.php'; ?>

