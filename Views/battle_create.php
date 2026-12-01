<?php $title = 'Nuova Battaglia Pokémon - Challenge App'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
        <div class="challenge-form">
            <h2>⚔️ Nuova Battaglia Pokémon</h2>
            <p style="font-size: 13px; color: #64748b; margin-top: -6px; margin-bottom: 16px;">
                Database Mondiale Pokédex (1.025 Pokémon · Gen 1–9 con GIF animate e statistiche reali)
            </p>

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger" style="margin-bottom: 14px;">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo $linkPrefix ?? '?url='; ?>battle/store" class="form" id="battleCreateForm">
                <input type="hidden" name="challenger_id" value="<?php echo (int) $user['id']; ?>">

                <div class="form-group">
                    <label for="challenged_id">Chi vuoi sfidare?</label>
                    <select id="challenged_id" name="challenged_id" required class="form-control">
                        <option value="">Seleziona un avversario</option>
                        <?php foreach ($opponents as $opponent): ?>
                            <option value="<?php echo (int) $opponent['id']; ?>">
                                <?php echo htmlspecialchars(trim(($opponent['name'] ?? '') . ' ' . ($opponent['cognome'] ?? ''))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="pokemon_search_battle">🔴 Scegli il tuo Pokémon (Pokédex Mondiale)</label>
                    <input type="text" id="pokemon_search_battle" placeholder="Es. Charizard, Rayquaza, Greninja, Mewtwo, Pikachu..." class="form-control" autocomplete="off" style="margin-bottom: 8px;">
                    <div id="pokemon_list_battle" class="poke-search-dropdown" style="display: none;"></div>
                    <input type="hidden" id="pokemon_challenger_id" name="pokemon_challenger_id" required>
                    <div id="preview_challenger" class="poke-preview-card poke-preview-p1" style="display: none;"></div>
                </div>

                <div class="form-group">
                    <label for="pokemon_search_opponent">🔵 Pokémon Avversario <span style="font-weight: 400; color: #64748b;">(opzionale — lascia vuoto per casuale)</span></label>
                    <input type="text" id="pokemon_search_opponent" placeholder="Es. Blastoise, Lucario, Garchomp, Gengar..." class="form-control" autocomplete="off" style="margin-bottom: 8px;">
                    <div id="pokemon_list_opponent" class="poke-search-dropdown" style="display: none;"></div>
                    <input type="hidden" id="pokemon_challenged_id" name="pokemon_challenged_id">
                    <div id="preview_opponent" class="poke-preview-card poke-preview-p2" style="display: none;"></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">⚔️ Inizia Battaglia</button>
                    <a href="<?php echo $homeUrl ?? './?url=dashboard'; ?>" class="btn btn-secondary">Annulla</a>
                </div>
            </form>
        </div>

        <script>
        const apiPrefix = '<?php echo $linkPrefix ?? "?url="; ?>';
        let worldPokemons = [];
        const detailCache = {};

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
                    .filter(p => p.name.toLowerCase().includes(q) || String(p.id) === q)
                    .slice(0, 20);

                if (filtered.length === 0) {
                    listEl.innerHTML = '<div style="padding: 10px; color: #64748b; font-size: 13px;">Nessun Pokémon trovato nel database mondiale</div>';
                    listEl.style.display = 'block';
                    return;
                }

                listEl.innerHTML = filtered.map(p => `
                    <div class="poke-search-row" data-id="${p.id}" data-name="${p.name.replace(/"/g, '&quot;')}">
                        <img src="${p.gif}" onerror="this.onerror=null;this.src='${p.fallback}';" alt="${p.name}" class="poke-search-gif">
                        <div>
                            <strong>#${p.id} ${p.name}</strong>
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
                        <img src="${gif}" onerror="this.onerror=null;this.src='${fallback}';" alt="${name}" style="width: 68px; height: 68px; object-fit: contain;">
                        <div>
                            <strong>✓ #${id} ${name}</strong>
                            <div style="font-size: 12px; color: #64748b;">Caricamento statistiche dal Pokédex Mondiale...</div>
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
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <img src="${detail.gif || gif}" onerror="this.onerror=null;this.src='${detail.artwork || fallback}';" alt="${detail.nome}" style="width: 72px; height: 72px; object-fit: contain;">
                                <div>
                                    <strong>✓ #${detail.id} ${detail.nome}</strong> — <em>${tipo}</em><br>
                                    <span style="font-size: 12px;">
                                        HP: <strong>${detail.hp}</strong> ·
                                        ATK: <strong>${detail.attacco}</strong> ·
                                        DEF: <strong>${detail.difesa}</strong> ·
                                        SP.ATK: <strong>${detail.sp_attacco}</strong> ·
                                        SPD: <strong>${detail.velocita}</strong>
                                    </span>
                                </div>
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
            if (!document.getElementById('pokemon_challenger_id').value) {
                e.preventDefault();
                alert('Scrivi e seleziona il tuo Pokémon dal Pokédex Mondiale prima di iniziare la battaglia!');
            }
        });

        window.addEventListener('load', loadWorldPokedex);
        </script>

<?php require __DIR__ . '/layouts/footer.php'; ?>

