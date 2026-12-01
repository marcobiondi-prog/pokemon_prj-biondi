<?php $title = 'Battaglia in Corso - PokéChallenge'; require __DIR__ . '/layouts/header.php'; ?>
<?php
    $p1MaxHp = max(1, (int) ($p1MaxHp ?? $p1['hp'] ?? 1));
    $p2MaxHp = max(1, (int) ($p2MaxHp ?? $p2['hp'] ?? 1));
    $p1Hp = max(0, (int) ($p1['hp'] ?? 0));
    $p2Hp = max(0, (int) ($p2['hp'] ?? 0));
    $p1Pct = (int) round(($p1Hp / $p1MaxHp) * 100);
    $p2Pct = (int) round(($p2Hp / $p2MaxHp) * 100);

    $p1Energy = max(0, min(100, (int) ($p1Energy ?? 50)));
    $p2Energy = max(0, min(100, (int) ($p2Energy ?? 50)));
    $specialCost = (int) ($specialCost ?? 50);
    $physicalGain = (int) ($physicalGain ?? 35);
    $canUseSpecial = (bool) ($canUseSpecial ?? true);

    $currentTurn = (int) ($battle['turn'] ?? 1);
    $isP1Turn = ($currentTurn % 2 === 1);
    $nextAttackerName = $isP1Turn ? $p1['nome'] : $p2['nome'];
    $nextTargetSide = $isP1Turn ? 'p2' : 'p1';

    $p1Id = (int) $p1['id'];
    $p2Id = (int) $p2['id'];
    $p1Sprite = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$p1Id}.gif";
    $p2Sprite = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$p2Id}.gif";
    $p1Gen5 = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/versions/generation-v/black-white/animated/{$p1Id}.gif";
    $p2Gen5 = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/versions/generation-v/black-white/animated/{$p2Id}.gif";
    $p1Fallback = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$p1Id}.png";
    $p2Fallback = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$p2Id}.png";

    $lastTarget = $lastAttack['target'] ?? '';
    $lastIsCrit = !empty($lastAttack['is_crit']);

    $allTypes = ['fuoco', 'acqua', 'erba', 'insetto', 'elettro', 'drago', 'spettro', 'psico', 'buio', 'acciaio', 'folletto', 'lotta', 'terra', 'roccia', 'ghiaccio', 'volante', 'veleno', 'normale'];

    $typeClass = function (string $tipo) use ($allTypes): string {
        $t = strtolower(trim($tipo));
        return in_array($t, $allTypes, true) ? 'type-' . $t : 'type-default';
    };

    $pillClass = function (string $tipo) use ($allTypes): string {
        $t = strtolower(trim($tipo));
        return in_array($t, $allTypes, true) ? 't-' . $t : '';
    };

    $hpClass = function (int $pct): string {
        if ($pct > 50) return 'hp-high';
        if ($pct > 20) return 'hp-mid';
        return 'hp-low';
    };
?>

        <?php if (!empty($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="arena-workspace">
            <!-- Colonna Principale: Arena + Mosse + Diario -->
            <div class="arena-stage-wrap">
                <?php if (!empty($lastAttack)): ?>
                    <div class="last-attack-banner <?php echo $lastIsCrit ? 'crit-banner' : ''; ?>">
                        <img src="<?php echo htmlspecialchars($lastAttack['gif']); ?>" alt="<?php echo htmlspecialchars($lastAttack['move_name']); ?>">
                        <div>
                            <strong><?php echo htmlspecialchars($lastAttack['attacker_name']); ?></strong> usa
                            <strong><?php echo htmlspecialchars($lastAttack['move_name']); ?></strong>
                            (<em><?php echo htmlspecialchars($lastAttack['category']); ?></em>)
                            → <span style="color: #fca5a5; font-weight: 800;">-<?php echo (int) $lastAttack['damage']; ?> HP</span>!
                            <?php if ($lastIsCrit): ?>
                                <span class="crit-pill">💥 COLPO CRITICO x1.5</span>
                            <?php endif; ?>
                            <?php if (!empty($lastAttack['note'])): ?>
                                <div style="color: #fde68a; font-weight: 600; font-size: 12px;"><?php echo htmlspecialchars(ltrim($lastAttack['note'], ' —')); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="arena-matchup">
                    <!-- Card Pokémon 1 -->
                    <article id="card-p1" class="poke-card <?php echo $typeClass($p1['tipo_primario']); ?> <?php echo $isP1Turn ? 'is-turn' : ''; ?> <?php echo $lastTarget === 'p1' ? 'battle-card-hit' : ''; ?>">
                        <?php if ($lastTarget === 'p1'): ?>
                            <div class="battle-damage-badge <?php echo $lastIsCrit ? 'crit' : ''; ?>">
                                <?php echo $lastIsCrit ? '💥 ' : ''; ?>-<?php echo (int) $lastAttack['damage']; ?> HP
                            </div>
                        <?php endif; ?>

                        <div class="poke-card-top">
                            <h3 class="poke-card-name"><?php echo htmlspecialchars($p1['nome']); ?></h3>
                            <span class="poke-turn-pill"><?php echo $isP1Turn ? '⚡ Tuo turno' : 'Turno ' . $currentTurn; ?></span>
                        </div>

                        <div class="poke-type-row">
                            <span class="poke-type-pill <?php echo $pillClass($p1['tipo_primario']); ?>"><?php echo htmlspecialchars($p1['tipo_primario']); ?></span>
                            <?php if (!empty($p1['tipo_secondario'])): ?>
                                <span class="poke-type-pill <?php echo $pillClass($p1['tipo_secondario']); ?>"><?php echo htmlspecialchars($p1['tipo_secondario']); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="poke-sprite-stage">
                            <img class="poke-sprite-img"
                                 src="<?php echo htmlspecialchars($p1Sprite); ?>"
                                 onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($p1Fallback); ?>';"
                                 alt="<?php echo htmlspecialchars($p1['nome']); ?>">
                            <div id="fx-p1" class="battle-fx-overlay <?php echo $lastTarget === 'p1' ? 'active' : ''; ?>">
                                <img id="fx-img-p1" src="<?php echo $lastTarget === 'p1' ? htmlspecialchars($lastAttack['gif']) : ''; ?>" alt="Effetto attacco">
                            </div>
                        </div>

                        <div class="studio-bar-track">
                            <div class="studio-bar-fill <?php echo $hpClass($p1Pct); ?>" style="width: <?php echo $p1Pct; ?>%;"></div>
                            <span class="studio-bar-label">HP <?php echo $p1Hp; ?> / <?php echo $p1MaxHp; ?></span>
                        </div>

                        <div class="studio-bar-track">
                            <div class="studio-bar-fill <?php echo $p1Energy >= $specialCost ? 'energy-on' : 'energy-off'; ?>" style="width: <?php echo $p1Energy; ?>%;"></div>
                            <span class="studio-bar-label">⚡ Energia <?php echo $p1Energy; ?>%</span>
                        </div>

                        <div class="poke-stats-grid">
                            <div class="poke-stat-chip"><span class="poke-stat-label">ATK</span><span class="poke-stat-val"><?php echo (int) $p1['attacco']; ?></span></div>
                            <div class="poke-stat-chip"><span class="poke-stat-label">DEF</span><span class="poke-stat-val"><?php echo (int) $p1['difesa']; ?></span></div>
                            <div class="poke-stat-chip"><span class="poke-stat-label">SP.ATK</span><span class="poke-stat-val"><?php echo (int) $p1['sp_attacco']; ?></span></div>
                            <div class="poke-stat-chip"><span class="poke-stat-label">SPD</span><span class="poke-stat-val"><?php echo (int) $p1['velocita']; ?></span></div>
                        </div>
                    </article>

                    <!-- Badge VS Centrale -->
                    <div class="arena-vs-badge">VS</div>

                    <!-- Card Pokémon 2 -->
                    <article id="card-p2" class="poke-card <?php echo $typeClass($p2['tipo_primario']); ?> <?php echo !$isP1Turn ? 'is-turn' : ''; ?> <?php echo $lastTarget === 'p2' ? 'battle-card-hit' : ''; ?>">
                        <?php if ($lastTarget === 'p2'): ?>
                            <div class="battle-damage-badge <?php echo $lastIsCrit ? 'crit' : ''; ?>">
                                <?php echo $lastIsCrit ? '💥 ' : ''; ?>-<?php echo (int) $lastAttack['damage']; ?> HP
                            </div>
                        <?php endif; ?>

                        <div class="poke-card-top">
                            <h3 class="poke-card-name"><?php echo htmlspecialchars($p2['nome']); ?></h3>
                            <span class="poke-turn-pill"><?php echo !$isP1Turn ? '⚡ Tuo turno' : 'Avversario'; ?></span>
                        </div>

                        <div class="poke-type-row">
                            <span class="poke-type-pill <?php echo $pillClass($p2['tipo_primario']); ?>"><?php echo htmlspecialchars($p2['tipo_primario']); ?></span>
                            <?php if (!empty($p2['tipo_secondario'])): ?>
                                <span class="poke-type-pill <?php echo $pillClass($p2['tipo_secondario']); ?>"><?php echo htmlspecialchars($p2['tipo_secondario']); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="poke-sprite-stage">
                            <img class="poke-sprite-img"
                                 src="<?php echo htmlspecialchars($p2Sprite); ?>"
                                 onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($p2Fallback); ?>';"
                                 alt="<?php echo htmlspecialchars($p2['nome']); ?>">
                            <div id="fx-p2" class="battle-fx-overlay <?php echo $lastTarget === 'p2' ? 'active' : ''; ?>">
                                <img id="fx-img-p2" src="<?php echo $lastTarget === 'p2' ? htmlspecialchars($lastAttack['gif']) : ''; ?>" alt="Effetto attacco">
                            </div>
                        </div>

                        <div class="studio-bar-track">
                            <div class="studio-bar-fill <?php echo $hpClass($p2Pct); ?>" style="width: <?php echo $p2Pct; ?>%;"></div>
                            <span class="studio-bar-label">HP <?php echo $p2Hp; ?> / <?php echo $p2MaxHp; ?></span>
                        </div>

                        <div class="studio-bar-track">
                            <div class="studio-bar-fill <?php echo $p2Energy >= $specialCost ? 'energy-on' : 'energy-off'; ?>" style="width: <?php echo $p2Energy; ?>%;"></div>
                            <span class="studio-bar-label">⚡ Energia <?php echo $p2Energy; ?>%</span>
                        </div>

                        <div class="poke-stats-grid">
                            <div class="poke-stat-chip"><span class="poke-stat-label">ATK</span><span class="poke-stat-val"><?php echo (int) $p2['attacco']; ?></span></div>
                            <div class="poke-stat-chip"><span class="poke-stat-label">DEF</span><span class="poke-stat-val"><?php echo (int) $p2['difesa']; ?></span></div>
                            <div class="poke-stat-chip"><span class="poke-stat-label">SP.ATK</span><span class="poke-stat-val"><?php echo (int) $p2['sp_attacco']; ?></span></div>
                            <div class="poke-stat-chip"><span class="poke-stat-label">SPD</span><span class="poke-stat-val"><?php echo (int) $p2['velocita']; ?></span></div>
                        </div>
                    </article>
                </div>

                <!-- Dock Mosse (Proposal 3) -->
                <div class="arena-move-dock">
                    <a href="<?php echo $linkPrefix ?? '?url='; ?>battle/play&id=<?php echo (int) $battle['id']; ?>&action=attack&move_type=physical"
                       class="move-btn move-btn-physical"
                       data-gif="<?php echo htmlspecialchars($physicalMove['gif']); ?>"
                       data-target="<?php echo $nextTargetSide; ?>"
                       onclick="return triggerAttackAnimation(event, this);">
                        <img class="move-btn-gif" src="<?php echo htmlspecialchars($physicalMove['gif']); ?>" alt="Attacco Fisico">
                        <span class="move-btn-meta">
                            <span class="move-btn-title">Attacco Fisico · <?php echo htmlspecialchars($physicalMove['name']); ?></span>
                            <span class="move-btn-sub"><?php echo htmlspecialchars($nextAttackerName); ?> · +<?php echo $physicalGain; ?>% Energia ⚡</span>
                        </span>
                    </a>

                    <?php if ($canUseSpecial): ?>
                        <a href="<?php echo $linkPrefix ?? '?url='; ?>battle/play&id=<?php echo (int) $battle['id']; ?>&action=attack&move_type=special"
                           class="move-btn move-btn-special"
                           data-gif="<?php echo htmlspecialchars($specialMove['gif']); ?>"
                           data-target="<?php echo $nextTargetSide; ?>"
                           onclick="return triggerAttackAnimation(event, this);">
                            <img class="move-btn-gif" src="<?php echo htmlspecialchars($specialMove['gif']); ?>" alt="Attacco Speciale">
                            <span class="move-btn-meta">
                                <span class="move-btn-title">Attacco Speciale · <?php echo htmlspecialchars($specialMove['name']); ?></span>
                                <span class="move-btn-sub"><?php echo htmlspecialchars($nextAttackerName); ?> · -<?php echo $specialCost; ?>% Energia ⚡</span>
                            </span>
                        </a>
                    <?php else: ?>
                        <div class="move-btn move-btn-disabled" aria-disabled="true">
                            <img class="move-btn-gif" src="<?php echo htmlspecialchars($specialMove['gif']); ?>" alt="Attacco Speciale Bloccato">
                            <span class="move-btn-meta">
                                <span class="move-btn-title">🔒 <?php echo htmlspecialchars($specialMove['name']); ?></span>
                                <span class="move-btn-sub">Serve <?php echo $specialCost; ?>% Energia (hai <?php echo (int) $currentEnergy; ?>%)</span>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Diario di Battaglia -->
                <div class="arena-log-card">
                    <h4>📜 Diario di Battaglia</h4>
                    <?php if (!empty($battleLog)): ?>
                        <ul class="arena-log-list">
                            <?php foreach (array_reverse($battleLog) as $entry): ?>
                                <li><?php echo htmlspecialchars($entry); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="margin: 0; font-size: 12.5px; color: #6b768c;">
                            La battaglia è iniziata! Scegli la prima mossa di <strong><?php echo htmlspecialchars($nextAttackerName); ?></strong>.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Colonna Destra: Storico Battaglie (Proposal 3) -->
            <aside class="history-sidebar">
                <h3>Storico Battaglie</h3>
                <?php if (empty($recentBattles)): ?>
                    <p style="font-size: 12.5px; color: #6b768c; margin: 0;">Nessuna altra battaglia recente.</p>
                <?php else: ?>
                    <?php foreach ($recentBattles as $rb):
                        $rbDone = ($rb['status'] ?? '') === 'completed';
                        $rbP1Id = (int) ($rb['pokemon_challenger_id'] ?? 1);
                        $rbP2Id = (int) ($rb['pokemon_challenged_id'] ?? 4);
                        $rbP1Name = $rb['p1_nome'] ?? ('#' . $rbP1Id);
                        $rbP2Name = $rb['p2_nome'] ?? ('#' . $rbP2Id);
                    ?>
                        <div class="history-item">
                            <div class="history-item-top">
                                <div class="history-item-names"><?php echo htmlspecialchars($rbP1Name . ' vs ' . $rbP2Name); ?></div>
                                <span class="history-status-pill <?php echo $rbDone ? 'completed' : 'ongoing'; ?>">
                                    <?php echo $rbDone ? 'Conclusa' : 'In corso'; ?>
                                </span>
                            </div>
                            <div class="history-item-bottom">
                                <div class="history-thumbs">
                                    <img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/<?php echo $rbP1Id; ?>.gif"
                                         onerror="this.onerror=null;this.src='https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/<?php echo $rbP1Id; ?>.png';"
                                         alt="<?php echo htmlspecialchars($rbP1Name); ?>">
                                    <img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/<?php echo $rbP2Id; ?>.gif"
                                         onerror="this.onerror=null;this.src='https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/<?php echo $rbP2Id; ?>.png';"
                                         alt="<?php echo htmlspecialchars($rbP2Name); ?>">
                                </div>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <?php if ($rbDone): ?>
                                        <a href="<?php echo $linkPrefix ?? '?url='; ?>battle/result&id=<?php echo (int) $rb['id']; ?>" class="dex-action-btn">Risultato</a>
                                    <?php else: ?>
                                        <a href="<?php echo $linkPrefix ?? '?url='; ?>battle/play&id=<?php echo (int) $rb['id']; ?>" class="dex-action-btn">Continua</a>
                                    <?php endif; ?>
                                    <button type="button" class="dex-action-btn dex-action-danger" onclick="confirmDeleteBattle(<?php echo (int) $rb['id']; ?>, '<?php echo htmlspecialchars($rbP1Name . ' vs ' . $rbP2Name, ENT_QUOTES); ?>')" title="Elimina questo combattimento">🗑️ Elimina</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </aside>
        </div>

        <script>
        let attackInProgress = false;

        function confirmDeleteBattle(id, title) {
            if (confirm('Sei sicuro di voler eliminare il combattimento ' + title + '?')) {
                window.location.href = '<?php echo $linkPrefix ?? "?url="; ?>battle/delete&id=' + id;
            }
        }

        window.addEventListener('load', function () {
            document.querySelectorAll('.battle-fx-overlay.active').forEach(function (el) {
                setTimeout(function () {
                    el.classList.remove('active');
                }, 1200);
            });
        });

        function triggerAttackAnimation(event, linkEl) {
            if (attackInProgress) {
                event.preventDefault();
                return false;
            }
            event.preventDefault();
            attackInProgress = true;

            const target = linkEl.dataset.target;
            const gifUrl = linkEl.dataset.gif;
            const url = linkEl.getAttribute('href');

            const fxOverlay = document.getElementById('fx-' + target);
            const fxImg = document.getElementById('fx-img-' + target);
            const card = document.getElementById('card-' + target);

            if (fxOverlay && fxImg && gifUrl) {
                fxImg.src = gifUrl + '?t=' + Date.now();
                fxOverlay.classList.add('active');
            }
            if (card) {
                card.classList.remove('battle-card-hit');
                void card.offsetWidth;
                card.classList.add('battle-card-hit');
            }

            setTimeout(function () {
                window.location.href = url;
            }, 650);

            return false;
        }
        </script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
