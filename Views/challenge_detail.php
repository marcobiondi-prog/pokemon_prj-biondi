<?php $title = 'Dettagli Challenge - Challenge App'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
        <div class="challenge-form">
            <?php if (!empty($_SESSION['success'])): ?>
                <div class="alert alert-success" style="margin-bottom: 12px;">
                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger" style="margin-bottom: 12px;">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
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
            <?php
                $pokemonChallenger = !empty($challenge['pokemon_challenger_id']) ? findPokemonById((int)$challenge['pokemon_challenger_id']) : null;
                $pokemonChallenged = !empty($challenge['pokemon_challenged_id']) ? findPokemonById((int)$challenge['pokemon_challenged_id']) : null;
                $allTypes = ['fuoco', 'acqua', 'erba', 'insetto', 'elettro', 'drago', 'spettro', 'psico', 'buio', 'acciaio', 'folletto', 'lotta', 'terra', 'roccia', 'ghiaccio', 'volante', 'veleno', 'normale'];
                $getTypeClass = fn(string $t) => in_array(strtolower(trim($t)), $allTypes, true) ? 'type-' . strtolower(trim($t)) : 'type-default';
                $getPillClass = fn(string $t) => in_array(strtolower(trim($t)), $allTypes, true) ? 't-' . strtolower(trim($t)) : '';
            ?>
            <div class="arena-matchup" style="margin-bottom: 18px;">
                <!-- Card Pokémon Sfidante -->
                <?php if ($pokemonChallenger):
                    $cId = (int) $pokemonChallenger['id'];
                    $cGif = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$cId}.gif";
                    $cArt = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$cId}.png";
                ?>
                <article class="poke-card <?php echo $getTypeClass($pokemonChallenger['tipo_primario'] ?? ''); ?>" onclick="openPokemonSheet(<?php echo $cId; ?>)" style="cursor: pointer;" title="Apri scheda completa di <?php echo htmlspecialchars($pokemonChallenger['nome']); ?>">
                    <div class="poke-card-top">
                        <h3 class="poke-card-name"><?php echo htmlspecialchars($pokemonChallenger['nome']); ?></h3>
                        <span class="poke-turn-pill">🔴 Sfidante</span>
                    </div>
                    <div class="poke-type-row">
                        <span class="poke-type-pill <?php echo $getPillClass($pokemonChallenger['tipo_primario'] ?? ''); ?>"><?php echo htmlspecialchars($pokemonChallenger['tipo_primario']); ?></span>
                        <?php if (!empty($pokemonChallenger['tipo_secondario'])): ?>
                            <span class="poke-type-pill <?php echo $getPillClass($pokemonChallenger['tipo_secondario']); ?>"><?php echo htmlspecialchars($pokemonChallenger['tipo_secondario']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="poke-sprite-stage">
                        <img class="poke-sprite-img"
                             src="<?php echo htmlspecialchars($cGif); ?>"
                             onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($cArt); ?>';"
                             alt="<?php echo htmlspecialchars($pokemonChallenger['nome']); ?>">
                    </div>
                    <div class="studio-bar-track">
                        <div class="studio-bar-fill hp-high" style="width: 100%;"></div>
                        <span class="studio-bar-label">HP <?php echo (int)$pokemonChallenger['hp']; ?> / <?php echo (int)$pokemonChallenger['hp']; ?></span>
                    </div>
                    <div class="poke-stats-grid">
                        <div class="poke-stat-chip"><span class="poke-stat-label">ATK</span><span class="poke-stat-val"><?php echo (int)$pokemonChallenger['attacco']; ?></span></div>
                        <div class="poke-stat-chip"><span class="poke-stat-label">DEF</span><span class="poke-stat-val"><?php echo (int)$pokemonChallenger['difesa']; ?></span></div>
                        <div class="poke-stat-chip"><span class="poke-stat-label">SP.ATK</span><span class="poke-stat-val"><?php echo (int)$pokemonChallenger['sp_attacco']; ?></span></div>
                        <div class="poke-stat-chip"><span class="poke-stat-label">SPD</span><span class="poke-stat-val"><?php echo (int)$pokemonChallenger['velocita']; ?></span></div>
                    </div>
                </article>
                <?php else: ?>
                <article class="poke-card type-default" style="text-align: center; padding: 28px 16px; color: #64748b;">
                    🔴 Nessun Pokémon scelto dallo sfidante
                </article>
                <?php endif; ?>

                <div class="arena-vs-badge">VS</div>

                <!-- Card Pokémon Sfidato -->
                <?php if ($pokemonChallenged):
                    $dId = (int) $pokemonChallenged['id'];
                    $dGif = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$dId}.gif";
                    $dArt = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$dId}.png";
                ?>
                <article class="poke-card <?php echo $getTypeClass($pokemonChallenged['tipo_primario'] ?? ''); ?>" onclick="openPokemonSheet(<?php echo $dId; ?>)" style="cursor: pointer;" title="Apri scheda completa di <?php echo htmlspecialchars($pokemonChallenged['nome']); ?>">
                    <div class="poke-card-top">
                        <h3 class="poke-card-name"><?php echo htmlspecialchars($pokemonChallenged['nome']); ?></h3>
                        <span class="poke-turn-pill">🔵 Sfidato</span>
                    </div>
                    <div class="poke-type-row">
                        <span class="poke-type-pill <?php echo $getPillClass($pokemonChallenged['tipo_primario'] ?? ''); ?>"><?php echo htmlspecialchars($pokemonChallenged['tipo_primario']); ?></span>
                        <?php if (!empty($pokemonChallenged['tipo_secondario'])): ?>
                            <span class="poke-type-pill <?php echo $getPillClass($pokemonChallenged['tipo_secondario']); ?>"><?php echo htmlspecialchars($pokemonChallenged['tipo_secondario']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="poke-sprite-stage">
                        <img class="poke-sprite-img"
                             src="<?php echo htmlspecialchars($dGif); ?>"
                             onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($dArt); ?>';"
                             alt="<?php echo htmlspecialchars($pokemonChallenged['nome']); ?>">
                    </div>
                    <div class="studio-bar-track">
                        <div class="studio-bar-fill hp-high" style="width: 100%;"></div>
                        <span class="studio-bar-label">HP <?php echo (int)$pokemonChallenged['hp']; ?> / <?php echo (int)$pokemonChallenged['hp']; ?></span>
                    </div>
                    <div class="poke-stats-grid">
                        <div class="poke-stat-chip"><span class="poke-stat-label">ATK</span><span class="poke-stat-val"><?php echo (int)$pokemonChallenged['attacco']; ?></span></div>
                        <div class="poke-stat-chip"><span class="poke-stat-label">DEF</span><span class="poke-stat-val"><?php echo (int)$pokemonChallenged['difesa']; ?></span></div>
                        <div class="poke-stat-chip"><span class="poke-stat-label">SP.ATK</span><span class="poke-stat-val"><?php echo (int)$pokemonChallenged['sp_attacco']; ?></span></div>
                        <div class="poke-stat-chip"><span class="poke-stat-label">SPD</span><span class="poke-stat-val"><?php echo (int)$pokemonChallenged['velocita']; ?></span></div>
                    </div>
                </article>
                <?php else: ?>
                <article class="poke-card type-default" style="text-align: center; padding: 28px 16px; color: #64748b;">
                    🔵 In attesa del Pokémon dell'avversario
                </article>
                <?php endif; ?>
            </div>

            <?php
                $oppName = !empty($opponent)
                    ? trim(($opponent['name'] ?? '') . ' ' . ($opponent['cognome'] ?? ''))
                    : trim((string) (($challenge['guest_name'] ?? '') ?: (($challenge['guest_email'] ?? '') ? explode('@', $challenge['guest_email'])[0] : 'Guest invitato')));
                $oppEmail = !empty($opponent['email'])
                    ? (string) $opponent['email']
                    : (string) ($challenge['guest_email'] ?? '');
            ?>
            <div style="margin-bottom: 2cqw; padding: 1.5cqw; background: #e8f4f8; border-radius: 8px;">
                <h3 style="font-size: clamp(14px, 2.4cqw, 16px); margin-bottom: 1cqw;">Avversario</h3>
                <p style="font-size: clamp(12px, 2cqw, 14px);">
                    <strong><?php echo htmlspecialchars($oppName ?: 'Guest invitato'); ?></strong>
                    <?php if ($oppEmail !== ''): ?>
                        <br>Email: <?php echo htmlspecialchars($oppEmail); ?>
                    <?php endif; ?>
                    <?php if (!empty($opponent['telefono'])): ?>
                        <br>Telefono: <?php echo htmlspecialchars($opponent['telefono']); ?>
                    <?php endif; ?>
                </p>
            </div>

            <div style="margin-bottom: 2cqw; padding: 1.5cqw; background: #ffffff; border-radius: 14px; border: 1px solid #e6eaf2; box-shadow: 0 8px 24px rgba(20, 27, 45, 0.12), 0 2px 6px rgba(20, 27, 45, 0.06);">
                <h3 style="font-size: clamp(14px, 2.4cqw, 16px); margin-bottom: 1cqw;">Stato</h3>
                <p style="font-size: clamp(12px, 2cqw, 14px);">
                    <strong><?php echo $challenge['status'] === 'accepted' ? '✓ Accettata' : ($challenge['status'] === 'declined' ? '❌ Rifiutata' : '⏳ In attesa di risposta'); ?></strong><br>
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

