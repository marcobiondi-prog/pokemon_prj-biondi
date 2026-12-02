<?php $title = 'Crea Challenge - Challenge App'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
        <div class="challenge-form">
            <div class="dex-topbar">
                <div class="dex-tab dex-tab-user">
                    <?php include __DIR__ . '/layouts/account-tab.php'; ?>
                </div>
            </div>

            <h2>Crea una Nuova Challenge</h2>

            <form method="POST" action="?url=challenges/store" class="form">
                <div class="form-group">
                    <label for="title">Titolo</label>
                    <input type="text" id="title" name="title" required class="form-control" placeholder="Es. Chi è il più veloce?">
                </div>

                <div class="form-group">
                    <label for="description">Descrizione</label>
                    <textarea id="description" name="description" required class="form-control" rows="6" placeholder="Descrivi la tua challenge..."></textarea>
                </div>

                <div class="form-group">
                    <label for="pokemon_search_challenger">🔴 Scegli il tuo Pokémon</label>
                    <input type="text" id="pokemon_search_challenger" placeholder="Scrivi il nome di un pokémon..." class="form-control" autocomplete="off" style="margin-bottom: 8px;">
                    <div id="pokemon_list_challenger" style="display: none; max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 8px; background: #fff;"></div>
                    <input type="hidden" id="pokemon_challenger" name="pokemon_challenger_id">
                    <div id="pokemon_selected_challenger" style="margin-top: 8px; padding: 8px; background: #ffe0e0; border-radius: 4px; display: none;"></div>
                </div>

                <div class="form-group">
                    <label for="guest_email">📧 Invita Guest via Email (riceverà la mail con pulsanti Accetta / Rispondi)</label>
                    <input type="email" id="guest_email" name="guest_email" list="ch-contacts-list" class="form-control" placeholder="es. amico@gmail.com">
                    <datalist id="ch-contacts-list">
                        <?php foreach (($contacts ?? []) as $c): ?>
                            <option value="<?php echo htmlspecialchars($c['email']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </datalist>
                    <?php if (!empty($contacts)): ?>
                        <div class="pokemail-contact-chips" style="margin-top: 6px;">
                            <span class="pokemail-chips-label">Invita rapido:</span>
                            <?php foreach (array_slice($contacts, 0, 5) as $c): ?>
                                <button type="button" class="pokemail-contact-chip"
                                        onclick="document.getElementById('guest_email').value='<?php echo htmlspecialchars($c['email'], ENT_QUOTES); ?>'">
                                    🎮 <?php echo htmlspecialchars($c['name']); ?> <small>(<?php echo htmlspecialchars($c['email']); ?>)</small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="challenged_id">Oppure seleziona un utente locale <span style="font-weight:400;color:#64748b;">(opzionale se inserisci l'email)</span></label>
                    <select id="challenged_id" name="challenged_id" class="form-control">
                        <option value="">Seleziona un avversario</option>
                        <?php foreach ($opponents as $opponent): ?>
                            <option value="<?php echo (int) $opponent['id']; ?>">
                                <?php echo htmlspecialchars(trim(($opponent['name'] ?? '') . ' ' . ($opponent['cognome'] ?? ''))); ?>
                                <?php if (!empty($opponent['email'])): ?> (<?php echo htmlspecialchars($opponent['email']); ?>)<?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Crea Challenge</button>
                    <a href="<?php echo $homeUrl ?? './?url=dashboard'; ?>" class="btn btn-secondary">Annulla</a>
                </div>
            </form>
        </div>

        <script>
        let pokemonCache = [];

        // Carica l'intero Pokédex Mondiale (1.025 Pokémon) in background
        async function loadPokemonList() {
            try {
                const response = await fetch('<?php echo $linkPrefix ?? "?url="; ?>api/pokemon/list&limit=1025');
                const data = await response.json();
                pokemonCache = data.pokemons || [];
            } catch (error) {
                console.error('Errore nel caricamento dei pokemon:', error);
            }
        }

        // Mostra i Pokémon con GIF animata quando l'utente scrive un nome o numero
        function displayPokemonList() {
            const searchInput = document.getElementById('pokemon_search_challenger');
            const container = document.getElementById('pokemon_list_challenger');
            const searchText = searchInput.value.trim().toLowerCase();

            if (!searchText) {
                container.innerHTML = '';
                container.style.display = 'none';
                return;
            }

            const filtered = pokemonCache
                .filter(p => p.name.toLowerCase().includes(searchText) || String(p.id) === searchText)
                .slice(0, 20);

            if (filtered.length === 0) {
                container.innerHTML = '<div style="padding: 8px; color: #666; font-size: 13px;">Nessun pokémon trovato nel database mondiale</div>';
                container.style.display = 'block';
                return;
            }

            container.innerHTML = filtered.map(pokemon => {
                const gif = pokemon.gif || pokemon.image;
                const fb = pokemon.fallback || pokemon.image;
                return `
                    <div class="poke-search-row" onclick="selectPokemon(${pokemon.id}, '${pokemon.name.replace(/'/g, "\\'")}', '${gif}', '${fb}')">
                        <img src="${gif}" onerror="this.onerror=null;this.src='${fb}';" alt="${pokemon.name}" class="poke-search-gif">
                        <span><strong>${pokemon.name}</strong></span>
                    </div>
                `;
            }).join('');
            container.style.display = 'block';
        }

        function selectPokemon(id, name, gif, fallback) {
            document.getElementById('pokemon_challenger').value = id;
            document.getElementById('pokemon_search_challenger').value = name;

            const selectedDiv = document.getElementById('pokemon_selected_challenger');
            selectedDiv.innerHTML = `
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <img src="${gif}" onerror="this.onerror=null;this.src='${fallback}';" alt="${name}" style="width: 64px; height: 64px; object-fit: contain; cursor: pointer;" onclick="openPokemonSheet(${id})">
                    <div style="flex: 1;">
                        <strong>✓ ${name}</strong>
                        <div style="font-size: 12px; color: #64748b;">Pronto per la sfida!</div>
                    </div>
                    <button type="button" class="dex-action-btn" onclick="openPokemonSheet(${id})">📋 Scheda</button>
                </div>
            `;
            selectedDiv.style.display = 'block';
            document.getElementById('pokemon_list_challenger').style.display = 'none';
        }

        document.getElementById('pokemon_search_challenger').addEventListener('input', function() {
            if (!this.value.trim()) {
                document.getElementById('pokemon_challenger').value = '';
                document.getElementById('pokemon_selected_challenger').style.display = 'none';
            }
            displayPokemonList();
        });

        window.addEventListener('load', loadPokemonList);
        </script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
