<?php
use App\Models\ItemModel;

echo $this->extend('layout'); ?>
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
        <input type="hidden" id="api-suggestion-selected" name="api_suggestion_selected" value="0">

        <!-- Bouton API d'auto-remplissage via TMDB / Mangadex -->
        <div class="php-css-aggskf">
            <button type="button" id="btn-api-search" class="btn btn-primary btn-sm">🪄 Auto-remplir</button>
            <small id="api-status" class="php-css-1u0zozr"></small>
        </div>

        <div class="form-group php-css-1p6sxll">
            <label for="titre" class="form-label">Titre *</label>
            <input type="text" id="titre" name="titre" class="form-control" autocomplete="off"
                value="<?php echo isset($item) ? esc($item->titre) : ''; ?>" required>
            <small class="form-help">Saisis un titre puis choisis une suggestion, ou continue sans
                auto-remplissage.</small>
            <button type="button" id="clear-api-search" class="btn btn-cancel btn-sm" hidden>Effacer les
                résultats</button>

            <!-- Conteneur pour afficher les résultats de l'API -->
            <div id="api-results-container"
                class="php-css-1n38ou9">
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
$subCategoriesByDivision ??= [];
?>
                <select id="sous_categorie_select" name="sous_categorie_select" class="form-control"
                    data-initial-subcategory="<?php echo esc($itemSub, 'attr'); ?>" onchange="toggleNewSubCategory()">
                    <option value="">-- Aucune --</option>
                    <option value="__NEW__" class="php-css-gpry13">+ Créer une nouvelle...
                    </option>
                </select>
                <!-- Champ masqué qui s'affiche si l'utilisateur veut créer une nouvelle sous-catégorie -->
                <input type="text" id="sous_categorie_new" name="sous_categorie_new" class="form-control php-css-f4fqby"
                    placeholder="Nom de la nouvelle sous-catégorie">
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

            <div id="public-option" class="col-half public-option"

                <?php echo (isset($item) && ItemModel::PERSONAL_DIVISION_ID === (int) $item->id_division) ? 'hidden' : ''; ?>>
                <div>
                    <input type="checkbox" id="is_public" name="is_public" value="1"
                        <?php echo (isset($item) && in_array($item->is_public, [1, 2])) ? 'checked' : ''; ?>>
                    <label for="is_public" class="form-label php-css-fmjpd6">Rendre ce lien
                        visible au public</label>
                    <small class="php-css-1vqrj9h">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="var(--danger)"
                            class="bi bi-exclamation-circle-fill" viewBox="0 0 16 16">
                            <path
                                d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4m.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2" />
                        </svg> Le partage de cette carte peut la rendre visible publiquement.
                    </small>
                    <div id="public-preview" class="form-help" hidden>Le titre, l’image, la description et le lien
                        seront visibles sur la carte publique. La progression peut être partagée avec cette carte.</div>
                    <small id="local-url-notice" class="form-help" role="status" hidden>
                        Les cartes utilisant une URL locale (par exemple un domaine .local ou localhost) restent privées.
                    </small>
                </div>
            </div>
        </div>

        <details class="form-group" id="optional-fields"
            <?php echo (isset($item) && (!empty($item->description) || !empty($item->image) || !empty($item->date_sortie))) ? 'open' : ''; ?>>
            <summary class="form-label php-css-1imlfss">Détails complémentaires (description, sortie, image)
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
                    class="php-css-fab961"></small>
            </div>
            <div class="form-group">
                <label for="date_sortie" class="form-label">Date et heure de sortie</label>
                <div class="php-css-dluzdw">
                    <input type="datetime-local" id="date_sortie" name="date_sortie" class="form-control"
                        value="<?php echo (isset($item) && $item->date_sortie) ? date('Y-m-d\TH:i', strtotime($item->date_sortie)) : ''; ?>">
                    <button type="button" class="btn btn-cancel"
                        onclick="document.getElementById('date_sortie').value = '';">Ne pas définir</button>
                </div>
            </div>
            <div class="form-group">
                <label for="img" class="form-label">Image (URL) :</label>
                <small class="php-css-1babu24">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="var(--warning)"
                        class="bi bi-lightbulb-fill" viewBox="0 0 16 16">
                        <path
                            d="M2 6a6 6 0 1 1 10.174 4.31c-.203.196-.359.4-.453.619l-.762 1.769A.5.5 0 0 1 10.5 13h-5a.5.5 0 0 1-.46-.302l-.761-1.77a2 2 0 0 0-.453-.618A5.98 5.98 0 0 1 2 6m3 8.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1l-.224.447a1 1 0 0 1-.894.553H6.618a1 1 0 0 1-.894-.553L5.5 15a.5.5 0 0 1-.5-.5" />
                    </svg>
                    <strong>Astuce :</strong> Si l'image automatique ne convient pas, trouvez des affiches de haute
                    qualité
                    sur
                    <a href="https://theposterdb.com/" target="_blank" rel="noopener noreferrer"
                        class="php-css-1t2kkaq">TPDb
                        (Films/Séries)</a>
                    ou
                    <a href="https://myanimelist.net/" target="_blank" rel="noopener noreferrer"
                        class="php-css-1t2kkaq">MyAnimeList</a>.<br>
                    Format recommandé : <strong>400x600 (Ratio 2:3)</strong>.
                </small>

                <div class="php-css-1xxusjz">
                    <div class="php-css-jy1l0g">
                        <input type="text" id="img" name="image" class="form-control"
                            value="<?php echo htmlspecialchars($item->image ?? ''); ?>"
                            placeholder="https://exemple.com/image.jpg">
                    </div>
                    <!-- Box d'aperçu dynamique de l'image -->
                    <div
                        class="php-css-qlegso">
                        <img id="img-preview" class="item-form-image-preview <?php echo empty($item->image) ? 'is-hidden' : ''; ?>"<?php if (!empty($item->image)) { ?> src="<?php echo esc($item->image, 'attr'); ?>"<?php } ?> alt="Aperçu">
                        <span id="img-placeholder" class="item-form-image-placeholder <?php echo !empty($item->image) ? 'is-hidden' : ''; ?>">Aperçu</span>
                    </div>
                </div>
            </div>
        </details>

        <div class="form-group">
            <label for="lien" class="form-label">Lien (URL) :</label>
            <details class="url-template-helper" id="url-template-helper">
                <summary>Assistant de modèle d’URL (saison / épisode)</summary>
                <div class="url-template-helper-content">
                    <p>Colle d’abord une URL réelle dans le champ ci-dessous. Sélectionne ensuite le numéro de saison ou d’épisode dans l’URL, puis clique sur le bouton correspondant : le numéro sera remplacé automatiquement par le bon marqueur.</p>
                    <div class="url-template-token-actions">
                        <button type="button" class="btn btn-cancel btn-sm" data-url-token="{s}">Remplacer la sélection par {s}</button>
                        <button type="button" class="btn btn-cancel btn-sm" data-url-token="{ep}">Épisode : 1</button>
                        <button type="button" class="btn btn-cancel btn-sm" data-url-token="{ep2}">Épisode : 01</button>
                        <button type="button" class="btn btn-cancel btn-sm" data-url-token="{ep3}">Épisode : 001</button>
                        <button type="button" class="btn btn-cancel btn-sm" data-url-token="{ep4}">Épisode : 0001</button>
                    </div>
                    <div class="url-template-preview">
                        <label for="url-preview-season">Aperçu — saison</label>
                        <input type="number" id="url-preview-season" min="0" value="2" class="form-control">
                        <label for="url-preview-episode">épisode</label>
                        <input type="number" id="url-preview-episode" min="0" value="3" class="form-control">
                    </div>
                    <p class="url-template-preview-result" id="url-template-preview" aria-live="polite">L’aperçu apparaîtra ici.</p>
                    <small>Exemple : <code>https://exemple.com/saison-1/episode-1</code> devient <code>https://exemple.com/saison-{s}/episode-{ep}</code>. Le modèle se met à jour dans le champ Lien ; les valeurs d’aperçu ne sont pas enregistrées.</small>
                </div>
            </details>
            <small class="php-css-lbao6p">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="var(--warning)"
                    class="bi bi-lightbulb-fill" viewBox="0 0 16 16" aria-hidden="true">
                    <path
                        d="M2 6a6 6 0 1 1 10.174 4.31c-.203.196-.359.4-.453.619l-.762 1.769A.5.5 0 0 1 10.5 13h-5a.5.5 0 0 1-.46-.302l-.761-1.77a2 2 0 0 0-.453-.618A5.98 5.98 0 0 1 2 6m3 8.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1l-.224.447a1 1 0 0 1-.894.553H6.618a1 1 0 0 1-.894-.553L5.5 15a.5.5 0 0 1-.5-.5" />
                </svg>
                Les marqueurs sont remplacés automatiquement lors de l’ouverture d’une carte : <b>{s}</b> = saison,
                <b>{ep}</b> = épisode, <b>{ep2}</b> = 01, <b>{ep3}</b> = 001, <b>{ep4}</b> = 0001.
            </small>
            <input type="text" id="lien" name="lien" class="form-control"
                value="<?php echo htmlspecialchars($item->lien ?? ''); ?>"
                placeholder="https://exemple.com/saison-1/episode-1">
        </div>

        <fieldset id="progress-fields" class="form-group php-css-p2bsb">
            <legend class="form-label">Progression <small>(facultatif)</small></legend>
            <div class="form-group row php-css-f0leug">
                <div class="php-css-r3rkw">
                    <label for="saison" class="form-label">Saison actuelle</label>
                    <input type="number" id="saison" name="saison" min="0" class="form-control"
                        value="<?php echo isset($item) ? esc($item->saison) : ''; ?>">
                </div>
                <div class="php-css-r3rkw">
                    <label for="total_saisons" class="form-label">Total saisons</label>
                    <input type="number" id="total_saisons" name="total_saisons" min="0" class="form-control"
                        value="<?php echo isset($item) ? esc($item->total_saisons) : ''; ?>">
                </div>
            </div>

            <div class="form-group row php-css-f0leug">
                <div class="php-css-r3rkw">
                    <label for="episode" class="form-label">Épisode actuel</label>
                    <input type="number" id="episode" name="episode" min="0" class="form-control"
                        value="<?php echo isset($item) ? esc($item->episode) : ''; ?>">
                </div>
                <div class="php-css-r3rkw">
                    <label for="total_episodes" class="form-label">Total épisodes (de la saison)</label>
                    <input type="number" id="total_episodes" name="total_episodes" min="0" class="form-control"
                        value="<?php echo isset($item) ? esc($item->total_episodes) : ''; ?>">
                </div>
            </div>

        </fieldset>
        <div class="form-actions">
            <a href="<?php echo esc($redirect_url); ?>" onclick="return retourAuxCartes(event, this.href);"
                class="btn btn-cancel">Annuler</a>
            <button type="submit" class="btn btn-success">Enregistrer</button>
        </div>
    </form>
</div>

<script>
(function() {
    const linkInput = document.getElementById('lien');
    const imageInput = document.getElementById('img');
    const publicCheckbox = document.getElementById('is_public');
    const localNotice = document.getElementById('local-url-notice');

    function isLocalUrl(value) {
        if (!value.trim()) return false;

        try {
            const url = new URL(value.trim());
            const host = url.hostname.toLowerCase().replace(/^\[|\]$/g, '').replace(/\.$/, '');

            return host === 'localhost'
                || host.endsWith('.localhost')
                || /\.(local|localdomain|lan|internal|intranet|test)$/.test(host)
                || /^(10\.|127\.|192\.168\.|169\.254\.)/.test(host)
                || /^172\.(1[6-9]|2[0-9]|3[01])\./.test(host)
                || host === '::1'
                || /^f[cd][0-9a-f]{2}:/i.test(host)
                || /^fe[89ab][0-9a-f]:/i.test(host);
        } catch (error) {
            return false;
        }
    }

    function updateLocalUrlVisibility() {
        if (!publicCheckbox) return;

        const hasLocalUrl = isLocalUrl(linkInput?.value || '')
            || isLocalUrl(imageInput?.value || '');

        if (hasLocalUrl) {
            publicCheckbox.checked = false;
            publicCheckbox.disabled = true;
            if (localNotice) localNotice.hidden = false;
        } else {
            publicCheckbox.disabled = false;
            if (localNotice) localNotice.hidden = true;
        }
    }

    linkInput?.addEventListener('input', updateLocalUrlVisibility);
    imageInput?.addEventListener('input', updateLocalUrlVisibility);
    updateLocalUrlVisibility();
})();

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

// Assistant d’URL : remplace uniquement le texte sélectionné, sans deviner
// quelle partie numérique de l’adresse correspond à la saison ou à l’épisode.
(function() {
    const linkInput = document.getElementById('lien');
    const preview = document.getElementById('url-template-preview');
    const seasonInput = document.getElementById('url-preview-season');
    const episodeInput = document.getElementById('url-preview-episode');
    if (!linkInput || !preview) return;

    let selectionStart = linkInput.selectionStart || 0;
    let selectionEnd = linkInput.selectionEnd || 0;

    function rememberSelection() {
        selectionStart = linkInput.selectionStart || 0;
        selectionEnd = linkInput.selectionEnd || 0;
    }

    function updatePreview() {
        const season = Math.max(0, Number.parseInt(seasonInput?.value || '2', 10) || 0);
        const episode = Math.max(0, Number.parseInt(episodeInput?.value || '3', 10) || 0);
        const ep2 = String(episode).padStart(2, '0');
        const ep3 = String(episode).padStart(3, '0');
        const ep4 = String(episode).padStart(4, '0');
        const result = linkInput.value
            .replaceAll('{s}', String(season))
            .replaceAll('{ep4}', ep4)
            .replaceAll('{ep3}', ep3)
            .replaceAll('{ep2}', ep2)
            .replaceAll('{ep}', String(episode));
        preview.textContent = result || 'L’aperçu apparaîtra ici.';
    }

    ['select', 'keyup', 'mouseup', 'input'].forEach(eventName => {
        linkInput.addEventListener(eventName, () => {
            rememberSelection();
            updatePreview();
        });
    });

    document.querySelectorAll('[data-url-token]').forEach(button => {
        button.addEventListener('pointerdown', event => event.preventDefault());
        button.addEventListener('click', () => {
            const token = button.dataset.urlToken;
            if (selectionStart === selectionEnd) {
                if (typeof window.showToast === 'function') {
                    window.showToast('Sélectionne d’abord le numéro à remplacer dans l’URL.', 'info');
                }
                linkInput.focus();
                return;
            }

            linkInput.setRangeText(token, selectionStart, selectionEnd, 'select');
            rememberSelection();
            linkInput.dispatchEvent(new Event('input', { bubbles: true }));
            updatePreview();
            linkInput.focus();
        });
    });

    seasonInput?.addEventListener('input', updatePreview);
    episodeInput?.addEventListener('input', updatePreview);
    updatePreview();
})();
</script>

<?php echo $this->endSection(); ?>
