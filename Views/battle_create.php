<?php $title = 'Nuova Battaglia Pokémon - PokéChallenge'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
        <div class="challenge-form">
            <h2>⚔️ Nuova Battaglia Pokémon</h2>
            <p style="font-size: 13px; color: #64748b; margin-top: -6px; margin-bottom: 16px;">
                Scegli qualsiasi Pokémon dal Database Mondiale (1.025 Pokémon) e combatti contro la CPU o invita un avversario via email!
            </p>

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger" style="margin-bottom: 14px;">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo $linkPrefix ?? '?url='; ?>battle/store" class="form" id="battleCreateForm">
                <input type="hidden" name="challenger_id" value="<?php echo (int) $user['id']; ?>">
                <input type="hidden" id="battle_mode" name="mode" value="cpu">

                <!-- Selettore Modalità: CPU vs Invito Remoto Email -->
                <div class="form-group">
                    <label>Modalità di Scontro</label>
                    <div class="battle-mode-switcher" role="tablist">
                        <button type="button" id="mode-btn-cpu" class="battle-mode-btn is-active" onclick="setBattleMode('cpu')">
                            <span class="battle-mode-icon">🤖</span>
                            <span class="battle-mode-text">
                                <strong>Contro la CPU</strong>
                                <small>Lotta immediata contro l'AI</small>
                            </span>
                        </button>
                        <button type="button" id="mode-btn-remote" class="battle-mode-btn" onclick="setBattleMode('remote')">
                            <span class="battle-mode-icon">👑</span>
                            <span class="battle-mode-text">
                                <strong>Admin vs Guest (PokéMail)</strong>
                                <small>Invito interno · Nessun client esterno</small>
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Sezione CPU -->
                <div id="cpu-options-section">
                    <div class="form-group">
                        <label for="cpu_difficulty">Difficoltà CPU</label>
                        <select id="cpu_difficulty" name="difficulty" class="form-control">
                            <option value="normal">🤖 CPU Normale — Strategia equilibrata</option>
                            <option value="expert">🔥 CPU Esperto — Usa mosse speciali con astuzia</option>
                        </select>
                    </div>
                </div>

                <!-- Sezione Invito Remoto via PokéMail Interna (Admin -> Guest) -->
                <div id="remote-options-section" style="display: none;">
                    <div class="admin-role-callout">
                        <strong>👑 Ruolo Admin (Host):</strong> creando questa battaglia sei l'<strong>Admin</strong> della stanza sul server. L'invito verrà inviato direttamente nella <strong>PokéMail interna</strong> del Guest senza aprire app esterne.
                    </div>
                    <div class="form-group">
                        <label for="opponent_email">📧 Email del Guest da invitare</label>
                        <input type="email" id="opponent_email" name="opponent_email" list="guest-contacts-list" placeholder="es. test@test.com" class="form-control">
                        <datalist id="guest-contacts-list">
                            <?php foreach (($contacts ?? []) as $c): ?>
                                <option value="<?php echo htmlspecialchars($c['email']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </datalist>
                        <?php if (!empty($contacts)): ?>
                            <div class="pokemail-contact-chips" style="margin-top: 8px;">
                                <span class="pokemail-chips-label">Invita rapido:</span>
                                <?php foreach (array_slice($contacts, 0, 5) as $c): ?>
                                    <button type="button" class="pokemail-contact-chip"
                                            onclick="document.getElementById('opponent_email').value='<?php echo htmlspecialchars($c['email'], ENT_QUOTES); ?>'">
                                        🎮 <?php echo htmlspecialchars($c['name']); ?> <small>(<?php echo htmlspecialchars($c['email']); ?>)</small>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="invite_message">✍️ Messaggio email per il Guest <span style="font-weight:400; color:#64748b;">(opzionale)</span></label>
                        <textarea id="invite_message" name="invite_message" rows="2" class="form-control" placeholder="Es. Ti sfido nell'Arena Pokédex! Accetta dalla tua PokéMail..."></textarea>
                    </div>
                </div>

                <!-- Scelta Tuo Pokémon (senza #) -->
                <div class="form-group">
                    <label for="pokemon_search_battle">🔴 Scegli il tuo Pokémon</label>
                    <input type="text" id="pokemon_search_battle" placeholder="Scrivi il nome (es. Charizard, Rayquaza, Greninja, Pikachu...)" class="form-control" autocomplete="off" style="margin-bottom: 8px;">
                    <div id="pokemon_list_battle" class="poke-search-dropdown" style="display: none;"></div>
                    <input type="hidden" id="pokemon_challenger_id" name="pokemon_challenger_id" required>
                    <div id="preview_challenger" class="poke-preview-card poke-preview-p1" style="display: none;"></div>
                </div>

                <!-- Scelta Pokémon Avversario (solo CPU — opzionale) -->
                <div class="form-group" id="opponent-pokemon-group">
                    <label for="pokemon_search_opponent">🔵 Pokémon della CPU <span style="font-weight: 400; color: #64748b;">(opzionale — vuoto = casuale)</span></label>
                    <input type="text" id="pokemon_search_opponent" placeholder="Es. Blastoise, Mewtwo, Garchomp, Gengar..." class="form-control" autocomplete="off" style="margin-bottom: 8px;">
                    <div id="pokemon_list_opponent" class="poke-search-dropdown" style="display: none;"></div>
                    <input type="hidden" id="pokemon_challenged_id" name="pokemon_challenged_id">
                    <div id="preview_opponent" class="poke-preview-card poke-preview-p2" style="display: none;"></div>
                </div>

                <div class="form-actions">
                    <button type="submit" id="battleSubmitBtn" class="btn btn-primary">⚔️ Inizia Scontro vs CPU</button>
                    <a href="<?php echo $homeUrl ?? './?url=dashboard'; ?>" class="btn btn-secondary">Annulla</a>
                </div>
            </form>
        </div>

        <script>
        const apiPrefix = '<?php echo $linkPrefix ?? "?url="; ?>';
        let worldPokemons = [];
        const detailCache = {};

        function setBattleMode(mode) {
            document.getElementById('battle_mode').value = mode;
            const btnCpu = document.getElementById('mode-btn-cpu');
            const btnRemote = document.getElementById('mode-btn-remote');
            const cpuSec = document.getElementById('cpu-options-section');
            const remSec = document.getElementById('remote-options-section');
            const oppPokeGroup = document.getElementById('opponent-pokemon-group');
            const emailInput = document.getElementById('opponent_email');
            const submitBtn = document.getElementById('battleSubmitBtn');

            if (mode === 'remote') {
                btnCpu.classList.remove('is-active');
                btnRemote.classList.add('is-active');
                cpuSec.style.display = 'none';
                remSec.style.display = 'block';
                oppPokeGroup.style.display = 'none';
                emailInput.required = true;
                submitBtn.textContent = '👑 Crea come Admin e Invia PokéMail';
            } else {
                btnRemote.classList.remove('is-active');
                btnCpu.classList.add('is-active');
                cpuSec.style.display = 'block';
                remSec.style.display = 'none';
                oppPokeGroup.style.display = 'block';
                emailInput.required = false;
                submitBtn.textContent = '⚔️ Inizia Scontro vs CPU';
            }
        }

        async function loadWorldPokedex() {
            try {
                const res = await fetch(apiPrefix + 'api/pokemon/list&limit=1025');
                const data = await res.json();
                worldPokemons = data.pokemons || [];
            } catch (e) {
                console.error('Errore caricamento Pokédex Mondiale:', e);
            }
        }

        function setupPokemonPicker(inputId, listId, hiddenId, previewId) {
            const input = document.getElementById(inputId);
            const listEl = document.getElementById(listId);
            const hiddenEl = document.getElementById(hiddenId);
            const previewEl = document.getElementById(previewId);

            function renderMatches() {
                const q = input.value.trim().toLowerCase();
                if (!q) {
                    listEl.innerHTML = '';
                    listEl.style.display = 'none';
                    return;
                }

                const filtered = worldPokemons
                    .filter(p => p.name.toLowerCase().includes(q))
                    .slice(0, 20);

                if (filtered.length === 0) {
                    listEl.innerHTML = '<div style="padding: 10px; color: #64748b; font-size: 13px;">Nessun Pokémon trovato</div>';
                    listEl.style.display = 'block';
                    return;
                }

                listEl.innerHTML = filtered.map(p => `
                    <div class="poke-search-row" data-id="${p.id}" data-name="${p.name.replace(/"/g, '&quot;')}">
                        <img src="${p.gif}" onerror="this.onerror=null;this.src='${p.fallback}';" alt="${p.name}" class="poke-search-gif">
                        <div style="flex: 1;">
                            <strong>${p.name}</strong>
                        </div>
                    </div>
                `).join('');
                listEl.style.display = 'block';

                listEl.querySelectorAll('.poke-search-row').forEach(row => {
                    row.addEventListener('click', () => selectPokemon(Number(row.dataset.id), row.dataset.name));
                });
            }

            async function selectPokemon(id, name) {
                hiddenEl.value = id;
                input.value = name;
                listEl.style.display = 'none';

                const gif = `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/${id}.gif`;
                const fallback = `https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/${id}.png`;

                previewEl.innerHTML = `
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <img src="${gif}" onerror="this.onerror=null;this.src='${fallback}';" alt="${name}" style="width: 68px; height: 68px; object-fit: contain; cursor: pointer;" onclick="openPokemonSheet(${id})">
                        <div style="flex: 1;">
                            <strong>✓ ${name}</strong>
                            <div style="font-size: 12px; color: #64748b;">Caricamento scheda...</div>
                        </div>
                    </div>
                `;
                previewEl.style.display = 'block';

                try {
                    let detail = detailCache[id];
                    if (!detail) {
                        const res = await fetch(apiPrefix + 'api/pokemon/detail&id=' + id);
                        detail = await res.json();
                        detailCache[id] = detail;
                    }
                    if (detail && detail.id) {
                        const tipo = detail.tipo_primario + (detail.tipo_secondario ? ' / ' + detail.tipo_secondario : '');
                        previewEl.innerHTML = `
                            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                                <img src="${detail.gif || gif}" onerror="this.onerror=null;this.src='${detail.artwork || fallback}';" alt="${detail.nome}" style="width: 72px; height: 72px; object-fit: contain; cursor: pointer;" onclick="openPokemonSheet(${detail.id})">
                                <div style="flex: 1; min-width: 150px;">
                                    <strong>✓ ${detail.nome}</strong> — <em>${tipo}</em><br>
                                    <span style="font-size: 12px;">
                                        HP: <strong>${detail.hp}</strong> ·
                                        ATK: <strong>${detail.attacco}</strong> ·
                                        DEF: <strong>${detail.difesa}</strong> ·
                                        SP.ATK: <strong>${detail.sp_attacco}</strong> ·
                                        SPD: <strong>${detail.velocita}</strong>
                                    </span>
                                </div>
                                <button type="button" class="dex-action-btn" onclick="openPokemonSheet(${detail.id})">📋 Scheda</button>
                            </div>
                        `;
                    }
                } catch (err) {
                    console.warn('Dettaglio Pokémon non caricato:', err);
                }
            }

            input.addEventListener('input', function () {
                if (!this.value.trim()) {
                    hiddenEl.value = '';
                    previewEl.style.display = 'none';
                }
                renderMatches();
            });
        }

        setupPokemonPicker('pokemon_search_battle', 'pokemon_list_battle', 'pokemon_challenger_id', 'preview_challenger');
        setupPokemonPicker('pokemon_search_opponent', 'pokemon_list_opponent', 'pokemon_challenged_id', 'preview_opponent');

        document.getElementById('battleCreateForm').addEventListener('submit', function (e) {
            const p1Hidden = document.getElementById('pokemon_challenger_id');
            const p1Input = document.getElementById('pokemon_search_battle');
            const p2Hidden = document.getElementById('pokemon_challenged_id');
            const p2Input = document.getElementById('pokemon_search_opponent');

            // Auto-risolve il nome digitato se l'utente preme subito "Inizia Scontro" senza cliccare il dropdown
            if (!p1Hidden.value && p1Input.value.trim()) {
                const q = p1Input.value.trim().toLowerCase();
                const exact = worldPokemons.find(p => p.name.toLowerCase() === q)
                           || worldPokemons.find(p => p.name.toLowerCase().includes(q));
                if (exact) p1Hidden.value = exact.id;
            }
            if (!p2Hidden.value && p2Input && p2Input.value.trim()) {
                const q2 = p2Input.value.trim().toLowerCase();
                const exact2 = worldPokemons.find(p => p.name.toLowerCase() === q2)
                            || worldPokemons.find(p => p.name.toLowerCase().includes(q2));
                if (exact2) p2Hidden.value = exact2.id;
            }

            if (!p1Hidden.value) {
                e.preventDefault();
                alert('Scrivi e seleziona il tuo Pokémon prima di iniziare!');
                return;
            }
            if (document.getElementById('battle_mode').value === 'remote') {
                const email = document.getElementById('opponent_email').value.trim();
                if (!email || !email.includes('@')) {
                    e.preventDefault();
                    alert('Inserisci un indirizzo email valido per invitare il tuo avversario!');
                    return;
                }
            }
            const btn = document.getElementById('battleSubmitBtn');
            if (btn) {
                btn.disabled = true;
                btn.textContent = '⏳ Avvio scontro...';
            }
        });

        window.addEventListener('load', loadWorldPokedex);
        </script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
