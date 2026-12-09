<?php echo $this->extend('layout'); ?>
<?php echo $this->section('content'); ?>

<div class="actions-container">
    <a href="<?php echo esc($redirect_url); ?>" onclick="return retourAuxCartes(event, this.href);"
        class="btn btn-cancel">Retour aux cartes</a>
</div>

<div class="form-container card">
    <h2 class="header-title"><?php echo isset($item) ? '📝 Modifier la carte' : '+ Ajouter une carte'; ?></h2>

    <form action="<?php echo base_url('s'); ?>" method="POST">
        <!-- Sauvegarde de l'URL précédente pour rediriger l'utilisateur au bon endroit -->
        <input type="hidden" name="redirect_url" value="<?php echo esc($redirect_url); ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo isset($item) ? esc($item->id) : ''; ?>">
        <input type="hidden" id="media_suggestion_selected" name="media_suggestion_selected" value="0">

        <!-- Bouton API d'auto-remplissage via TMDB / Mangadex -->
        <div style="text-align: right; margin-bottom: 10px;">
            <button type="button" id="btn-api-search" class="btn btn-primary btn-sm">🪄 Auto-remplir</button>
            <small id="api-status" style="display:none; color: var(--success);"></small>
        </div>

        <div class="form-group" style="position: relative;">
            <label for="titre" class="form-label">Titre *</label>
            <input type="text" id="titre" name="titre" class="form-control" autocomplete="off"
                value="<?php echo isset($item) ? esc($item->titre) : ''; ?>" required>
            <small class="form-help">Saisis un titre puis choisis une suggestion, ou continue sans
                auto-remplissage.</small>
            <button type="button" id="clear-api-search" class="btn btn-cancel btn-sm" hidden>Effacer les
                résultats</button>

            <!-- Conteneur pour afficher les résultats de l'API -->
            <div id="api-results-container"
                style="display: none; position: absolute; top: 100%; left: 0; right: 0; z-index: 1000; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); max-height: 350px; overflow-y: auto; box-shadow: 0 4px 12px rgba(0,0,0,0.15); margin-top: 5px;">
            </div>
        </div>

        <div class="form-group row">
            <div class="col-half">
                <label for="id_division" class="form-label">Division *</label>
                <select id="id_division" name="id_division" class="form-control" required>
                    <option value="" disabled <?php echo !isset($item) ? 'selected' : ''; ?>>-- Sélectionner --</option>
                    <?php foreach ($divisions as $div) { ?>
                    <option value="<?php echo esc($div['id']); ?>"
                        <?php echo (isset($item) && $item->id_division == $div['id']) ? 'selected' : ''; ?>>
                        <?php echo esc($div['nom']); ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-half">
                <label for="sous_categorie_select" class="form-label">Sous-catégorie (Optionnel)</label>
                <?php
                $itemSub = isset($item) ? (string) ($item->sous_categorie ?? '') : '';
                $subCategoriesByDivision = $subCategoriesByDivision ?? [];
                ?>
                <select id="sous_categorie_select" name="sous_categorie_select" class="form-control"
                    data-initial-subcategory="<?php echo esc($itemSub, 'attr'); ?>" onchange="toggleNewSubCategory()">
                    <option value="">-- Aucune --</option>
                    <option value="__NEW__" style="font-weight: bold; color: var(--primary);">+ Créer une nouvelle...
                    </option>
                </select>
                <!-- Champ masqué qui s'affiche si l'utilisateur veut créer une nouvelle sous-catégorie -->
                <input type="text" id="sous_categorie_new" name="sous_categorie_new" class="form-control"
                    style="display: none; margin-top: 10px;" placeholder="Nom de la nouvelle sous-catégorie">
            </div>
        </div>

        <div class="form-group row">
            <div class="col-half">
                <label for="status" class="form-label">Statut</label>
                <select id="status" name="status" class="form-control">
                    <?php $currentStatus = isset($item) ? $item->status : 'Aucun'; ?>
                    <?php foreach ($statuts as $statut) { ?>
                    <option value="<?php echo esc($statut['nom']); ?>"
                        <?php echo ($statut['nom'] == $currentStatus) ? 'selected' : ''; ?>>
                        <?php echo esc($statut['nom']); ?></option>
                    <?php } ?>
                </select>
            </div>

            <div id="public-option" class="col-half"
                style="display: <?php echo (isset($item) && (int) $item->id_division === \App\Models\ItemModel::PERSONAL_DIVISION_ID) ? 'none' : 'flex'; ?>; align-items: flex-end; padding-bottom: 5px;"
                <?php echo (isset($item) && (int) $item->id_division === \App\Models\ItemModel::PERSONAL_DIVISION_ID) ? 'hidden' : ''; ?>>
                <div>
                    <input type="checkbox" id="is_public" name="is_public" value="1"
                        <?php echo (isset($item) && in_array($item->is_public, [1, 2])) ? 'checked' : ''; ?>>
                    <label for="is_public" class="form-label" style="display:inline; margin-left: 8px;">Rendre ce lien
                        visible au public</label>
                    <small style="display: block; margin-top: 5px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="var(--danger)"
                            class="bi bi-exclamation-circle-fill" viewBox="0 0 16 16">
                            <path
                                d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4m.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2" />
                        </svg> Le partage de cette carte peut la rendre visible publiquement.
                    </small>
                    <div id="public-preview" class="form-help" hidden>Le titre, l’image, la description et le lien
                        seront visibles sur la carte publique. La progression peut être partagée avec cette carte.</div>
                </div>
            </div>
        </div>

        <details class="form-group" id="optional-fields"
            <?php echo (isset($item) && (!empty($item->description) || !empty($item->image) || !empty($item->date_sortie))) ? 'open' : ''; ?>>
            <summary class="form-label" style="cursor:pointer">Détails complémentaires (description, sortie, image)
            </summary>
            <div class="form-group">
                <label for="description" class="form-label">Description</label>
                <?php
                $descLen = isset($item) ? mb_strlen($item->description ?? '') : 0;
                // Limite native de HTML, supprimée si le contenu existant la dépasse pour éviter les bugs
                $maxLimitAttr = ($descLen > 250) ? '' : 'maxlength="250"';
                ?>
                <textarea id="description" name="description" class="form-control" rows="1"
                    <?php echo $maxLimitAttr; ?>><?php echo isset($item) ? esc($item->description) : ''; ?></textarea>
                <small id="char-count"
                    style="display: block; text-align: right; margin-top: 5px; font-weight: bold;"></small>
            </div>
            <div class="form-group">
                <label for="date_sortie" class="form-label">Date et heure de sortie</label>
                <div style="display: grid; gap: 10px;">
                    <input type="datetime-local" id="date_sortie" name="date_sortie" class="form-control"
                        value="<?php echo (isset($item) && $item->date_sortie) ? date('Y-m-d\TH:i', strtotime($item->date_sortie)) : ''; ?>">
                    <button type="button" class="btn btn-cancel"
                        onclick="document.getElementById('date_sortie').value = '';">Ne pas définir</button>
                </div>
            </div>
            <div class="form-group">
                <label for="img" class="form-label">Image (URL) :</label>
                <small style="display: block; margin-bottom: 10px; color: var(--text-muted);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="var(--warning)"
                        class="bi bi-lightbulb-fill" viewBox="0 0 16 16">
                        <path
                            d="M2 6a6 6 0 1 1 10.174 4.31c-.203.196-.359.4-.453.619l-.762 1.769A.5.5 0 0 1 10.5 13h-5a.5.5 0 0 1-.46-.302l-.761-1.77a2 2 0 0 0-.453-.618A5.98 5.98 0 0 1 2 6m3 8.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1l-.224.447a1 1 0 0 1-.894.553H6.618a1 1 0 0 1-.894-.553L5.5 15a.5.5 0 0 1-.5-.5" />
                    </svg>
                    <strong>Astuce :</strong> Si l'image automatique ne convient pas, trouvez des affiches de haute
                    qualité
                    sur
                    <a href="https://theposterdb.com/" target="_blank"
                        style="color: var(--primary); text-decoration: underline; font-weight: 500;">TPDb
                        (Films/Séries)</a>
                    ou
                    <a href="https://myanimelist.net/" target="_blank"
                        style="color: var(--primary); text-decoration: underline; font-weight: 500;">MyAnimeList</a>.<br>
                    Format recommandé : <strong>400x600 (Ratio 2:3)</strong>.
                </small>

                <div style="display: flex; gap: 15px; align-items: flex-start;">
                    <div style="flex-grow: 1;">
                        <input type="text" id="img" name="image" class="form-control"
                            value="<?php echo htmlspecialchars($item->image ?? ''); ?>"
                            placeholder="https://exemple.com/image.jpg">
                    </div>
                    <!-- Box d'aperçu dynamique de l'image -->
                    <div
                        style="flex-shrink: 0; width: 80px; height: 120px; border: 2px dashed var(--border-color); border-radius: var(--radius-md); overflow: hidden; display: flex; align-items: center; justify-content: center; background: var(--bg-body); transition: var(--transition);">
                        <img id="img-preview" src="<?php echo htmlspecialchars($item->image ?? ''); ?>" alt="Aperçu"
                            style="width: 100%; height: 100%; object-fit: cover; display: <?php echo !empty($item->image) ? 'block' : 'none'; ?>;">
                        <span id="img-placeholder"
                            style="color: var(--text-muted); font-size: 0.8rem; text-align: center; padding: 5px; display: <?php echo empty($item->image) ? 'block' : 'none'; ?>;">Aperçu</span>
                    </div>
                </div>
            </div>
        </details>

        <div class="form-group">
            <label for="lien" class="form-label">Lien (URL) :</label>
            <small style="user-select: text;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="var(--warning)"
                    class="bi bi-lightbulb-fill" viewBox="0 0 16 16">
                    <path
                        d="M2 6a6 6 0 1 1 10.174 4.31c-.203.196-.359.4-.453.619l-.762 1.769A.5.5 0 0 1 10.5 13h-5a.5.5 0 0 1-.46-.302l-.761-1.77a2 2 0 0 0-.453-.618A5.98 5.98 0 0 1 2 6m3 8.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1l-.224.447a1 1 0 0 1-.894.553H6.618a1 1 0 0 1-.894-.553L5.5 15a.5.5 0 0 1-.5-.5" />
                </svg>
                Astuce : <b>{s}</b> = saison, <b>{ep}</b> = épisode normal (1). <br>
                Utilise <b>{ep2}</b>, <b>{ep3}</b> ou <b>{ep4}</b> pour forcer les zéros (ex: <b>01</b>, <b>001</b>,
                <b>0001</b>).
            </small>
            <input type="text" id="lien" name="lien" class="form-control"
                value="<?php echo htmlspecialchars($item->lien ?? ''); ?>">
        </div>

        <fieldset id="progress-fields" class="form-group" style="border:0;padding:0;margin:0;">
            <div class="form-group row" style="gap: 15px;">
                <div style="flex: 1;">
                    <label for="saison" class="form-label">Saison actuelle</label>
                    <input type="number" id="saison" name="saison" min="0" class="form-control"
                        value="<?php echo isset($item) ? esc($item->saison) : ''; ?>">
                </div>
                <div style="flex: 1;">
                    <label for="total_saisons" class="form-label">Total saisons</label>
                    <input type="number" id="total_saisons" name="total_saisons" min="0" class="form-control"
                        value="<?php echo isset($item) ? esc($item->total_saisons) : ''; ?>">
                </div>
            </div>
            <div class="form-group row" style="gap: 15px;">
                <div style="flex: 1;">
                    <label for="episode" class="form-label">Épisode actuel</label>
                    <input type="number" id="episode" name="episode" min="0" class="form-control"
                        value="<?php echo isset($item) ? esc($item->episode) : ''; ?>">
                </div>
                <div style="flex: 1;">
                    <label for="total_episodes" class="form-label">Total épisodes (de la saison)</label>
                    <input type="number" id="total_episodes" name="total_episodes" min="0" class="form-control"
                        value="<?php echo isset($item) ? esc($item->total_episodes) : ''; ?>">
                </div>
            </div>
        </fieldset>

        <details id="global-progress-fields" class="form-group" style="margin: 8px 0 0; text-align: right;">
            <summary class="form-help"
                style="display: inline-block; cursor: pointer; font-size: .72rem; opacity: .7; padding: 3px 0;">
                Progression globale (options)
            </summary>
            <div style="text-align: left; margin-top: 8px;">
                <small class="form-help" style="display:block; margin-bottom:8px;">
                    Après avoir choisi une suggestion, saisis ici ton numéro d’épisode global pour retrouver la saison et l’épisode correspondant si le découpage est disponible.
                </small>
                <div class="form-group row" style="gap: 15px;">
                    <div style="flex: 1;">
                        <label for="episode_global" class="form-label">Épisode actuel (global)</label>
                        <input type="number" id="episode_global" name="episode_global" min="0" class="form-control"
                            value="<?php echo isset($item) ? esc($item->episode_global) : ''; ?>">
                        <small id="episode-global-feedback" class="form-help"></small>
                    </div>
                    <div style="flex: 1;">
                        <label for="total_episodes_global" class="form-label">Total épisodes (série)</label>
                        <input type="number" id="total_episodes_global" name="total_episodes_global" min="0" class="form-control"
                            value="<?php echo isset($item) ? esc($item->total_episodes_global) : ''; ?>">
                    </div>
                </div>
            </div>
        </details>
        <div class="form-actions">
            <a href="<?php echo esc($redirect_url); ?>" onclick="return retourAuxCartes(event, this.href);"
                class="btn btn-cancel">Annuler</a>
            <button type="submit" class="btn btn-success">Enregistrer</button>
        </div>
    </form>
</div>

<script>
(function() {
    const subCategoriesByDivision = <?php echo json_encode($subCategoriesByDivision, JSON_UNESCAPED_UNICODE); ?>;
    const divisionSelect = document.getElementById('id_division');
    const subSelect = document.getElementById('sous_categorie_select');
    if (!divisionSelect || !subSelect) return;

    const divisionNames = {};
    Array.from(divisionSelect.options).forEach((opt) => {
        if (opt.value) divisionNames[opt.value] = opt.textContent.trim();
    });

    const sortFr = (list) => [...list].sort((a, b) => a.localeCompare(b, 'fr', {
        sensitivity: 'base'
    }));

    function rebuildSubCategories(selectedValue) {
        const divisionId = divisionSelect.value;
        const currentValue = selectedValue !== undefined ? selectedValue : subSelect.value;

        subSelect.replaceChildren();
        subSelect.appendChild(new Option('-- Aucune --', ''));

        let foundSelected = currentValue === '' || currentValue === '__NEW__';

        if (divisionId) {
            const list = sortFr(subCategoriesByDivision[divisionId] || []);
            list.forEach((sub) => {
                const opt = new Option(sub, sub);
                opt.dataset.divisionId = divisionId;
                if (sub === currentValue) {
                    opt.selected = true;
                    foundSelected = true;
                }
                subSelect.appendChild(opt);
            });
        } else {
            Object.keys(divisionNames).forEach((divId) => {
                const list = sortFr(subCategoriesByDivision[divId] || []);
                if (!list.length) return;
                const group = document.createElement('optgroup');
                group.label = divisionNames[divId];
                list.forEach((sub) => {
                    const opt = new Option(sub, sub);
                    opt.dataset.divisionId = divId;
                    if (!foundSelected && sub === currentValue) {
                        opt.selected = true;
                        foundSelected = true;
                    }
                    group.appendChild(opt);
                });
                subSelect.appendChild(group);
            });
        }

        if (!foundSelected && currentValue) {
            const preservedOpt = new Option(currentValue, currentValue);
            preservedOpt.selected = true;
            subSelect.appendChild(preservedOpt);
        }

        const newOpt = new Option('+ Créer une nouvelle...', '__NEW__');
        newOpt.style.fontWeight = 'bold';
        newOpt.style.color = 'var(--primary)';
        if (currentValue === '__NEW__') newOpt.selected = true;
        subSelect.appendChild(newOpt);

        if (typeof window.toggleNewSubCategory === 'function') {
            window.toggleNewSubCategory();
        }
    }

    divisionSelect.addEventListener('change', () => {
        rebuildSubCategories(subSelect.value);
    });

    subSelect.addEventListener('change', () => {
        const chosenOption = subSelect.selectedOptions[0];
        if (!divisionSelect.value && chosenOption && chosenOption.dataset.divisionId) {
            const chosenSub = subSelect.value;
            divisionSelect.value = chosenOption.dataset.divisionId;
            divisionSelect.dispatchEvent(new Event('change', {
                bubbles: true
            }));
            rebuildSubCategories(chosenSub);
        }
    });

    rebuildSubCategories(subSelect.dataset.initialSubcategory || '');
})();
</script>

<?php echo $this->endSection(); ?>
