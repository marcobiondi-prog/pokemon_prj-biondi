                    </main>
                    <div class="screen-bottom-nav">
                        <button type="button" class="screen-nav-pill" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='?url=dashboard'; }" aria-label="Torna indietro">◀ Indietro</button>
                        <button type="button" class="screen-nav-pill" onclick="if (window.history.length > 1) { window.history.forward(); } else { window.location.href='?url=battle/play'; }" aria-label="Vai avanti">Avanti ▶</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/pokemon/lan_challenge-/assets/js/user-menu.js?v=3"></script>
    <?php if (!empty($pageScript)) { echo $pageScript; } ?>
</body>
</html>
