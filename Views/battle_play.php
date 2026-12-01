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

    $battleMode = $battle['mode'] ?? 'cpu'; // 'cpu' | 'remote' | 'local'
    $isCpuMode = ($battleMode === 'cpu');
    $isRemoteMode = ($battleMode === 'remote');
    $isWaitingOpponent = $isRemoteMode && (($battle['status'] ?? '') === 'waiting');
    $mySide = $mySide ?? 'p1';
    $isCpuTurn = $isCpuMode && !$isP1Turn && !$isWaitingOpponent;
    $isRemoteWaitingTurn = $isRemoteMode && !$isWaitingOpponent && (($isP1Turn && $mySide !== 'p1') || (!$isP1Turn && $mySide !== 'p2'));

    $opponentEmail = $battle['opponent_email'] ?? '';
    $opponentTrainerName = $battle['opponent_name'] ?? ($isCpuMode ? 'CPU AI' : ($opponentEmail ?: 'Avversario'));
    $inviteToken = $battle['invite_token'] ?? '';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost:9000';
    $inviteUrl = $inviteToken ? ($scheme . '://' . $host . '/' . ($linkPrefix ?? '?url=') . 'battle/join&token=' . urlencode($inviteToken)) : '';
    $mailtoSubject = rawurlencode('⚔️ Sfida Pokémon da ' . ($user['name'] ?? 'un Allenatore') . ' su PokéChallenge!');
    $mailtoBody = rawurlencode("Ciao!\n\nTi sfido a uno scontro Pokémon live su PokéChallenge Arena!\nHo scelto " . ($p1['nome'] ?? 'il mio Pokémon') . ".\n\nCollegati al server da questo link per scegliere il tuo Pokémon e iniziare la battaglia:\n" . $inviteUrl . "\n\nBuona fortuna!");
    $mailtoHref = 'mailto:' . rawurlencode($opponentEmail) . '?subject=' . $mailtoSubject . '&body=' . $mailtoBody;

    $p1Id = (int) $p1['id'];
    $p2Id = (int) $p2['id'];
    $p1Sprite = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$p1Id}.gif";
    $p2Sprite = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$p2Id}.gif";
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

        <!-- ===============================================================
             EFFETTO 3D INTRO SCONTRO: Card che ruotano in 3D con VS al centro
             =============================================================== -->
        <?php if (!$isWaitingOpponent): ?>
        <div id="battle-3d-intro" class="battle-3d-overlay" style="display: none;" role="dialog" aria-label="Introduzione 3D Battaglia">
            <div class="battle-3d-stage">
                <!-- Card 3D Sinistra (Pokémon 1) -->
                <div class="card-3d-scene">
                    <div class="card-3d-flipper card-3d-left">
                        <div class="card-3d-face card-3d-front <?php echo $typeClass($p1['tipo_primario']); ?>">
                            <div class="card-3d-tag"><?php echo htmlspecialchars($user['name'] ?? 'Tu'); ?></div>
                            <img src="<?php echo htmlspecialchars($p1Sprite); ?>"
                                 onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($p1Fallback); ?>';"
                                 alt="<?php echo htmlspecialchars($p1['nome']); ?>"
                                 class="card-3d-gif">
                            <div class="card-3d-name"><?php echo htmlspecialchars($p1['nome']); ?></div>
                            <div class="card-3d-types">
                                <span class="poke-type-pill <?php echo $pillClass($p1['tipo_primario']); ?>"><?php echo htmlspecialchars($p1['tipo_primario']); ?></span>
                            </div>
                            <div class="card-3d-mini-stats">
                                <span>HP <?php echo $p1MaxHp; ?></span>
                                <span>ATK <?php echo (int) $p1['attacco']; ?></span>
                                <span>SPD <?php echo (int) $p1['velocita']; ?></span>
                            </div>
                        </div>
                        <div class="card-3d-face card-3d-back">
                            <div class="card-3d-back-emblem">
                                <div class="card-3d-pokeball"></div>
                                <span>POKÉCHALLENGE</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Badge VS Centrale Esplosivo -->
                <div class="battle-3d-vs-wrap">
                    <div class="battle-3d-vs-ring"></div>
                    <div class="battle-3d-vs-badge">VS</div>
                </div>

                <!-- Card 3D Destra (Pokémon 2) -->
                <div class="card-3d-scene">
                    <div class="card-3d-flipper card-3d-right">
                        <div class="card-3d-face card-3d-front <?php echo $typeClass($p2['tipo_primario']); ?>">
                            <div class="card-3d-tag"><?php echo htmlspecialchars($opponentTrainerName); ?></div>
                            <img src="<?php echo htmlspecialchars($p2Sprite); ?>"
                                 onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($p2Fallback); ?>';"
                                 alt="<?php echo htmlspecialchars($p2['nome']); ?>"
                                 class="card-3d-gif">
                            <div class="card-3d-name"><?php echo htmlspecialchars($p2['nome']); ?></div>
                            <div class="card-3d-types">
                                <span class="poke-type-pill <?php echo $pillClass($p2['tipo_primario']); ?>"><?php echo htmlspecialchars($p2['tipo_primario']); ?></span>
                            </div>
                            <div class="card-3d-mini-stats">
                                <span>HP <?php echo $p2MaxHp; ?></span>
                                <span>ATK <?php echo (int) $p2['attacco']; ?></span>
                                <span>SPD <?php echo (int) $p2['velocita']; ?></span>
                            </div>
                        </div>
                        <div class="card-3d-face card-3d-back">
                            <div class="card-3d-back-emblem">
                                <div class="card-3d-pokeball"></div>
                                <span>POKÉCHALLENGE</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <button type="button" id="battle-3d-start-btn" class="battle-3d-start-btn" onclick="close3DIntro()">⚔️ Inizia Scontro!</button>
        </div>
        <?php endif; ?>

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

        <!-- Barra Info Modalità + Tasto Intro 3D -->
        <div class="arena-mode-bar">
            <div class="arena-mode-badges">
                <?php if ($isRemoteMode): ?>
                    <span class="arena-mode-pill remote">📧 Scontro Remoto · <?php echo htmlspecialchars($opponentEmail ?: $opponentTrainerName); ?></span>
                <?php else: ?>
                    <span class="arena-mode-pill cpu">🤖 Scontro vs CPU<?php echo ($battle['difficulty'] ?? '') === 'expert' ? ' (Esperto)' : ''; ?></span>
                <?php endif; ?>
            </div>
            <?php if (!$isWaitingOpponent): ?>
                <button type="button" class="dex-action-btn" onclick="play3DIntro()">🎬 Intro 3D</button>
            <?php endif; ?>
        </div>

        <!-- Pannello Invito Remoto via Email (quando l'avversario deve ancora collegarsi) -->
        <?php if ($isRemoteMode && $inviteUrl): ?>
            <div class="remote-invite-box <?php echo $isWaitingOpponent ? 'is-waiting' : 'is-connected'; ?>">
                <div class="remote-invite-top">
                    <div>
                        <strong>
                            <?php if ($isWaitingOpponent): ?>
                                ⏳ In attesa che <?php echo htmlspecialchars($opponentEmail ?: 'l\'avversario'); ?> si colleghi al server...
                            <?php else: ?>
                                ✅ <?php echo htmlspecialchars($opponentTrainerName); ?> è connesso allo scontro!
                            <?php endif; ?>
                        </strong>
                        <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                            Invia l'invito via email o condividi il link diretto del server con il tuo avversario.
                        </div>
                    </div>
                </div>
                <div class="remote-invite-link-row">
                    <input type="text" id="remote-invite-url-input" value="<?php echo htmlspecialchars($inviteUrl); ?>" readonly class="form-control" style="font-size: 12px;">
                </div>
                <div class="remote-invite-actions">
                    <a href="<?php echo htmlspecialchars($mailtoHref); ?>" class="dex-action-btn dex-action-primary">📧 Invia Email</a>
                    <button type="button" class="dex-action-btn" onclick="copyInviteLink()">📋 Copia Link</button>
                </div>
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
                            <h3 class="poke-card-name" style="cursor: pointer;" onclick="openPokemonSheet(<?php echo $p1Id; ?>)" title="Apri scheda personale">
                                <?php echo htmlspecialchars($p1['nome']); ?>
                            </h3>
                            <span class="poke-turn-pill"><?php echo $isP1Turn ? '⚡ Tuo turno' : 'Turno ' . $currentTurn; ?></span>
                        </div>

                        <div class="poke-type-row" style="justify-content: space-between; align-items: center;">
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <span class="poke-type-pill <?php echo $pillClass($p1['tipo_primario']); ?>"><?php echo htmlspecialchars($p1['tipo_primario']); ?></span>
                                <?php if (!empty($p1['tipo_secondario'])): ?>
                                    <span class="poke-type-pill <?php echo $pillClass($p1['tipo_secondario']); ?>"><?php echo htmlspecialchars($p1['tipo_secondario']); ?></span>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="poke-sheet-trigger" onclick="openPokemonSheet(<?php echo $p1Id; ?>)">📋 Scheda</button>
                        </div>

                        <div class="poke-sprite-stage" style="cursor: pointer;" onclick="openPokemonSheet(<?php echo $p1Id; ?>)" title="Tocca per vedere la scheda completa">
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
                            <h3 class="poke-card-name" style="cursor: pointer;" onclick="openPokemonSheet(<?php echo $p2Id; ?>)" title="Apri scheda personale">
                                <?php echo $isWaitingOpponent ? 'In attesa...' : htmlspecialchars($p2['nome']); ?>
                            </h3>
                            <span class="poke-turn-pill">
                                <?php
                                    if ($isWaitingOpponent) echo '⏳ Invitato';
                                    elseif (!$isP1Turn) echo ($isCpuMode ? '🤖 Turno CPU' : '⚡ Turno avversario');
                                    else echo ($isCpuMode ? '🤖 CPU' : htmlspecialchars($opponentTrainerName));
                                ?>
                            </span>
                        </div>

                        <div class="poke-type-row" style="justify-content: space-between; align-items: center;">
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <?php if (!$isWaitingOpponent): ?>
                                    <span class="poke-type-pill <?php echo $pillClass($p2['tipo_primario']); ?>"><?php echo htmlspecialchars($p2['tipo_primario']); ?></span>
                                    <?php if (!empty($p2['tipo_secondario'])): ?>
                                        <span class="poke-type-pill <?php echo $pillClass($p2['tipo_secondario']); ?>"><?php echo htmlspecialchars($p2['tipo_secondario']); ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <?php if (!$isWaitingOpponent): ?>
                                <button type="button" class="poke-sheet-trigger" onclick="openPokemonSheet(<?php echo $p2Id; ?>)">📋 Scheda</button>
                            <?php endif; ?>
                        </div>

                        <div class="poke-sprite-stage" <?php if (!$isWaitingOpponent): ?>style="cursor: pointer;" onclick="openPokemonSheet(<?php echo $p2Id; ?>)" title="Tocca per vedere la scheda completa"<?php endif; ?>>
                            <?php if ($isWaitingOpponent): ?>
                                <div style="font-size: 46px; opacity: 0.4;">❓</div>
                            <?php else: ?>
                                <img class="poke-sprite-img"
                                     src="<?php echo htmlspecialchars($p2Sprite); ?>"
                                     onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($p2Fallback); ?>';"
                                     alt="<?php echo htmlspecialchars($p2['nome']); ?>">
                            <?php endif; ?>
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

                <!-- Dock Mosse / Turno CPU / Attesa Remoto -->
                <?php if ($isWaitingOpponent): ?>
                    <div class="cpu-thinking-banner">
                        ⏳ Appena <strong><?php echo htmlspecialchars($opponentEmail ?: 'l\'avversario'); ?></strong> apre il link di invito e sceglie il suo Pokémon, la battaglia inizierà automaticamente con l'effetto 3D!
                    </div>
                <?php elseif ($isCpuTurn): ?>
                    <div class="cpu-thinking-banner" id="cpu-thinking-box">
                        🤖 <strong><?php echo htmlspecialchars($p2['nome']); ?> (CPU)</strong> sta scegliendo la sua mossa...
                    </div>
                <?php elseif ($isRemoteWaitingTurn): ?>
                    <div class="cpu-thinking-banner">
                        ⏳ In attesa della mossa di <strong><?php echo htmlspecialchars($nextAttackerName); ?></strong> dal dispositivo remoto...
                    </div>
                <?php else: ?>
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
                <?php endif; ?>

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

            <!-- Colonna Destra: Storico Battaglie -->
            <aside class="history-sidebar">
                <h3>Storico Battaglie</h3>
                <?php if (empty($recentBattles)): ?>
                    <p style="font-size: 12.5px; color: #6b768c; margin: 0;">Nessuna altra battaglia recente.</p>
                <?php else: ?>
                    <?php foreach ($recentBattles as $rb):
                        $rbDone = ($rb['status'] ?? '') === 'completed';
                        $rbP1Id = (int) ($rb['pokemon_challenger_id'] ?? 1);
                        $rbP2Id = (int) ($rb['pokemon_challenged_id'] ?? 4);
                        $rbP1Name = $rb['p1_nome'] ?? ('Pokémon ' . $rbP1Id);
                        $rbP2Name = $rb['p2_nome'] ?? ('Pokémon ' . $rbP2Id);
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
                                         alt="<?php echo htmlspecialchars($rbP1Name); ?>"
                                         style="cursor: pointer;"
                                         onclick="openPokemonSheet(<?php echo $rbP1Id; ?>)">
                                    <img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/<?php echo $rbP2Id; ?>.gif"
                                         onerror="this.onerror=null;this.src='https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/<?php echo $rbP2Id; ?>.png';"
                                         alt="<?php echo htmlspecialchars($rbP2Name); ?>"
                                         style="cursor: pointer;"
                                         onclick="openPokemonSheet(<?php echo $rbP2Id; ?>)">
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
        const battleId = <?php echo (int) $battle['id']; ?>;
        const currentTurn = <?php echo (int) $currentTurn; ?>;
        const linkPrefix = '<?php echo $linkPrefix ?? "?url="; ?>';

        function confirmDeleteBattle(id, title) {
            if (confirm('Sei sicuro di voler eliminare il combattimento ' + title + '?')) {
                window.location.href = linkPrefix + 'battle/delete&id=' + id;
            }
        }

        function copyInviteLink() {
            const inp = document.getElementById('remote-invite-url-input');
            if (!inp) return;
            inp.select();
            inp.setSelectionRange(0, 99999);
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(inp.value).then(() => alert('Link di invito copiato! Invialo al tuo avversario.'));
            } else {
                document.execCommand('copy');
                alert('Link di invito copiato!');
            }
        }

        /* --- Effetto 3D Intro Scontro --- */
        let introTimer = null;

        function mount3DIntro() {
            const overlay = document.getElementById('battle-3d-intro');
            const targetParent = document.querySelector('.pokedex-screen') || document.body;
            if (overlay && overlay.parentElement !== targetParent) {
                targetParent.appendChild(overlay);
            }
            return overlay;
        }

        window.play3DIntro = function() {
            const overlay = mount3DIntro();
            if (!overlay) return;
            overlay.classList.remove('is-playing', 'is-closing');
            overlay.style.display = 'flex';
            void overlay.offsetWidth;
            overlay.classList.add('is-playing');
            if (introTimer) clearTimeout(introTimer);
            introTimer = setTimeout(() => {
                close3DIntro();
            }, 3800);
        };

        window.close3DIntro = function() {
            const overlay = document.getElementById('battle-3d-intro');
            if (!overlay) return;
            if (introTimer) clearTimeout(introTimer);
            overlay.classList.add('is-closing');
            setTimeout(() => {
                overlay.style.display = 'none';
                overlay.classList.remove('is-playing', 'is-closing');
            }, 280);
        };

        document.addEventListener('click', function (e) {
            const overlay = document.getElementById('battle-3d-intro');
            if (overlay && e.target === overlay) {
                close3DIntro();
            }
        });

        document.addEventListener('keydown', function (e) {
            const overlay = document.getElementById('battle-3d-intro');
            if (e.key === 'Escape' && overlay && overlay.style.display !== 'none') {
                close3DIntro();
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            mount3DIntro();
            // Mostra effetto 3D automatico all'inizio dello scontro (una volta per battaglia o su ?intro=1)
            const urlParams = new URLSearchParams(window.location.search);
            const forceIntro = urlParams.get('intro') === '1';
            const introKey = 'poke_intro_3d_seen_' + battleId;
            const isWaiting = <?php echo $isWaitingOpponent ? 'true' : 'false'; ?>;
            if (!isWaiting && (forceIntro || (currentTurn <= 1 && !sessionStorage.getItem(introKey)))) {
                sessionStorage.setItem(introKey, '1');
                play3DIntro();
            }

            document.querySelectorAll('.battle-fx-overlay.active').forEach(function (el) {
                setTimeout(function () {
                    el.classList.remove('active');
                }, 1200);
            });

            // Turno automatico della CPU AI
            <?php if ($isCpuTurn): ?>
            setTimeout(function () {
                window.location.href = linkPrefix + 'battle/play&id=' + battleId + '&action=cpu_attack';
            }, 1050);
            <?php endif; ?>

            // Polling live per battaglie remote via email
            <?php if ($isWaitingOpponent || $isRemoteWaitingTurn): ?>
            const initialStatus = '<?php echo htmlspecialchars($battle['status'] ?? 'ongoing'); ?>';
            setInterval(async function () {
                try {
                    const res = await fetch(linkPrefix + 'api/battle/state&id=' + battleId);
                    const st = await res.json();
                    if (st && (st.turn !== currentTurn || st.status !== initialStatus)) {
                        window.location.reload();
                    }
                } catch (e) {}
            }, 2500);
            <?php endif; ?>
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
