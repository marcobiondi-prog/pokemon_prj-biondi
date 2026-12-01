                    </main>

                    <!-- Desktop Standard Navigation Pills (visibili su Desktop con scocca Pokédex) -->
                    <div class="screen-bottom-nav desktop-only-nav">
                        <button type="button" class="screen-nav-pill" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='<?php echo $homeUrl ?? "?url=dashboard"; ?>'; }" aria-label="Torna indietro">◀ Indietro</button>
                        <button type="button" class="screen-nav-pill" onclick="if (window.history.length > 1) { window.history.forward(); } else { window.location.href='<?php echo ($linkPrefix ?? "?url=") . "battle/play"; ?>'; }" aria-label="Vai avanti">Avanti ▶</button>
                    </div>

                    <?php
                    $isDash = (empty($currentUrl) || $currentUrl === 'dashboard');
                    $isBattlesTab = $isDash && (($currentTab ?? 'challenges') === 'battles');
                    $isHomeTab = $isDash && !$isBattlesTab;
                    ?>
                    <!-- Native Mobile App Bottom Navigation Bar (Home | Sfide | Lotta | Storico | Profilo) -->
                    <nav class="mobile-app-bottom-bar" aria-label="Navigazione Mobile App">
                        <a href="<?php echo ($linkPrefix ?? '?url=') . 'dashboard&tab=challenges'; ?>" id="mobile-nav-home" class="mobile-tab-item <?php echo $isHomeTab ? 'is-active' : ''; ?>">
                            <svg class="mobile-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                <polyline points="9 22 9 12 15 12 15 22"/>
                            </svg>
                            <span class="mobile-tab-label">Home</span>
                        </a>
                        <a href="<?php echo ($linkPrefix ?? '?url=') . 'challenges/create'; ?>" id="mobile-nav-challenges" class="mobile-tab-item <?php echo str_starts_with($currentUrl ?? '', 'challenges') ? 'is-active' : ''; ?>">
                            <svg class="mobile-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="16"/>
                                <line x1="8" y1="12" x2="16" y2="12"/>
                            </svg>
                            <span class="mobile-tab-label">Sfide</span>
                        </a>
                        <a href="<?php echo ($linkPrefix ?? '?url=') . 'battle/play'; ?>" id="mobile-nav-battle" class="mobile-tab-item mobile-tab-battle <?php echo str_starts_with($currentUrl ?? '', 'battle') ? 'is-active' : ''; ?>">
                            <div class="mobile-tab-battle-icon-wrap">
                                <svg class="mobile-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                                </svg>
                            </div>
                            <span class="mobile-tab-label">Lotta</span>
                        </a>
                        <a href="<?php echo ($linkPrefix ?? '?url=') . 'dashboard&tab=battles'; ?>" id="mobile-nav-history" class="mobile-tab-item <?php echo $isBattlesTab ? 'is-active' : ''; ?>">
                            <svg class="mobile-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                <path d="M3 3v5h5"/>
                                <path d="M12 7v5l4 2"/>
                            </svg>
                            <span class="mobile-tab-label">Storico</span>
                        </a>
                        <a href="<?php echo ($linkPrefix ?? '?url=') . 'user/profile'; ?>" id="mobile-nav-profile" class="mobile-tab-item <?php echo str_starts_with($currentUrl ?? '', 'user/profile') ? 'is-active' : ''; ?>">
                            <svg class="mobile-tab-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                <circle cx="12" cy="7" r="4"/>
                            </svg>
                            <span class="mobile-tab-label">Profilo</span>
                        </a>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/pokemon/lan_challenge-/assets/js/user-menu.js?v=5"></script>

    <!-- PWA Service Worker & Mobile Install Banner Logic -->
    <script>
    (function() {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?php echo $swUrl ?? "./sw.js"; ?>')
                    .then(reg => console.log('PWA ServiceWorker attivo:', reg.scope))
                    .catch(err => console.warn('PWA ServiceWorker:', err));
            });
        }

        let deferredPrompt = null;
        const banner = document.getElementById('pwa-install-banner');
        const installBtn = document.getElementById('pwa-install-btn');
        const dismissBtn = document.getElementById('pwa-dismiss-btn');

        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const isDismissed = localStorage.getItem('poke_pwa_dismissed') === 'true';

        if (!isStandalone && !isDismissed && banner && window.innerWidth <= 1024) {
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredPrompt = e;
                banner.style.display = 'flex';
            });

            setTimeout(() => {
                if (!isStandalone && !isDismissed && banner && window.innerWidth <= 1024) {
                    banner.style.display = 'flex';
                }
            }, 1200);

            if (installBtn) {
                installBtn.addEventListener('click', async () => {
                    if (deferredPrompt) {
                        deferredPrompt.prompt();
                        await deferredPrompt.userChoice;
                        deferredPrompt = null;
                        banner.style.display = 'none';
                    } else {
                        alert("Per installare PokéChallenge come Web App:\n\n• Android / Chrome: tocca ⋮ in alto a destra e seleziona 'Installa app' o 'Aggiungi a schermata Home'.\n• iPhone / Safari: tocca Condividi in basso e poi 'Aggiungi alla schermata Home'.");
                    }
                });
            }

            if (dismissBtn) {
                dismissBtn.addEventListener('click', () => {
                    banner.style.display = 'none';
                    localStorage.setItem('poke_pwa_dismissed', 'true');
                });
            }
        }
    })();
    </script>
    <?php if (!empty($pageScript)) { echo $pageScript; } ?>
</body>
</html>
