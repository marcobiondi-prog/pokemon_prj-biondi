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

            <div class="dex-topbar">
                <a href="/pokemon/lan_challenge-/public/?url=challenges/create" class="dex-icon-btn" title="Crea nuova challenge" aria-label="Crea nuova challenge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg>
                </a>
                <div class="dex-tab dex-tab-user">
                    <?php include __DIR__ . '/layouts/account-tab.php'; ?>
                </div>
                <div class="dex-count"><?php echo count($challenges); ?></div>
            </div>

            <?php if (empty($challenges)): ?>
                <div class="alert alert-info">
                    <p>Non hai ancora creato nessuna challenge.</p>
                    <p><a href="/pokemon/lan_challenge-/public/?url=challenges/create">Creane una ora</a></p>
                </div>
            <?php else: ?>
                <div class="dex-list">
                    <?php foreach ($challenges as $challenge):
                        $isAccepted = ($challenge['status'] ?? 'pending') === 'accepted';
                        $progress = $isAccepted ? 100 : 50;
                        $statusLabel = $isAccepted ? 'Accettata' : 'In attesa';
                        $opponent = getOpponent($challenge, (int) $user['id']);
                        $initials = strtoupper(substr($opponent['name'] ?? '?', 0, 1) . substr($opponent['cognome'] ?? '', 0, 1));
                    ?>
                        <div class="dex-row">
                            <div class="dex-row-info">
                                <h4 class="dex-row-title"><?php echo htmlspecialchars($challenge['title']); ?></h4>
                                <div class="dex-row-sub"><?php echo htmlspecialchars($statusLabel); ?> · <?php echo htmlspecialchars(explode(' ', $challenge['created_at'])[0]); ?></div>
                                <div class="dex-progress">
                                    <div class="dex-progress-fill" style="width: <?php echo (int) $progress; ?>%"></div>
                                </div>
                                <div class="dex-row-actions">
                                    <a href="/pokemon/lan_challenge-/public/?url=challenges/show&id=<?php echo (int) $challenge['id']; ?>" class="dex-action-btn">Visualizza</a>
                                    <button type="button" class="dex-action-btn dex-action-danger" onclick="showDeleteConfirmation(<?php echo (int) $challenge['id']; ?>, '<?php echo htmlspecialchars($challenge['title']); ?>')">Elimina</button>
                                </div>
                            </div>
                            <div class="dex-row-visual">
                                <span class="dex-avatar"><?php echo htmlspecialchars($initials); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
<?php require __DIR__ . '/layouts/footer.php'; ?>

<style>
    .delete-modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .delete-modal-content {
        background-color: #f8f8f8;
        margin: auto;
        padding: 2cqw;
        border-radius: 12px;
        width: 90%;
        max-width: 400px;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translate(-50%, -60%);
        }
        to {
            opacity: 1;
            transform: translate(-50%, -50%);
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
        document.getElementById('challengeTitleInModal').textContent = '"' + title + '"';
        document.getElementById('deleteModal').style.display = 'block';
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

    // Chiude il modal con il tasto ESC
    window.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeDeleteModal();
        }
    });
</script>
