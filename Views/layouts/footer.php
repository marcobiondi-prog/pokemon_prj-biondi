                    </main>

                    <?php
                    $isDash = (empty($currentUrl) || $currentUrl === 'dashboard');
                    $isBattlesTab = $isDash && (($currentTab ?? 'challenges') === 'battles');
                    $isHomeTab = $isDash && !$isBattlesTab;
                    ?>
                    <!-- App Bottom Navigation Bar (attiva su Mobile, Tablet, Surface Pro 9 e Desktop 2K+) -->
                    <nav class="mobile-app-bottom-bar" aria-label="Navigazione App">
                        <button type="button" class="bottom-history-btn" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='<?php echo $homeUrl ?? "?url=dashboard"; ?>'; }" aria-label="Torna indietro">◀ Indietro</button>

                        <div class="mobile-app-tabs-group">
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
                        </div>

                        <button type="button" class="bottom-history-btn" onclick="if (window.history.length > 1) { window.history.forward(); } else { window.location.href='<?php echo ($linkPrefix ?? "?url=") . "battle/play"; ?>'; }" aria-label="Vai avanti">Avanti ▶</button>
                    </nav>

                    <!-- Scheda Personale Pokémon Modal (dentro lo schermo Pokédex su Desktop, full-screen su Mobile) -->
                    <div id="pokemon-sheet-modal" class="poke-sheet-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="poke-sheet-title">
                        <div class="poke-sheet-dialog">
                            <button type="button" class="poke-sheet-close" onclick="closePokemonSheet()" aria-label="Chiudi scheda">✕</button>
                            <div id="poke-sheet-body" class="poke-sheet-body">
                                <div class="poke-sheet-loading">Caricamento scheda Pokémon...</div>
                            </div>
                        </div>
                    </div>

                    <!-- Popup Universale Pokédex (Alert & Conferme sempre DENTRO il display del Pokédex) -->
                    <div id="pokedex-popup-modal" class="pokedex-popup-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="pokedex-popup-title">
                        <div class="pokedex-popup-dialog">
                            <div class="pokedex-popup-header" id="pokedex-popup-title">Avviso</div>
                            <div class="pokedex-popup-body" id="pokedex-popup-message"></div>
                            <div class="pokedex-popup-actions" id="pokedex-popup-actions">
                                <button type="button" class="pokedex-popup-btn pokedex-popup-btn-cancel" id="pokedex-popup-cancel" style="display: none;">Annulla</button>
                                <button type="button" class="pokedex-popup-btn pokedex-popup-btn-confirm" id="pokedex-popup-ok">OK</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/pokemon/assets/js/user-menu.js?v=6"></script>

    <!-- Scheda Personale Pokémon Logic -->
    <script>
    (function() {
        const apiBase = '<?php echo $linkPrefix ?? "?url="; ?>';
        const sheetCache = {};

        function typeSlug(t) {
            return String(t || 'normale').toLowerCase().trim();
        }

        function statColor(val) {
            if (val >= 110) return '#10b981';
            if (val >= 80)  return '#22c55e';
            if (val >= 55)  return '#f59e0b';
            return '#ef4444';
        }

        function statBarRow(label, val) {
            const pct = Math.min(100, Math.round((val / 180) * 100));
            return `
                <div class="poke-sheet-stat-row">
                    <span class="poke-sheet-stat-name">${label}</span>
                    <span class="poke-sheet-stat-num">${val}</span>
                    <div class="poke-sheet-stat-track">
                        <div class="poke-sheet-stat-fill" style="width: ${pct}%; background: ${statColor(val)};"></div>
                    </div>
                </div>
            `;
        }

        window.openPokemonSheet = async function(idOrName) {
            const modal = document.getElementById('pokemon-sheet-modal');
            const body = document.getElementById('poke-sheet-body');
            if (!modal || !body) return;

            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            body.innerHTML = '<div class="poke-sheet-loading">Caricamento scheda dal Pokédex Mondiale...</div>';

            try {
                let p = sheetCache[idOrName];
                if (!p) {
                    const param = isNaN(Number(idOrName)) ? ('name=' + encodeURIComponent(idOrName)) : ('id=' + encodeURIComponent(idOrName));
                    const res = await fetch(apiBase + 'api/pokemon/detail&' + param);
                    p = await res.json();
                    if (p && p.id) sheetCache[idOrName] = p;
                }

                if (!p || !p.id) {
                    body.innerHTML = '<div class="poke-sheet-loading">Scheda Pokémon non disponibile.</div>';
                    return;
                }

                const t1 = p.tipo_primario || 'Normale';
                const t2 = p.tipo_secondario || '';
                const gif = p.gif || `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/${p.id}.gif`;
                const art = p.artwork || `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/${p.id}.png`;
                const total = p.total_stats || ((p.hp||0)+(p.attacco||0)+(p.difesa||0)+(p.sp_attacco||0)+(p.sp_difesa||0)+(p.velocita||0));
                const abilitiesHtml = (p.abilities && p.abilities.length)
                    ? p.abilities.map(a => `<span class="poke-sheet-chip">${a}</span>`).join('')
                    : '<span class="poke-sheet-chip">Standard</span>';
                const strengthsHtml = (p.strengths && p.strengths.length)
                    ? p.strengths.map(s => `<span class="poke-type-pill t-${typeSlug(s)}">${s}</span>`).join('')
                    : '<span class="poke-sheet-muted">Bilanciato</span>';
                const weaknessesHtml = (p.weaknesses && p.weaknesses.length)
                    ? p.weaknesses.map(w => `<span class="poke-type-pill t-${typeSlug(w)}">${w}</span>`).join('')
                    : '<span class="poke-sheet-muted">Nessuna particolare</span>';

                body.innerHTML = `
                    <div class="poke-sheet-hero type-${typeSlug(t1)}">
                        <div class="poke-sheet-hero-top">
                            <div>
                                <div class="poke-sheet-dex-num">Pokédex Nazionale N. ${String(p.id).padStart(3, '0')}</div>
                                <h3 id="poke-sheet-title" class="poke-sheet-name">${p.nome}</h3>
                                <div class="poke-type-row" style="margin-top: 6px;">
                                    <span class="poke-type-pill t-${typeSlug(t1)}">${t1}</span>
                                    ${t2 ? `<span class="poke-type-pill t-${typeSlug(t2)}">${t2}</span>` : ''}
                                </div>
                            </div>
                            <div class="poke-sheet-bst">
                                <span class="poke-sheet-bst-label">TOTALE</span>
                                <span class="poke-sheet-bst-val">${total}</span>
                            </div>
                        </div>
                        <div class="poke-sheet-sprite-wrap">
                            <img src="${gif}" onerror="this.onerror=null;this.src='${art}';" alt="${p.nome}" class="poke-sheet-sprite">
                        </div>
                    </div>

                    <div class="poke-sheet-content">
                        <div class="poke-sheet-bio-grid">
                            <div class="poke-sheet-bio-item">
                                <span class="poke-sheet-bio-label">Altezza</span>
                                <strong>${p.height_m || '—'}</strong>
                            </div>
                            <div class="poke-sheet-bio-item">
                                <span class="poke-sheet-bio-label">Peso</span>
                                <strong>${p.weight_kg || '—'}</strong>
                            </div>
                            <div class="poke-sheet-bio-item">
                                <span class="poke-sheet-bio-label">Exp Base</span>
                                <strong>${p.base_experience || '—'}</strong>
                            </div>
                        </div>

                        <div class="poke-sheet-section">
                            <h4 class="poke-sheet-section-title">📊 Statistiche Base</h4>
                            ${statBarRow('HP', p.hp)}
                            ${statBarRow('ATK', p.attacco)}
                            ${statBarRow('DEF', p.difesa)}
                            ${statBarRow('SP.ATK', p.sp_attacco)}
                            ${statBarRow('SP.DEF', p.sp_difesa)}
                            ${statBarRow('SPD', p.velocita)}
                        </div>

                        <div class="poke-sheet-section">
                            <h4 class="poke-sheet-section-title">✨ Abilità</h4>
                            <div class="poke-sheet-chips">${abilitiesHtml}</div>
                        </div>

                        ${p.physical_move && p.special_move ? `
                        <div class="poke-sheet-section">
                            <h4 class="poke-sheet-section-title">⚔️ Mosse in Arena</h4>
                            <div class="poke-sheet-moves-grid">
                                <div class="poke-sheet-move-card">
                                    <img src="${p.physical_move.gif}" alt="${p.physical_move.name}">
                                    <div>
                                        <span class="poke-sheet-move-cat">Fisica</span>
                                        <strong>${p.physical_move.name}</strong>
                                    </div>
                                </div>
                                <div class="poke-sheet-move-card">
                                    <img src="${p.special_move.gif}" alt="${p.special_move.name}">
                                    <div>
                                        <span class="poke-sheet-move-cat special">Speciale</span>
                                        <strong>${p.special_move.name}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>` : ''}

                        <div class="poke-sheet-section poke-sheet-matchups">
                            <div>
                                <h4 class="poke-sheet-section-title">💪 Forte contro</h4>
                                <div class="poke-type-row">${strengthsHtml}</div>
                            </div>
                            <div>
                                <h4 class="poke-sheet-section-title">🛡️ Debole contro</h4>
                                <div class="poke-type-row">${weaknessesHtml}</div>
                            </div>
                        </div>
                    </div>
                `;
            } catch (err) {
                console.error('Errore scheda Pokémon:', err);
                body.innerHTML = '<div class="poke-sheet-loading">Impossibile caricare la scheda Pokémon.</div>';
            }
        };

        window.closePokemonSheet = function() {
            const modal = document.getElementById('pokemon-sheet-modal');
            if (modal) modal.style.display = 'none';
            document.body.style.overflow = '';
        };

        document.addEventListener('click', function(e) {
            const modal = document.getElementById('pokemon-sheet-modal');
            if (modal && e.target === modal) {
                window.closePokemonSheet();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                window.closePokemonSheet();
                if (typeof window.closePokedexPopup === 'function') window.closePokedexPopup();
            }
        });

        // Popup Universale Pokédex (sempre dentro .pokedex-screen)
        let popupConfirmCallback = null;

        window.closePokedexPopup = function() {
            const modal = document.getElementById('pokedex-popup-modal');
            if (modal) modal.style.display = 'none';
            popupConfirmCallback = null;
        };

        window.pokedexAlert = function(title, message) {
            const modal = document.getElementById('pokedex-popup-modal');
            if (!modal) { alert(message); return; }
            document.getElementById('pokedex-popup-title').textContent = title || 'Avviso';
            document.getElementById('pokedex-popup-message').textContent = message || '';
            const cancelBtn = document.getElementById('pokedex-popup-cancel');
            const okBtn = document.getElementById('pokedex-popup-ok');
            cancelBtn.style.display = 'none';
            okBtn.textContent = 'OK';
            okBtn.className = 'pokedex-popup-btn pokedex-popup-btn-confirm';
            popupConfirmCallback = null;
            modal.style.display = 'flex';
        };

        window.pokedexConfirm = function(title, message, onConfirm, confirmLabel, isDanger) {
            const modal = document.getElementById('pokedex-popup-modal');
            if (!modal) {
                if (confirm(message) && typeof onConfirm === 'function') onConfirm();
                return;
            }
            document.getElementById('pokedex-popup-title').textContent = title || 'Conferma';
            document.getElementById('pokedex-popup-message').textContent = message || '';
            const cancelBtn = document.getElementById('pokedex-popup-cancel');
            const okBtn = document.getElementById('pokedex-popup-ok');
            cancelBtn.style.display = 'inline-flex';
            okBtn.textContent = confirmLabel || 'Conferma';
            okBtn.className = 'pokedex-popup-btn ' + (isDanger ? 'pokedex-popup-btn-danger' : 'pokedex-popup-btn-confirm');
            popupConfirmCallback = typeof onConfirm === 'function' ? onConfirm : null;
            modal.style.display = 'flex';
        };

        const popupModal = document.getElementById('pokedex-popup-modal');
        const popupCancel = document.getElementById('pokedex-popup-cancel');
        const popupOk = document.getElementById('pokedex-popup-ok');
        if (popupCancel) popupCancel.addEventListener('click', window.closePokedexPopup);
        if (popupOk) {
            popupOk.addEventListener('click', function() {
                const cb = popupConfirmCallback;
                window.closePokedexPopup();
                if (typeof cb === 'function') cb();
            });
        }
        if (popupModal) {
            popupModal.addEventListener('click', function(e) {
                if (e.target === popupModal) window.closePokedexPopup();
            });
        }
    })();
    </script>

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

        if (!isStandalone && !isDismissed && banner) {
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredPrompt = e;
                banner.style.display = 'flex';
            });

            setTimeout(() => {
                if (!isStandalone && !isDismissed && banner) {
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
                        window.pokedexAlert(
                            '📲 Installa PokéChallenge',
                            "• Desktop Chrome / Edge (Windows, Surface Pro 9, macOS): clicca l'icona di installazione nella barra degli indirizzi oppure menu ⋮ → Salva e condividi → Installa pagina come app.\n\n• Android / Chrome: tocca ⋮ in alto a destra → 'Installa app'.\n\n• iPhone / Safari: tocca Condividi → 'Aggiungi alla schermata Home'."
                        );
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
    <script>
    (function() {
        const screen = document.querySelector('.pokedex-screen');
        const main = document.querySelector('.studio-main');
        const topBar = document.querySelector('.studio-topbar');
        const bottomBar = document.querySelector('.mobile-app-bottom-bar');
        if (!screen) return;
        const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let rafId = null;
        let lastScrollTop = 0;

        function syncTopBarHeight() {
            if (topBar && topBar.offsetHeight > 0) {
                screen.style.setProperty('--topbar-h', topBar.offsetHeight + 'px');
            }
        }

        function setBarsHidden(hidden) {
            if (bottomBar) bottomBar.classList.toggle('is-hidden-on-scroll', hidden);
            if (topBar) {
                const menuOpen = !!topBar.querySelector('.user-menu.open');
                topBar.classList.toggle('is-hidden-on-scroll', hidden && !menuOpen);
            }
        }

        function updateOnScroll() {
            rafId = null;
            const mainMax = main ? Math.max(0, main.scrollHeight - main.clientHeight) : 0;
            const winMax = Math.max(0, (document.documentElement.scrollHeight || 0) - window.innerHeight);
            const useMain = mainMax >= winMax && mainMax > 20;
            const rawScrollTop = useMain ? main.scrollTop : (window.scrollY || document.documentElement.scrollTop || 0);
            const maxScroll = useMain ? mainMax : winMax;
            const scrollTop = Math.max(0, Math.min(rawScrollTop, maxScroll));

            screen.classList.toggle('is-scrolled', scrollTop > 4);

            // Auto-hide top bar (verso l'alto) e bottom bar (verso il basso) quando si scorre il contenuto
            const delta = scrollTop - lastScrollTop;
            if (maxScroll <= 20 || scrollTop <= 24) {
                setBarsHidden(false);
            } else if (delta > 8 && scrollTop > 36) {
                setBarsHidden(true);
            } else if (delta < -6) {
                setBarsHidden(false);
            }
            lastScrollTop = scrollTop;

            if (reducedMotion || maxScroll <= 20) {
                screen.style.setProperty('--bg-parallax-y', '0px');
                return;
            }
            const isMobile = window.innerWidth <= 1024;
            const maxShift = isMobile ? 72 : 52;
            const offset = -Math.min(maxShift, scrollTop * 0.24);
            screen.style.setProperty('--bg-parallax-y', offset.toFixed(1) + 'px');
        }

        function scheduleUpdate() {
            if (!rafId) rafId = requestAnimationFrame(updateOnScroll);
        }

        syncTopBarHeight();
        if (main) main.addEventListener('scroll', scheduleUpdate, { passive: true });
        window.addEventListener('scroll', scheduleUpdate, { passive: true });
        window.addEventListener('resize', () => { syncTopBarHeight(); scheduleUpdate(); }, { passive: true });
        updateOnScroll();

        // Live unread badge polling per PokéMail interna
        const mailBadge = document.getElementById('nav-mail-badge');
        if (mailBadge) {
            const mailApiUrl = '<?php echo $linkPrefix ?? "?url="; ?>api/mail/unread';
            setInterval(async () => {
                try {
                    const res = await fetch(mailApiUrl);
                    const data = await res.json();
                    const count = Number((data && data.unread) || 0);
                    mailBadge.textContent = String(count);
                    mailBadge.style.display = count > 0 ? 'inline-flex' : 'none';
                } catch (e) {}
            }, 8000);
        }
    })();
    </script>
    <?php if (!empty($pageScript)) { echo $pageScript; } ?>
</body>
</html>
