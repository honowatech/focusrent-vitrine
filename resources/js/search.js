/**
 * Palette de recherche du site public (components/search.blade.php).
 *
 * Ouverture : loupe du header, champ du menu mobile, Ctrl+K / Cmd+K, ou « / » hors champ
 * de saisie. MiniSearch (import dynamique) et l'index JSON de la langue (php artisan
 * search:index) ne sont chargés qu'à la première ouverture, ou dès le survol de la loupe.
 * Navigation au clavier selon le modèle combobox + listbox (aria-activedescendant).
 */

const dialog = document.getElementById('site-search');

// Règles partagées avec la page de résultats serveur (config/search.php, posées par le layout).
const RULES = (() => {
    try {
        return JSON.parse(dialog?.dataset.searchRules || '{}');
    } catch {
        return {};
    }
})();

const MIN_CHARS = RULES.min_chars ?? 2;
const DEBOUNCE_MS = 120;
const PER_GROUP = RULES.per_group ?? 5;
const RECENT_MAX = 3;
// Une requête affichée au moins ce temps compte comme une recherche, même si l'on en tape une autre ensuite.
const SETTLE_MS = 1500;
const GROUPS = RULES.groups ?? ['feature', 'plan', 'faq', 'page'];
const BOOST = RULES.boost ?? { label: 5, title: 1.5, excerpt: 2, domain: 1.5, body: 1 };

// Synonymes (comparés sans accents, mot entier) : chaque terme d'un groupe élargit la recherche aux autres.
const SYNONYMS = (RULES.synonyms ?? []).map((group) => (Array.isArray(group) ? group : String(group).split('|')));

// Mots vides ignorés à l'indexation comme à la recherche.
const STOP_WORDS = new Set(RULES.stop_words ?? []);
// Mot présent tel quel dans l'index (« loyer ») : ses prolongements passent loin derrière.
const KNOWN_WORD = { min_chars: 4, prefix_weight: 0.25, ...(RULES.known_word ?? {}) };

const normalize = (text) => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

// Nom de la marque retiré des champs cherchables (pas de l'affichage) : « rent » ne doit pas trouver chaque page.
const IGNORED = (RULES.ignored_phrases ?? []).map((phrase) => new RegExp(
    phrase.split(' ').map((word) => word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('\\s*'),
    'giu',
));
const searchable = (text) => IGNORED.reduce((value, pattern) => value.replace(pattern, ' '), String(text ?? ''));

// Journal des recherches : JSON en text/plain (sans CSRF ni session), envoyé même si la page se ferme.
const beacon = (url, payload) => {
    if (!url) return;
    const body = JSON.stringify(payload);
    try {
        if (navigator.sendBeacon?.(url, new Blob([body], { type: 'text/plain' }))) return;
    } catch {
        // Repli ci-dessous.
    }
    fetch(url, { method: 'POST', body, keepalive: true, credentials: 'same-origin', headers: { 'Content-Type': 'text/plain' } }).catch(() => {});
};

// Page de résultats (/recherche) : le résultat choisi complète la recherche que la page a
// enregistrée (jeton data-search-clicks) ; un seul choix compte, comme dans la palette.
const resultsPage = document.querySelector('[data-search-clicks]');
if (resultsPage) {
    let chosen = false;
    const choose = (event) => {
        if (chosen || (event.type === 'auxclick' && event.button !== 1)) return;
        const link = event.target instanceof Element ? event.target.closest('a[data-search-result]') : null;
        if (!link || !resultsPage.contains(link)) return;
        chosen = true;
        beacon(resultsPage.dataset.searchTrack, {
            token: resultsPage.dataset.searchClicks,
            clicked: link.dataset.searchResult,
            position: Number(link.dataset.searchPosition) || null,
        });
    };
    resultsPage.addEventListener('click', choose);
    resultsPage.addEventListener('auxclick', choose);
}

if (dialog) {
    const input = dialog.querySelector('#site-search-input');
    const form = dialog.querySelector('[data-search-form]');
    const pageLink = dialog.querySelector('[data-search-page-link]');
    const list = dialog.querySelector('#site-search-list');
    const body = dialog.querySelector('[data-search-body]');
    const initial = dialog.querySelector('[data-search-initial]');
    const results = dialog.querySelector('[data-search-results]');
    const empty = dialog.querySelector('[data-search-empty]');
    const emptyTitle = dialog.querySelector('[data-search-empty-title]');
    const failure = dialog.querySelector('[data-search-error]');
    const status = dialog.querySelector('[data-search-status]');
    const clearButton = dialog.querySelector('[data-search-clear]');
    const recentGroup = dialog.querySelector('[data-search-recent]');
    const recentList = dialog.querySelector('[data-search-recent-list]');
    const i18n = JSON.parse(dialog.dataset.searchI18n || '{}');
    const recentKey = `focusrent.search.recent.${dialog.dataset.searchLocale}`;
    const pageUrl = (query) => `${dialog.dataset.searchPage}?${new URLSearchParams({ q: query })}`;

    // ---- Journal des recherches (une entrée par recherche aboutie, sans donnée personnelle) ----

    const send = (payload) => beacon(dialog.dataset.searchTrack, payload);

    // Envoie la recherche en attente ; `clicked` : le résultat choisi ; `handover` : la page de résultats l'enregistre elle-même.
    const flush = ({ clicked = null, handover = false } = {}) => {
        if (!pending || pending.sent) return;
        pending.sent = true;
        if (handover) return;
        send({
            q: pending.query,
            locale: dialog.dataset.searchLocale,
            results: pending.results,
            ...(clicked ? { clicked: clicked.id, position: clicked.position } : {}),
        });
    };

    const settle = (query, results) => {
        if (pending && !pending.sent && pending.query !== query && Date.now() - pending.shownAt >= SETTLE_MS) flush();
        if (!pending || pending.sent || pending.query !== query) pending = { query, results, shownAt: Date.now(), sent: false };
    };

    let engine = null;
    let documents = new Map();
    let vocabulary = new Set();
    let loading = null;
    let timer = null;
    let lastQuery = '';
    // Recherche affichée, pas encore envoyée au journal (POST /search/track).
    let pending = null;
    let returnFocus = null;
    let optionId = 0;

    const icon = (name, fallback = null) => {
        const template = dialog.querySelector(`template[data-search-icon="${name}"]`)
            ?? (fallback ? dialog.querySelector(`template[data-search-icon="${fallback}"]`) : null);

        return template ? template.content.firstElementChild.cloneNode(true) : document.createElement('span');
    };

    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;

        return node;
    };

    // ---- Chargement à la demande -------------------------------------------------------

    const load = () => {
        if (engine) return Promise.resolve(engine);
        if (loading) return loading;

        dialog.classList.add('is-loading');
        loading = Promise.all([
            import('minisearch'),
            fetch(dialog.dataset.searchIndex, { credentials: 'same-origin' }).then((response) => {
                if (!response.ok) throw new Error(`Index de recherche : HTTP ${response.status}`);

                return response.json();
            }),
        ])
            .then(([{ default: MiniSearch }, index]) => {
                const search = new MiniSearch({
                    fields: ['label', 'title', 'excerpt', 'body', 'domain'],
                    extractField: (doc, field) => searchable(field === 'label' ? doc.section || doc.title : doc[field]),
                    processTerm: (term) => {
                        const value = normalize(term);

                        return value.length < 2 || STOP_WORDS.has(value) ? null : value;
                    },
                    searchOptions: {
                        boost: BOOST,
                        prefix: (term) => term.length >= 2,
                        fuzzy: (term) => (term.length >= 5 ? 0.2 : false),
                        combineWith: 'AND',
                    },
                });
                search.addAll(index.documents);
                documents = new Map(index.documents.map((doc) => [doc.id, doc]));
                const tokenize = MiniSearch.getDefault('tokenize');
                vocabulary = new Set();
                index.documents.forEach((doc) => ['label', 'title', 'excerpt', 'body', 'domain'].forEach((field) => {
                    const text = field === 'label' ? doc.section || doc.title : doc[field];
                    tokenize(searchable(text)).forEach((token) => vocabulary.add(normalize(token)));
                }));
                engine = search;

                return engine;
            })
            .catch((error) => {
                loading = null;
                throw error;
            })
            .finally(() => dialog.classList.remove('is-loading'));

        return loading;
    };

    // ---- Recherche -----------------------------------------------------------------------

    const variants = (query) => {
        const normalized = normalize(query).replace(/\s+/g, ' ').trim();
        const found = new Set();

        SYNONYMS.forEach((group) => {
            group.forEach((term) => {
                const pattern = new RegExp(`(^|\\s)${term}(?=\\s|$)`);
                if (!pattern.test(normalized)) return;
                group.filter((other) => other !== term).forEach((other) => found.add(normalized.replace(pattern, `$1${other}`)));
            });
        });
        found.delete(normalized);

        return [...found];
    };

    const run = (query) => {
        const scored = new Map();
        const collect = (hits, weight) => hits.forEach((hit) => {
            const score = hit.score * weight;
            const current = scored.get(hit.id);
            if (!current || current.score < score) {
                scored.set(hit.id, { id: hit.id, score, terms: new Set([...(current?.terms ?? []), ...hit.terms, ...hit.queryTerms]) });
            } else {
                hit.terms.forEach((term) => current.terms.add(term));
            }
        });

        // Préfixe plein pour un mot en cours de frappe, aucun pour un mot connu de l'index…
        const known = (term) => term.length >= KNOWN_WORD.min_chars && vocabulary.has(term);
        const prefix = (term) => term.length >= 2 && !known(term);
        let hits = engine.search(query, { prefix });
        // Un mot mal saisi ne doit pas tout effacer : à défaut, au moins un des mots.
        if (!hits.length) hits = engine.search(query, { prefix, combineWith: 'OR' });
        collect(hits, 1);
        // … dont les prolongements restent trouvés, mais loin derrière.
        const terms = normalize(query).split(/\s+/).filter(Boolean);
        if (terms.some(known)) collect(engine.search(query), KNOWN_WORD.prefix_weight);
        // Un synonyme court (« sms », « mtn ») ne cherche que le mot entier, et aucun synonyme ne tolère
        // de faute : « contract » ne doit pas trouver « contact ».
        variants(query).forEach((variant) => collect(engine.search(variant, { prefix: (term) => term.length >= 4, fuzzy: false }), 0.85));

        return [...scored.values()].sort((a, b) => b.score - a.score);
    };

    // ---- Extrait et surlignage (insensibles aux accents) ----------------------------------

    // Texte normalisé + correspondance de chaque caractère normalisé vers l'original.
    const fold = (text) => {
        let folded = '';
        const map = [];
        let index = 0;
        for (const char of text) {
            const value = normalize(char);
            for (let i = 0; i < value.length; i += 1) map.push([index, index + char.length]);
            folded += value;
            index += char.length;
        }

        return { folded, map };
    };

    const ranges = (text, terms) => {
        const { folded, map } = fold(text);
        const found = [];
        terms.forEach((term) => {
            if (term.length < 2) return;
            let from = 0;
            while ((from = folded.indexOf(term, from)) !== -1) {
                const before = folded[from - 1];
                if (!before || !/[\p{L}\p{N}]/u.test(before)) {
                    found.push([map[from][0], map[from + term.length - 1][1]]);
                }
                from += term.length;
            }
        });
        found.sort((a, b) => a[0] - b[0]);

        return found.filter((range, i) => i === 0 || range[0] >= found[i - 1][1]);
    };

    const highlight = (node, text, terms) => {
        let cursor = 0;
        ranges(text, terms).forEach(([start, end]) => {
            if (start < cursor) return;
            node.append(text.slice(cursor, start), element('mark', '', text.slice(start, end)));
            cursor = end;
        });
        node.append(text.slice(cursor));

        return node;
    };

    // Extrait affiché : celui de l'index s'il contient un terme, sinon un passage du corps autour du premier terme trouvé.
    const snippet = (doc, terms) => {
        if (!terms.length || ranges(doc.excerpt, terms).length || !doc.body) return doc.excerpt;

        const [first] = ranges(doc.body, terms);
        if (!first) return doc.excerpt;

        let start = Math.max(0, first[0] - 60);
        let end = Math.min(doc.body.length, start + 170);
        if (start > 0) start = doc.body.indexOf(' ', start) + 1 || start;
        if (end < doc.body.length) end = doc.body.lastIndexOf(' ', end) || end;

        return `${start > 0 ? '…' : ''}${doc.body.slice(start, end).replace(/\s*\n\s*/g, ' · ')}${end < doc.body.length ? '…' : ''}`;
    };

    // ---- Rendu ---------------------------------------------------------------------------

    const option = (doc, terms) => {
        const link = element('a', 'search-option');
        link.href = doc.url;
        link.id = `search-option-${(optionId += 1)}`;
        link.setAttribute('role', 'option');
        link.setAttribute('aria-selected', 'false');
        link.tabIndex = -1;

        const badge = element('span', 'search-option-icon');
        badge.append(icon(doc.icon ? `icon:${doc.icon}` : doc.type, doc.type));

        const text = element('span', 'search-option-text');
        if (doc.breadcrumb?.length) text.append(element('span', 'search-option-crumb', doc.breadcrumb.join(' › ')));
        text.append(highlight(element('span', 'search-option-title'), doc.section || doc.title, terms));

        const excerpt = snippet(doc, terms);
        if (excerpt) text.append(highlight(element('span', 'search-option-excerpt'), excerpt, terms));

        // Formule : prix, logements et utilisateurs en métadonnées (jamais dans le texte libre).
        if (doc.type === 'plan') {
            const meta = element('span', 'search-option-meta');
            if (doc.price) meta.append(element('span', 'search-price', doc.price));
            [doc.units, doc.users].filter(Boolean).forEach((value) => meta.append(element('span', '', value)));
            text.append(meta);
        }

        link.append(badge, text, icon('enter'));
        link.dataset.recordQuery = '';
        link.dataset.docId = doc.id;

        return link;
    };

    // Dernière option : la page de résultats complète pour cette requête.
    const seeAll = (query) => {
        const link = element('a', 'search-option search-option-compact search-option-all');
        link.href = pageUrl(query);
        link.id = `search-option-${(optionId += 1)}`;
        link.setAttribute('role', 'option');
        link.setAttribute('aria-selected', 'false');
        link.tabIndex = -1;
        link.dataset.recordQuery = '';
        link.dataset.handover = '';
        const badge = element('span', 'search-option-icon');
        badge.append(icon('all'));
        const text = element('span', 'search-option-text');
        text.append(element('span', 'search-option-title', (i18n.see_all ?? '').replace(':query', query)));
        link.append(badge, text, icon('enter'));

        return link;
    };

    const group = (type, items) => {
        const wrapper = element('div', 'search-group');
        const labelId = `search-group-${type}-results`;
        wrapper.setAttribute('role', 'group');
        wrapper.setAttribute('aria-labelledby', labelId);
        const label = element('div', 'search-group-label');
        label.id = labelId;
        label.append(element('span', '', i18n.groups?.[type] ?? type));
        wrapper.append(label, ...items);

        return wrapper;
    };

    const options = () => [...list.querySelectorAll('[role="option"]')].filter((node) => node.closest('[hidden]') === null);

    const active = () => list.querySelector('[role="option"][aria-selected="true"]');

    const activate = (node, { scroll = true } = {}) => {
        active()?.setAttribute('aria-selected', 'false');
        if (!node) {
            input.removeAttribute('aria-activedescendant');

            return;
        }
        node.setAttribute('aria-selected', 'true');
        input.setAttribute('aria-activedescendant', node.id);
        if (scroll) node.scrollIntoView({ block: 'nearest' });
    };

    const announce = (message) => {
        status.textContent = message;
    };

    const show = (view) => {
        initial.hidden = view !== 'initial';
        results.hidden = view !== 'results';
        empty.hidden = view !== 'empty';
        failure.hidden = view !== 'error';
        list.hidden = view === 'empty' || view === 'error';
        input.setAttribute('aria-expanded', list.hidden ? 'false' : 'true');
    };

    const countMessage = (count) => {
        if (count === 0) return i18n.status?.none ?? '';

        return count === 1 ? i18n.status?.one : (i18n.status?.many ?? '').replace(':count', count);
    };

    // ---- Recherches récentes (localStorage, peut être indisponible) ----------------------------

    const readRecent = () => {
        try {
            const value = JSON.parse(window.localStorage.getItem(recentKey) || '[]');

            return Array.isArray(value) ? value.filter((item) => typeof item === 'string').slice(0, RECENT_MAX) : [];
        } catch {
            return [];
        }
    };

    const writeRecent = (items) => {
        try {
            if (items.length) window.localStorage.setItem(recentKey, JSON.stringify(items));
            else window.localStorage.removeItem(recentKey);
        } catch {
            // Navigation privée ou stockage bloqué : l'historique est simplement ignoré.
        }
    };

    const remember = (query) => {
        const value = query.trim();
        if (value.length < MIN_CHARS) return;
        writeRecent([value, ...readRecent().filter((item) => normalize(item) !== normalize(value))].slice(0, RECENT_MAX));
    };

    const renderRecent = () => {
        const items = readRecent();
        recentList.replaceChildren(...items.map((query) => {
            const node = element('div', 'search-option search-option-compact');
            node.id = `search-option-${(optionId += 1)}`;
            node.setAttribute('role', 'option');
            node.setAttribute('aria-selected', 'false');
            node.dataset.query = query;
            const badge = element('span', 'search-option-icon');
            badge.append(icon('recent'));
            const text = element('span', 'search-option-text');
            text.append(element('span', 'search-option-title', query));
            node.append(badge, text, icon('enter'));

            return node;
        }));
        recentGroup.hidden = items.length === 0;
    };

    // ---- Cycle de saisie -------------------------------------------------------------------

    const renderInitial = () => {
        renderRecent();
        show('initial');
        activate(null);
        body.scrollTop = 0;
    };

    const update = async () => {
        const query = input.value.trim();
        clearButton.hidden = input.value === '';

        if (query.length < MIN_CHARS) {
            lastQuery = '';
            if (pending && !pending.sent && Date.now() - pending.shownAt >= SETTLE_MS) flush();
            pending = null;
            renderInitial();
            announce(query.length ? i18n.status?.min ?? '' : '');

            return;
        }

        if (!engine) {
            announce(i18n.status?.loading ?? '');
            try {
                await load();
            } catch {
                if (pageLink) pageLink.href = pageUrl(query);
                show('error');
                announce(i18n.status?.error ?? '');

                return;
            }
            // La saisie a pu changer pendant le chargement : la plus récente gagne.
            if (input.value.trim() !== query) return;
        }

        if (query === lastQuery) return;
        lastQuery = query;

        const hits = run(query);
        const byType = new Map(GROUPS.map((type) => [type, []]));
        hits.forEach((hit) => {
            const doc = documents.get(hit.id);
            const bucket = doc && byType.get(doc.type);
            if (bucket && bucket.length < PER_GROUP) bucket.push(option(doc, [...hit.terms].map(normalize)));
        });

        const groups = GROUPS.filter((type) => byType.get(type).length).map((type) => group(type, byType.get(type)));
        const count = groups.reduce((total, node) => total + node.querySelectorAll('[role="option"]').length, 0);

        if (!count) {
            emptyTitle.textContent = (i18n.empty ?? '').replace(':query', query);
            show('empty');
            activate(null);
            announce(countMessage(0));
            settle(query, 0);

            return;
        }

        const all = element('div', 'search-group');
        all.append(seeAll(query));
        results.replaceChildren(...groups, all);
        show('results');
        body.scrollTop = 0;
        activate(options()[0], { scroll: false });
        announce(countMessage(count));
        settle(query, hits.length);
    };

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(update, DEBOUNCE_MS);
    };

    // ---- Ouverture et fermeture ---------------------------------------------------------------

    const open = (opener = document.activeElement) => {
        if (dialog.open) {
            input.focus();
            input.select();

            return;
        }

        // Depuis le menu mobile : le fermer d'abord, le focus reviendra au bouton du menu.
        if (opener?.closest?.('#mobile-menu')) {
            const toggler = document.getElementById('menu-toggler');
            if (!document.getElementById('mobile-menu')?.classList.contains('hidden')) toggler?.click();
            returnFocus = toggler;
        } else {
            returnFocus = opener instanceof HTMLElement ? opener : null;
        }

        lastQuery = '';
        pending = null;
        input.value = '';
        clearButton.hidden = true;
        renderInitial();
        announce('');
        dialog.showModal();
        document.documentElement.classList.add('overflow-hidden');
        input.focus();
        load().catch(() => {});
    };

    const close = () => {
        if (dialog.open) dialog.close();
    };

    dialog.addEventListener('close', () => {
        // L'événement est asynchrone : une réouverture immédiate (Échap puis Ctrl+K) l'a déjà rendu caduc.
        if (dialog.open) return;
        clearTimeout(timer);
        flush();
        document.documentElement.classList.remove('overflow-hidden');
        if (returnFocus?.isConnected) returnFocus.focus({ preventScroll: true });
        returnFocus = null;
    });

    // Clic sur le fond (hors du panneau) : fermeture.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) close();
    });

    // Résultat choisi : sa position parmi les résultats affichés (1 = premier).
    const track = (node) => {
        if (node.dataset.handover !== undefined) {
            flush({ handover: true });
        } else if (node.dataset.docId) {
            const position = [...results.querySelectorAll('[data-doc-id]')].indexOf(node) + 1;
            flush({ clicked: { id: node.dataset.docId, position } });
        }
    };

    const go = (node, { newTab = false } = {}) => {
        if (node.dataset.query !== undefined) {
            input.value = node.dataset.query;
            input.focus();
            update();

            return;
        }
        if (node.dataset.recordQuery !== undefined) remember(input.value);
        track(node);
        if (newTab) {
            window.open(node.href, '_blank', 'noopener');

            return;
        }
        close();
        window.location.assign(node.href);
    };

    // ---- Événements ------------------------------------------------------------------------------

    input.addEventListener('input', schedule);

    input.addEventListener('keydown', (event) => {
        if (event.isComposing) return;
        const items = options();
        const current = items.indexOf(active());

        switch (event.key) {
            case 'ArrowDown':
            case 'ArrowUp': {
                event.preventDefault();
                if (!items.length) return;
                const step = event.key === 'ArrowDown' ? 1 : -1;
                const next = current === -1 ? (step === 1 ? 0 : items.length - 1) : (current + step + items.length) % items.length;
                activate(items[next]);
                break;
            }
            case 'Home':
            case 'End':
                if (!items.length || input.value) return;
                event.preventDefault();
                activate(items[event.key === 'Home' ? 0 : items.length - 1]);
                break;
            case 'Enter': {
                clearTimeout(timer);
                const target = active();
                if (target) {
                    event.preventDefault();
                    go(target, { newTab: event.ctrlKey || event.metaKey });
                } else if (input.value.trim().length < MIN_CHARS) {
                    event.preventDefault();
                } else {
                    // Aucun résultat actif (index pas encore chargé, état vide…) : la page de résultats,
                    // qui enregistre la recherche elle-même.
                    remember(input.value);
                    flush({ handover: true });
                }
                break;
            }
            default:
        }
    });

    list.addEventListener('click', (event) => {
        if (event.target.closest('[data-search-clear-recent]')) {
            writeRecent([]);
            renderRecent();
            input.focus();

            return;
        }
        const node = event.target.closest('[role="option"]');
        if (!node) return;
        // Ctrl/Cmd/Maj + clic et clic milieu : comportement natif du lien.
        if (node.href && (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0)) {
            if (node.dataset.recordQuery !== undefined) remember(input.value);
            track(node);

            return;
        }
        event.preventDefault();
        go(node);
    });

    list.addEventListener('pointermove', (event) => {
        const node = event.target.closest('[role="option"]');
        if (node && node !== active()) activate(node, { scroll: false });
    });

    clearButton.addEventListener('click', () => {
        input.value = '';
        update();
        input.focus();
    });

    dialog.querySelector('[data-search-close]')?.addEventListener('click', close);
    dialog.querySelector('[data-search-retry]')?.addEventListener('click', () => {
        lastQuery = '';
        update();
        input.focus();
    });

    // Focus piégé dans la palette : Tab circule entre le champ et les boutons visibles.
    dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const focusable = [...dialog.querySelectorAll('input, button, a[href]:not([role="option"])')]
            .filter((node) => !node.closest('[hidden]') && !node.hidden && node.tabIndex !== -1 && node.offsetParent !== null);
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    form?.addEventListener('submit', () => close());

    // Page quittée la palette ouverte (onglet fermé, retour…) : la recherche en cours compte quand même.
    window.addEventListener('pagehide', () => flush());

    // Ouvreurs : liens vers la page de résultats (loupe, champ du menu mobile) qui, avec JavaScript,
    // ouvrent la palette ; Ctrl/Cmd + clic ou clic milieu gardent le lien. Préchargement au survol.
    document.querySelectorAll('[data-search-open]').forEach((button) => {
        button.setAttribute('role', 'button');
        button.setAttribute('aria-haspopup', 'dialog');
        button.setAttribute('aria-controls', 'site-search');
        button.addEventListener('click', (event) => {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            open(button);
        });
        // Rôle bouton : la barre d'espace l'active aussi.
        button.addEventListener('keydown', (event) => {
            if (event.key !== ' ') return;
            event.preventDefault();
            open(button);
        });
        const prefetch = () => load().catch(() => {});
        button.addEventListener('pointerenter', prefetch, { once: true });
        button.addEventListener('focus', prefetch, { once: true });
    });

    // Raccourci affiché selon la plateforme.
    if (/Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent)) {
        document.querySelectorAll('[data-search-kbd]').forEach((kbd) => {
            kbd.textContent = '⌘ K';
        });
    }

    const typing = (target) => target instanceof HTMLElement
        && (target.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName));

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && !event.altKey && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            if (dialog.open) close();
            else open();

            return;
        }
        if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey && !dialog.open && !typing(event.target)) {
            event.preventDefault();
            open();
        }
    });
}
