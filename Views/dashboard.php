<?php $title = 'Dashboard - Challenge App'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
        <div class="dashboard">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php
                    echo htmlspecialchars($_SESSION['success']);
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php
                    echo htmlspecialchars($_SESSION['error']);
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <?php
            $activeTab = $_GET['tab'] ?? 'challenges';
            ?>
            <!-- Switcher Sezioni: Dividi Challenge e Battaglie -->
            <div class="dash-section-switcher" role="tablist" aria-label="Filtro sezioni">
                <button type="button" class="dash-switcher-btn <?php echo ($activeTab === 'challenges') ? 'is-active' : ''; ?>" id="tab-btn-challenges" onclick="switchDashboardTab('challenges')">
                    🎯 Le tue Challenge
                    <span class="studio-count-badge"><?php echo count($challenges); ?></span>
                </button>
                <button type="button" class="dash-switcher-btn <?php echo ($activeTab === 'battles') ? 'is-active' : ''; ?>" id="tab-btn-battles" onclick="switchDashboardTab('battles')">
                    ⚔️ Storico Battaglie
                    <span class="studio-count-badge blue"><?php echo count($battles ?? []); ?></span>
                </button>
                <button type="button" class="dash-switcher-btn <?php echo ($activeTab === 'all') ? 'is-active' : ''; ?>" id="tab-btn-all" onclick="switchDashboardTab('all')">
                    Tutte
                </button>
            </div>

            <div class="studio-dash-grid" id="dashboard-grid">
                <!-- Sezione 1: Le tue Challenge -->
                <section class="studio-panel" id="panel-challenges">
                    <div class="studio-panel-header">
                        <h3 class="studio-panel-title">
                            🎯 Le tue Challenge
                            <span class="studio-count-badge"><?php echo count($challenges); ?></span>
                        </h3>
                        <a href="<?php echo $linkPrefix ?? '?url='; ?>challenges/create" class="dex-action-btn dex-action-primary">+ Nuova</a>
                    </div>

                    <?php if (empty($challenges)): ?>
                        <div class="alert alert-info" style="margin-bottom: 0;">
                            <p style="margin: 0;">Non hai ancora creato nessuna challenge. Usa il tasto <strong>+ Nuova</strong> per iniziare.</p>
                        </div>
                    <?php else: ?>
                        <div class="dex-list">
                            <?php foreach ($challenges as $challenge):
                                $isAccepted = ($challenge['status'] ?? 'pending') === 'accepted';
                                $statusLabel = $isAccepted ? '✅ Accettata' : '⏳ In attesa';
                                $statusClass = $isAccepted ? 'is-accepted' : 'is-pending';
                                $opponent = getOpponent($challenge, (int) $user['id']);
                                $initials = strtoupper(substr($opponent['name'] ?? '?', 0, 1) . substr($opponent['cognome'] ?? '', 0, 1));
                                $chPokeId = (int) ($challenge['pokemon_challenger_id'] ?? 0);
                            ?>
                                <div class="dex-row">
                                    <div class="dex-row-info" style="flex: 1; min-width: 0;">
                                        <h4 class="dex-row-title"><?php echo htmlspecialchars($challenge['title']); ?></h4>
                                        <div class="challenge-status-row">
                                            <span class="challenge-status-badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
                                            <span class="challenge-date-meta"><?php echo htmlspecialchars(explode(' ', $challenge['created_at'])[0]); ?></span>
                                        </div>
                                        <div class="dex-row-actions">
                                            <a href="<?php echo $linkPrefix ?? '?url='; ?>challenges/show&id=<?php echo (int) $challenge['id']; ?>" class="dex-action-btn">Visualizza</a>
                                            <button type="button" class="dex-action-btn dex-action-danger" onclick="showDeleteConfirmation(<?php echo (int) $challenge['id']; ?>, '<?php echo htmlspecialchars($challenge['title'], ENT_QUOTES); ?>')">Elimina</button>
                                        </div>
                                    </div>
                                    <div class="dex-row-visual">
                                        <?php if ($chPokeId > 0): ?>
                                            <img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/<?php echo $chPokeId; ?>.gif"
                                                 onerror="this.onerror=null;this.src='https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/<?php echo $chPokeId; ?>.png';"
                                                 alt="Pokémon"
                                                 class="battle-row-gif"
                                                 style="cursor: pointer;"
                                                 onclick="openPokemonSheet(<?php echo $chPokeId; ?>)">
                                        <?php else: ?>
                                            <span class="dex-avatar"><?php echo htmlspecialchars($initials); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Sezione 2: Storico Battaglie Pokémon -->
                <section class="studio-panel" id="panel-battles">
                    <div class="studio-panel-header">
                        <h3 class="studio-panel-title">
                            ⚔️ Storico Battaglie
                            <span class="studio-count-badge blue"><?php echo count($battles ?? []); ?></span>
                        </h3>
                        <a href="<?php echo $linkPrefix ?? '?url='; ?>battle/create" class="dex-action-btn dex-action-primary">+ Battaglia</a>
                    </div>

                    <?php if (empty($battles)): ?>
                        <div class="alert alert-info" style="margin-bottom: 0;">
                            <p style="margin: 0;">Nessuna battaglia ancora giocata. Premi <strong>+ Battaglia</strong> per scendere in arena.</p>
                        </div>
                    <?php else: ?>
                        <div class="dex-list">
                            <?php foreach ($battles as $battle):
                                $isCompleted = ($battle['status'] ?? '') === 'completed';
                                $p1Id = (int) ($battle['pokemon_challenger_id'] ?? 6);
                                $p2Id = (int) ($battle['pokemon_challenged_id'] ?? 9);
                                $p1Name = $battle['p1_nome'] ?? ('Pokémon #' . $p1Id);
                                $p2Name = $battle['p2_nome'] ?? ('Pokémon #' . $p2Id);
                                $turnsPlayed = max(1, (int) ($battle['turn'] ?? 1) - ($isCompleted ? 1 : 0));
                                $battleDate = isset($battle['created_at']) ? explode(' ', $battle['created_at'])[0] : '';
                                $p1Gif = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$p1Id}.gif";
                                $p2Gif = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$p2Id}.gif";
                                $p1Art = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$p1Id}.png";
                                $p2Art = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$p2Id}.png";
                                $battleModeLabel = (($battle['mode'] ?? 'cpu') === 'remote') ? '📧 Remoto' : '🤖 CPU';
                            ?>
                                <div class="dex-row">
                                    <div class="dex-row-info" style="flex: 1; min-width: 0;">
                                        <h4 class="dex-row-title">
                                            <?php if ($isCompleted): ?>
                                                🏆 <?php echo htmlspecialchars($p1Name); ?> batte <?php echo htmlspecialchars($p2Name); ?>
                                            <?php else: ?>
                                                ⚔️ <?php echo htmlspecialchars($p1Name); ?> vs <?php echo htmlspecialchars($p2Name); ?>
                                            <?php endif; ?>
                                        </h4>
                                        <div class="dex-row-sub">
                                            <?php echo $battleModeLabel; ?> ·
                                            <?php echo $isCompleted ? 'Conclusa' : ((($battle['status'] ?? '') === 'waiting') ? 'In attesa invito' : 'In corso'); ?> ·
                                            Turni: <?php echo $turnsPlayed; ?> ·
                                            <?php echo htmlspecialchars($battleDate); ?>
                                        </div>
                                        <div class="dex-row-actions">
                                            <?php if ($isCompleted): ?>
                                                <a href="<?php echo $linkPrefix ?? '?url='; ?>battle/result&id=<?php echo (int) $battle['id']; ?>" class="dex-action-btn">Risultato</a>
                                            <?php else: ?>
                                                <a href="<?php echo $linkPrefix ?? '?url='; ?>battle/play&id=<?php echo (int) $battle['id']; ?>" class="dex-action-btn dex-action-primary">Continua</a>
                                            <?php endif; ?>
                                            <button type="button" class="dex-action-btn dex-action-danger" onclick="confirmDeleteBattle(<?php echo (int) $battle['id']; ?>, '<?php echo htmlspecialchars($p1Name . ' vs ' . $p2Name, ENT_QUOTES); ?>')" title="Elimina questo combattimento">🗑️ Elimina</button>
                                        </div>
                                    </div>
                                    <div class="dex-row-visual">
                                        <div class="battle-row-gifs">
                                            <img src="<?php echo htmlspecialchars($p1Gif); ?>" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($p1Art); ?>';" alt="<?php echo htmlspecialchars($p1Name); ?>" class="battle-row-gif" style="cursor: pointer;" title="Apri scheda <?php echo htmlspecialchars($p1Name); ?>" onclick="openPokemonSheet(<?php echo $p1Id; ?>)">
                                            <span class="battle-row-vs">VS</span>
                                            <img src="<?php echo htmlspecialchars($p2Gif); ?>" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($p2Art); ?>';" alt="<?php echo htmlspecialchars($p2Name); ?>" class="battle-row-gif" style="cursor: pointer;" title="Apri scheda <?php echo htmlspecialchars($p2Name); ?>" onclick="openPokemonSheet(<?php echo $p2Id; ?>)">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </div>
<?php require __DIR__ . '/layouts/footer.php'; ?>

<style>
    .delete-modal {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1300;
        background-color: rgba(15, 23, 42, 0.56);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        align-items: center;
        justify-content: center;
        padding: 16px;
        animation: fadeIn 0.2s ease;
    }

    @media (min-width: 1025px) {
        .pokedex-screen > .delete-modal {
            position: absolute;
            inset: 0;
            border-radius: 14px;
        }
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .delete-modal-content {
        background-color: #ffffff;
        padding: 20px 22px;
        border-radius: 16px;
        width: 100%;
        max-width: 390px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.28);
        animation: slideDown 0.22s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px) scale(0.97);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .delete-modal-header {
        font-size: clamp(16px, 3cqw, 20px);
        font-weight: bold;
        margin-bottom: 1.5cqw;
        color: #d32f2f;
    }

    .delete-modal-body {
        font-size: clamp(12px, 2cqw, 14px);
        margin-bottom: 2cqw;
        color: #333;
        line-height: 1.6;
    }

    .delete-modal-challenge-title {
        font-weight: bold;
        color: #1976d2;
        word-break: break-word;
        margin: 1cqw 0;
    }

    .delete-modal-actions {
        display: flex;
        gap: 1cqw;
        justify-content: flex-end;
    }

    .delete-modal-btn {
        padding: 0.8cqw 1.5cqw;
        border-radius: 6px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        font-size: clamp(11px, 1.8cqw, 13px);
        transition: all 0.2s ease;
    }

    .delete-modal-btn-cancel {
        background-color: #e0e0e0;
        color: #333;
    }

    .delete-modal-btn-cancel:hover {
        background-color: #d0d0d0;
    }

    .delete-modal-btn-delete {
        background-color: #d32f2f;
        color: white;
    }

    .delete-modal-btn-delete:hover {
        background-color: #b71c1c;
    }

    .delete-modal-btn:active {
        transform: scale(0.98);
    }
</style>

<!-- Modal di Conferma Eliminazione -->
<div id="deleteModal" class="delete-modal">
    <div class="delete-modal-content">
        <div class="delete-modal-header">⚠️ Elimina Challenge</div>
        <div class="delete-modal-body">
            Sei sicuro di voler eliminare la challenge:
            <div class="delete-modal-challenge-title" id="challengeTitleInModal"></div>
            <p>Questa azione non può essere annullata.</p>
        </div>
        <div class="delete-modal-actions">
            <button type="button" class="delete-modal-btn delete-modal-btn-cancel" onclick="closeDeleteModal()">Annulla</button>
            <button type="button" class="delete-modal-btn delete-modal-btn-delete" onclick="confirmDelete()">Elimina</button>
        </div>
    </div>
</div>

<script>
    let challengeIdToDelete = null;

    function showDeleteConfirmation(challengeId, title) {
        challengeIdToDelete = challengeId;
        const modal = document.getElementById('deleteModal');
        const screen = document.querySelector('.pokedex-screen');
        if (modal && screen && modal.parentElement !== screen) {
            screen.appendChild(modal);
        }
        document.getElementById('challengeTitleInModal').textContent = '"' + title + '"';
        if (modal) modal.style.display = 'flex';
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        challengeIdToDelete = null;
    }

    function confirmDelete() {
        if (challengeIdToDelete) {
            // Crea un form nascosto e lo invia
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '?url=challenges/delete';

            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'challenge_id';
            input.value = challengeIdToDelete;

            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Chiude il modal se clicchi fuori
    window.addEventListener('click', function(event) {
        const modal = document.getElementById('deleteModal');
        if (event.target === modal) {
            closeDeleteModal();
        }
    });

    function confirmDeleteBattle(id, title) {
        window.pokedexConfirm(
            '⚠️ Elimina Battaglia',
            'Sei sicuro di voler eliminare il combattimento "' + title + '"? Questa azione non può essere annullata.',
            function () {
                window.location.href = '<?php echo $linkPrefix ?? "?url="; ?>battle/delete&id=' + id;
            },
            'Elimina',
            true
        );
    }

    function switchDashboardTab(tab) {
        const pChallenges = document.getElementById('panel-challenges');
        const pBattles = document.getElementById('panel-battles');
        const grid = document.getElementById('dashboard-grid');
        const btnChallenges = document.getElementById('tab-btn-challenges');
        const btnBattles = document.getElementById('tab-btn-battles');
        const btnAll = document.getElementById('tab-btn-all');
        const mobHome = document.getElementById('mobile-nav-home');
        const mobHistory = document.getElementById('mobile-nav-history');

        [btnChallenges, btnBattles, btnAll].forEach(function (b) {
            if (b) b.classList.remove('is-active');
        });

        if (tab === 'challenges') {
            if (pChallenges) pChallenges.style.display = 'block';
            if (pBattles) pBattles.style.display = 'none';
            if (grid) grid.style.gridTemplateColumns = '1fr';
            if (btnChallenges) btnChallenges.classList.add('is-active');
            if (mobHome) mobHome.classList.add('is-active');
            if (mobHistory) mobHistory.classList.remove('is-active');
        } else if (tab === 'battles') {
            if (pChallenges) pChallenges.style.display = 'none';
            if (pBattles) pBattles.style.display = 'block';
            if (grid) grid.style.gridTemplateColumns = '1fr';
            if (btnBattles) btnBattles.classList.add('is-active');
            if (mobHome) mobHome.classList.remove('is-active');
            if (mobHistory) mobHistory.classList.add('is-active');
        } else {
            if (pChallenges) pChallenges.style.display = 'block';
            if (pBattles) pBattles.style.display = 'block';
            if (grid) grid.style.gridTemplateColumns = '';
            if (btnAll) btnAll.classList.add('is-active');
            if (mobHome) mobHome.classList.add('is-active');
            if (mobHistory) mobHistory.classList.remove('is-active');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab') || 'challenges';
        switchDashboardTab(tab);

        const mobHome = document.getElementById('mobile-nav-home');
        const mobHistory = document.getElementById('mobile-nav-history');

        if (mobHome) {
            mobHome.addEventListener('click', function (e) {
                e.preventDefault();
                switchDashboardTab('challenges');
                const nextUrl = new URL(window.location.href);
                nextUrl.searchParams.set('tab', 'challenges');
                window.history.replaceState({}, '', nextUrl.toString());
            });
        }

        if (mobHistory) {
            mobHistory.addEventListener('click', function (e) {
                e.preventDefault();
                switchDashboardTab('battles');
                const nextUrl = new URL(window.location.href);
                nextUrl.searchParams.set('tab', 'battles');
                window.history.replaceState({}, '', nextUrl.toString());
            });
        }
    });
</script>
