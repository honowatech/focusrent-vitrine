# Intégration vitrine ↔ application Focus Rent

Plan du 02/12/2026, mis à jour le 03/12/2026 avec les décisions du
propriétaire, puis le 26/12/2026 (section 10, relevé annuel). Objectif :
les formules affichées sur la vitrine sont **celles de l'application,
paramétrées depuis l'application**, et
« Choisir une formule » **déclenche la souscription et le paiement** au
lieu d'ouvrir WhatsApp.

Dépôts : `honowatech/focusrent-vitrine` (vitrine, `focusrent.cm`) et
`honowatech/focusrent` (application, `location.focusrent.cm`). Ce fichier
existe à l'identique dans les deux dépôts (`docs/INTEGRATION_APP.md` de la
vitrine, `docs/INTEGRATION_VITRINE.md` de l'application) : toute
modification se reporte dans les deux.

## 0. Décisions prises (03/12/2026)

| # | Sujet | Décision |
|---|---|---|
| D1 | Essai ou paiement | **1 mois d'essai gratuit pour tous** les nouveaux inscrits (30 jours au lieu de 14). Le bailleur **peut payer tout de suite** s'il le souhaite : la formule payée démarre à la fin de l'essai, aucun jour n'est perdu. |
| D2 | Contenu des formules | **Tout ce que la carte de la vitrine affiche se règle depuis l'application** (nom, prix, période, mentions d'espaces et d'utilisateurs, avantages, icônes, ordre, mise en avant, visibilité, fr et en). Les limites (10 / 50 / 120 espaces, 1 utilisateur) restent **des mentions commerciales**, pas des contrôles techniques. Après la mise à jour, l'exploitant personnalise lui-même les formules. |
| D3 | Création des formules | Les formules **Starter, Business et Premium sont créées par une migration** de l'application avec le contenu actuel de la vitrine, pour qu'elles existent partout (local, préproduction, production) sans saisie manuelle. |
| D4 | Paiement | Uniquement dans l'application (tunnel MamoniPay existant). La vitrine ne détient aucun secret et ne crée aucun compte. |

## 1. État des lieux

### Vitrine

| Élément | Où | Constat |
|---|---|---|
| Formules | `lang/{fr,en}/home.php` → `pricing.plans` | Codées en dur : Starter 10 000, Business 28 000, Premium 59 000 FCFA/mois, espaces, utilisateurs, cinq avantages. |
| Carte | `resources/views/components/pricing-plans.blade.php` | Cinq avantages à icônes fixes par position ; icône d'espace `home`/`building` ; icône `user`/`users`. |
| Bouton « Choisir X » | `pricing-plans.blade.php:19` | Lien `wa.me` avec un message prérempli. |
| Prix réutilisés | `pricing.blade.php:33` (tableau comparatif), `app/Support/Seo.php:243` (JSON-LD `Offer`), `SeoController.php:165` (llms.txt), `SearchIndex.php:82` | Lisent les fichiers de langue. |
| Liens vers l'app | `lang/*/site.php` : `register_url`, `demo_url` | URL absolues `https://location.focusrent.cm/...`. |
| Essai | `lang/*/terms.php:63` | « Un essai gratuit peut être proposé » : sans durée. |

### Application (voir `docs/ABONNEMENT.md`)

- Formules : `super_admin_abonnement` (`titre`, `montant`, `accumulateur` ×
  `type_periode`, `periode_grace`, `statut`, `est_interne`), scope
  `Abonnement::vendables()`, CRUD exploitant `/superadmin/Sa-abonnement`
  (vues `superadmin/pages/abonnement/{create,edit,index,info}`).
- Essai : `config('abonnement.essai_jours')` = 14
  (`ABONNEMENT_ESSAI_JOURS`), posé par `CreationBailleur::creer()`.
- Paiement MamoniPay : `Sc-transaction.create?formule={id}&duree={1|3|6|12}`
  → numéro Mobile Money → `store` → page d'attente → crédit idempotent
  (`ReglementAbonnement`, qui ne raccourcit jamais `date_fin`). Exige une
  session.
- Aucune API publique de lecture ; aucune notion de contenu commercial sur
  les formules.

## 2. Principe

> **L'application décrit et encaisse, la vitrine affiche et oriente.**

```
Application (location.focusrent.cm)            Vitrine (focusrent.cm)
───────────────────────────────────            ──────────────────────
 Exploitant : Sa-abonnement
   prix, période, carte vitrine fr/en
        │
 GET /api/v1/formules  ◀──────────────────────  FocusRentApi (cache 10 min,
   JSON : cartes complètes, essai_jours ───────▶  repli dernière valeur connue)
        │                                          │
 (option) webhook « formules modifiées » ─────▶   vide le cache
                                                   │
                                     Carte « Business » ── clic
 GET /souscrire/business?duree=1&lang=fr&src=vitrine  ◀─┘
   session['souscription'] = {formule, durée, origine}
   ├─ invité   → /register (bandeau « Business, 1 mois d'essai offert »)
   │              inscription → essai 30 j posé → ↓
   └─ connecté ↓
 Page « Votre formule » : [Payer maintenant] ou [Commencer mon mois d'essai]
   Payer → Sc-transaction.create?formule=ID&duree=1 → MoMo → attente → succès
           (la formule démarre à la fin de l'essai)
```

## 3. Modèle de données de la formule (application)

### 3.1 Nouvelles colonnes de `super_admin_abonnement`

| Colonne | Type | Rôle |
|---|---|---|
| `code` | string(40), unique, nullable | Identifiant stable partagé avec la vitrine (`starter`, `business`, `premium`). Indépendant de l'`id` et du titre. |
| `ordre` | unsigned int, défaut 0 | Ordre d'affichage (grille de l'app et vitrine). |
| `mise_en_avant` | bool, défaut false | Carte mise en avant (classe `selected` de la vitrine, aujourd'hui la première). |
| `afficher_vitrine` | bool, défaut false | La formule apparaît sur la vitrine (en plus d'être `vendables()`). |
| `vitrine` | JSON, nullable | Contenu de la carte, par langue (ci-dessous). |

Pas de colonne de limite contrôlée (décision D2) : `nb_espaces` et
`multi_utilisateurs` ne sont que du texte et une icône dans `vitrine`.

### 3.2 Contenu `vitrine` (JSON)

```json
{
  "icone_espaces": "home",
  "icone_utilisateurs": "user",
  "fr": {
    "nom": "Starter",
    "espaces": "1 à 10 espaces à louer",
    "utilisateurs": "01 seul utilisateur",
    "avantages": [
      {"icone": "folder-open",  "texte": "Gestion des contrats de bail"},
      {"icone": "bell",         "texte": "Tableaux de bord"},
      {"icone": "file-invoice", "texte": "Suivi des loyers et relances automatiques"},
      {"icone": "file-invoice", "texte": "Maintenance et interventions"},
      {"icone": "message",      "texte": "Support e-mail et WhatsApp"}
    ],
    "bouton": "Choisir Starter",
    "badge": null
  },
  "en": { "nom": "Starter", "espaces": "1 to 10 rental units", "...": "..." }
}
```

- Icônes : **liste blanche** des icônes disponibles dans la vitrine
  (`resources/svg/*.svg` de la vitrine), recopiée dans
  `config/vitrine.php` de l'app (`icones`) ; toute autre valeur est
  refusée à la validation.
- Langues : celles de la vitrine (`fr`, `en`) ; `fr` obligatoire, `en`
  facultatif (repli sur `fr` côté vitrine).
- Bornes : `nom` 40 car., `espaces`/`utilisateurs` 80, 1 à 8 avantages de
  120 car., `bouton` 40, `badge` 30 (ex. « Le plus choisi »). Texte brut
  uniquement (échappé à l'affichage des deux côtés).
- Cast `array` sur le modèle, ajout à `$fillable`/`$visible` avec `code`,
  `ordre`, `mise_en_avant`, `afficher_vitrine`.

### 3.3 Migration de création des formules (décision D3)

Migration `…_creer_les_formules_de_la_vitrine.php`, **idempotente** :

- pour chaque `code` (`starter` 10 000, `business` 28 000, `premium`
  59 000 XAF ; `accumulateur = 1`, `type_periode = mois`,
  `periode_grace` = valeur des formules existantes ou 3 jours, `statut = 1`,
  `est_interne = false`, `afficher_vitrine = true`, `ordre` 1-2-3,
  `mise_en_avant` sur Starter comme aujourd'hui) ;
- si une formule de ce `code` existe déjà → ne rien toucher (l'exploitant
  a pu la personnaliser) ;
- sinon, si une formule vendable de même `titre` (insensible à la casse)
  existe → lui poser le `code` et le contenu `vitrine`, **sans changer son
  prix** (journaliser l'écart s'il diffère) ;
- sinon → la créer avec le contenu fr/en recopié des fichiers
  `lang/{fr,en}/home.php` de la vitrine au 03/12/2026.
- `down()` : retire les colonnes ; ne supprime aucune formule (des
  transactions peuvent les référencer).

Les autres formules vendables existantes restent vendables dans l'app mais
`afficher_vitrine = false` : l'exploitant décide de les montrer.

### 3.4 Essai d'un mois (décision D1)

- `config/abonnement.php` : `essai_jours` défaut **30**
  (`ABONNEMENT_ESSAI_JOURS=30` dans `.env.example` et
  `docs/DEPLOIEMENT.md`). « 1 mois » = 30 jours, pour un calcul identique
  quel que soit le mois d'inscription.
- Remplacer les `14` en dur de `CreationBailleur.php:34` et `:83` par la
  seule config ; vérifier `InscriptionTest` et tout texte « 14 jours ».
- Ne s'applique qu'aux **nouvelles** inscriptions ; les essais en cours ne
  sont pas rallongés (à confirmer si l'exploitant veut l'inverse : une
  commande `abonnements:prolonger-essais --jours=16` suffirait).
- Le titre de la formule d'essai (`essai_titre`) devient « Essai gratuit
  (1 mois) » dans les deux langues.

## 4. Travaux dans l'application (`honowatech/focusrent`)

### Lot P1 : formules paramétrables pour la vitrine

- Migrations du § 3.1 et § 3.3 ; essai d'un mois (§ 3.4).
- `config/vitrine.php` : `url` (`VITRINE_URL`, défaut
  `https://focusrent.cm`), `langues` (`fr`, `en`), `icones` (liste
  blanche), `webhook_secret`.
- `AbonnementController` (`store`, `update`, `recap_*`) et vues
  `create`/`edit` : nouvel encadré **« Carte sur la vitrine »** :
  - interrupteur « Afficher sur la vitrine », `code` (alpha_dash, unique
    hors soft-deleted, non modifiable une fois la formule affichée, pour ne
    pas casser les liens), `ordre`, « Mettre en avant » ;
  - onglets **Français / English** : nom, mention d'espaces, mention
    d'utilisateurs, avantages (liste réordonnable, icône choisie dans un
    menu, ajout/suppression), texte du bouton, badge ;
  - icônes d'espaces et d'utilisateurs ;
  - **aperçu en direct** de la carte avec les couleurs de la vitrine
    (dégradé violet/orange), prix et période compris ;
  - bouton « Copier le français vers l'anglais » pour démarrer une
    traduction.
- Corrections déjà listées au lot A3 d'`ABONNEMENT.md` et indispensables
  ici : `update` ne force plus `statut = 1`, `est_interne` et
  `type_periode` contrôlés.
- Liste `Sa-abonnement` : colonnes « Vitrine » (oui/non) et « Ordre ».
- Grille de paiement de l'app (`Sc-transaction.create`) : triée par
  `ordre` puis `montant`, et affiche les mêmes avantages (même source,
  cohérence entre ce qui est vendu et ce qui est annoncé).
- Tests : validation (icône hors liste, `fr` manquant, 9 avantages, code en
  double), migration idempotente (relancée, formule renommée, prix
  différent conservé), essai de 30 jours à l'inscription, aperçu.

### Lot P2 : API publique des formules

- `GET /api/v1/formules` dans `routes/api.php`, `throttle:60,1`,
  contrôleur `Api\FormulePubliqueController@index`. Formules
  `vendables()` **et** `afficher_vitrine` **et** `code` renseigné, triées
  par `ordre` :

  ```json
  {
    "version": 1,
    "devise": "XAF",
    "essai_jours": 30,
    "durees": [1, 3, 6, 12],
    "formules": [
      {
        "code": "starter",
        "montant": 10000,
        "periode": {"nombre": 1, "unite": "mois"},
        "ordre": 1,
        "mise_en_avant": true,
        "url_souscription": "https://location.focusrent.cm/souscrire/starter",
        "icone_espaces": "home",
        "icone_utilisateurs": "user",
        "contenu": {
          "fr": {"nom": "Starter", "periode": "/mois", "espaces": "…", "utilisateurs": "…", "avantages": [{"icone": "bell", "texte": "…"}], "bouton": "Choisir Starter", "badge": null},
          "en": {"nom": "Starter", "periode": "/month", "...": "..."}
        }
      }
    ],
    "maj": "2026-12-03T10:00:00+01:00"
  }
  ```

  Aucun champ interne (`id`, `periode_grace`, `statut`, statistiques).
  `periode` traduite via `Abonnement::libelleDuree()` dans chaque langue.
- Cache applicatif (`Cache::remember`, 10 min) vidé par un
  `AbonnementObserver` (saved, deleted, restored) ; en-têtes
  `Cache-Control: public, max-age=300` et `ETag` (304 si inchangé).
- Pas d'authentification (prix publics), pas de CORS (appel serveur à
  serveur).
- Tests : forme du JSON, essai/inactives/non affichées exclues, langue
  `en` absente → repli `fr`, cache vidé à la modification, ETag.

### Lot P3 : souscription depuis la vitrine

- Route web publique `GET /souscrire/{code}` (hors
  `Check_Sa_Client_Error`, `throttle:30,1`) : valide le `code` (formule
  vendable), `duree` (`Transaction::dureeValide`), `lang` (langues de
  `config/langues.php`), `src` (liste blanche : `vitrine`) ; range
  `session(['souscription' => [...]])`, change la langue ; puis :
  - **invité** → `/register` (ou `/login` via le lien « J'ai déjà un
    compte ») ;
  - **gestionnaire connecté** → page « Votre formule » ;
  - **employé / locataire connecté** → « Demandez au propriétaire de
    votre agence » ;
  - **session de démonstration** → sortie de la démo puis `/register`
    (`hors_demo` bloque l'inscription en démo).
  - code inconnu ou formule retirée → `/register` sans formule, avec un
    message neutre.
- `/register` et `/login` : bandeau « Formule Business, 28 000 FCFA/mois.
  Votre premier mois est offert. » lu dans la session (contenu `vitrine`
  de la formule), lien « changer de formule » vers la page Tarifs de la
  vitrine.
- `RegisterController::registered()` et `LoginController::authenticated()`
  : si `session('souscription')`, la consommer (`pull`) et rediriger vers
  la page « Votre formule ».
- **Page « Votre formule »** (`/abonnement/formule`, gestionnaires) — elle
  préfigure l'étape `/abonnement/bienvenue` du lot A2 et la remplace quand
  une formule est choisie :
  - « Votre mois d'essai gratuit est actif jusqu'au 02/01/2027. »
  - récapitulatif de la formule choisie (carte identique à la vitrine) ;
  - **[Payer maintenant]** → `Sc-transaction.create?formule={id}&duree=…`,
    avec la mention « Votre formule démarrera le 02/01/2027, à la fin de
    votre essai » (calcul existant de `TransactionController::periode()`) ;
  - **[Commencer mon mois d'essai]** → `/home` ; la formule choisie reste
    proposée en premier dans « Mon abonnement » et dans le bandeau de
    fin d'essai (lot A2).
- Origine : `super_admin_client.origine` et
  `super_admin_transaction.origine` (string nullable, `vitrine`), plus
  `super_admin_client.formule_souhaitee_id` (nullable) pour que
  l'exploitant voie la formule choisie et relance avant la fin de l'essai.
- Tests : invité → inscription → essai 30 j → page « Votre formule » de
  la bonne formule → paiement simulé (`MAMONIPAY_PILOTE=simulation`) →
  `date_fin` = fin d'essai + 1 mois ; « commencer l'essai » ; connecté →
  page directe ; employé ; démo ; code inconnu ; session consommée une
  seule fois ; `duree` invalide → 1.

### Lot P4 (recommandé) : prévenir la vitrine d'un changement

Webhook sortant `POST {VITRINE_URL}/api/app/formules-modifiees`, corps
`{"maj": "…"}`, signé HMAC-SHA256 (`X-FocusRent-Signature: sha256=…`,
horodatage `X-FocusRent-Timestamp`, refus au-delà de 5 min), secret
partagé `VITRINE_WEBHOOK_SECRET`. Émis par l'`AbonnementObserver` via un
job en file (3 tentatives, attente croissante), regroupé (un seul envoi
par minute). Recommandé maintenant que l'exploitant personnalise les
cartes : il voit le résultat sur la vitrine immédiatement au lieu
d'attendre 10 min. Bouton « Rafraîchir la vitrine » dans `Sa-abonnement`
qui émet le même webhook.

Format signé (implémenté dans `App\Jobs\NotifierVitrineFormules`) :
`X-FocusRent-Signature: sha256=` + `hash_hmac('sha256', $timestamp . '.' . $corpsBrut, VITRINE_WEBHOOK_SECRET)`
en hexadécimal minuscule, où `$timestamp` est la valeur exacte de
`X-FocusRent-Timestamp` (secondes Unix) et `$corpsBrut` le corps JSON
octet pour octet (`Content-Type: application/json`) ; la vitrine compare
avec `hash_equals` et refuse au-delà de 300 s d'écart.

## 5. Travaux dans la vitrine (`honowatech/focusrent-vitrine`)

### État côté vitrine (03/12/2026)

V1, V2 et V3 sont **livrés** sur la branche `claude/festive-noether-1plnqo`
de la vitrine (76 tests, dont `FormulesTest`, `FormulesWebhookTest`,
`SyncFormulesCommandTest`). Écarts par rapport à ce qui suit :

- pas d'`If-None-Match`/ETag côté vitrine : le cache de 10 min et le
  webhook suffisent ;
- `search:index` est relancé de façon synchrone par le webhook (quelques
  millisecondes), pas en file ;
- les textes de langue n'écrivent plus aucun prix : marqueurs `:prix_min`,
  `:prix_max`, `:prix_liste`, `:tarifs`, `:essai` (titre et description
  SEO, chapeau de la page Tarifs, llms.txt) et `:formules` (FAQ),
  remplis par `Formules::remplir()` / `Formules::faqTarifs()` ;
- l'URL `url_souscription` de l'API n'est suivie que si elle pointe vers
  l'hôte de `FOCUSRENT_APP_URL` ; sinon la vitrine reconstruit
  `{app_url}/souscrire/{code}` ;
- les paramètres `utm_source`, `utm_medium`, `utm_campaign` de la visite
  sont ajoutés au lien de souscription ;
- le sélecteur de durée et le suivi des clics ne sont pas faits (le lien
  porte `data-plan="{code}"` pour un suivi ultérieur).

Contrat exact du webhook (P4 ↔ V3) : `POST {VITRINE_URL}/api/app/formules-modifiees`,
corps JSON `{"maj": "<ISO8601>"}`, en-têtes `X-FocusRent-Timestamp:
<secondes unix>` et `X-FocusRent-Signature: sha256=<hex>` où
`hex = hash_hmac('sha256', timestamp . '.' . corps_brut, secret)`.
Réponses : 204 accepté, 401 horodatage (> 300 s, passé ou futur) ou
signature invalide, 503 si `FOCUSRENT_WEBHOOK_SECRET` n'est pas configuré.

Recette de bout en bout faite le 03/12/2026 (app `claude/lucid-noether-y0yq5k`
en local, sqlite, `MAMONIPAY_PILOTE=simulation` ; vitrine branchée dessus) :
cartes servies par l'API ; clic « Choisir Business » → `/register` avec le
bandeau de la formule → page « Votre formule » (essai jusqu'à J+30) →
« Payer maintenant » → numéro MoMo → attente → succès ; `date_fin` = fin
d'essai + 1 mois, `origine = vitrine` sur le bailleur et la transaction ;
prix et badge modifiés dans l'app → vitrine à jour aussitôt par webhook
(cartes, FAQ, JSON-LD).

Déploiement de la vitrine : renseigner `FOCUSRENT_APP_URL` et
`FOCUSRENT_WEBHOOK_SECRET`, puis `php artisan focusrent:formules --refresh`
(code 1 si l'API ne répond pas) avant `npm run build` (qui relance
`search:index`).

### Lot V1 : formules lues depuis l'application

- `config/focusrent.php` : `app_url` (`FOCUSRENT_APP_URL`, défaut
  `https://location.focusrent.cm`), `formules_ttl` (600 s), `timeout`
  (3 s), `webhook_secret`. `register_url` et `demo_url` en dérivent.
- `App\Support\FocusRentApi` (façade `Http`) : `formules()` →
  `Cache::remember('focusrent.formules', ttl)` avec `If-None-Match` ; en
  cas d'échec (timeout, 5xx, JSON invalide ou `version` inconnue), renvoie
  la **dernière valeur valide** (`focusrent.formules.last`, sans
  expiration) ; journalise sans bloquer la page.
- `App\Support\Formules::pour(string $locale): array` — **seul point
  d'entrée** des vues, du SEO et de la recherche :
  1. réponse de l'API → cartes dans la langue demandée (repli `fr`) ;
  2. sinon → contenu des fichiers de langue (gardé comme **secours**, plus
     comme source).
  Prix formaté selon la langue (`10 000` / `10,000`), icône inconnue →
  icône par défaut, avantages en nombre variable.
- `pricing-plans.blade.php` réécrit : boucle sur les avantages et leurs
  icônes, badge, carte mise en avant selon `mise_en_avant`, grille à 1, 2,
  3 ou 4 colonnes selon le nombre de formules.
- Brancher `pricing.blade.php:33` (tableau comparatif), `Seo.php:243`
  (JSON-LD, prix de l'API), `SeoController.php:165` (llms.txt) et
  `SearchIndex.php:82` sur `Formules::pour()`.
- `lang/{fr,en}/home.php` : `plans` indexé par `code`, clés `whatsapp`
  des formules supprimées ; libellés génériques conservés (`currency`,
  `title`, `note`…).
- Essai : sous les cartes, « Premier mois offert, puis paiement par
  Orange Money ou MTN MoMo. Sans engagement. » avec la valeur
  `essai_jours` de l'API (30 → « 1 mois ») ; FAQ et `terms.php:63`
  mis à jour (« 1 mois d'essai gratuit »).
- Commande `php artisan focusrent:formules --refresh` (vide le cache,
  affiche la réponse) ; au déploiement, avant `search:index`.
- Tests (`Http::fake`) : rendu depuis l'API, repli dernière valeur, repli
  fichiers de langue, langue `en` absente, icône inconnue, 2 et 4
  formules, JSON-LD.

### Lot V2 : bouton « Choisir » vers la souscription

- Bouton → `url_souscription?duree=1&lang={locale}&src=vitrine`, même
  onglet ; texte = `bouton` de la carte.
- Sélecteur de durée (1, 3, 6, 12 mois, `durees` de l'API) sur la page
  Tarifs : facultatif pour la première livraison.
- Le lien WhatsApp **« Plus de 120 espaces à louer ? »** reste (devis sur
  mesure), comme les CTA « Demander une démo ».
- Suivi du clic « formule choisie » dans le suivi des visites existant
  (`page_views`, ou table `plan_clicks`), visible dans l'admin Visites.
- Secours : si l'API n'a jamais répondu, le bouton pointe quand même vers
  `{app_url}/souscrire/{code}` (l'app sait traiter un code inconnu).

### Lot V3 (avec P4) : réception du webhook

`POST /api/app/formules-modifiees`, hors CSRF, `throttle:30,1`, vérifie
horodatage et signature (`hash_equals`), vide `focusrent.formules`,
relance `search:index` en file, répond 204. Tests : signature valide,
invalide, périmée.

## 6. Ordre et déploiement

| Étape | Dépôt | Dépend de | Effet visible |
|---|---|---|---|
| P1 formules paramétrables + création des 3 formules + essai 1 mois | app | — | Encadré « Carte sur la vitrine » dans Sa-abonnement ; nouveaux inscrits : 30 j |
| P2 API `/api/v1/formules` | app | P1 | — |
| **Personnalisation par l'exploitant** | app (interface) | P1 | — |
| V1 vitrine lit l'API (bouton encore WhatsApp) | vitrine | P2 en production | Cartes pilotées par l'app ; mention « 1 mois offert » |
| P3 `/souscrire/{code}` + page « Votre formule » | app | P1 | — |
| V2 bouton vers la souscription | vitrine | P3 en production | Fin du WhatsApp sur les formules |
| P4 / V3 webhook | les deux | P2 / V1 | Mise à jour immédiate |

Chaque étape se déploie seule. Variables à ajouter : app
`ABONNEMENT_ESSAI_JOURS=30`, `VITRINE_URL`, `VITRINE_WEBHOOK_SECRET` ;
vitrine `FOCUSRENT_APP_URL`, `FOCUSRENT_WEBHOOK_SECRET` (même valeur).

## 7. Recette de bout en bout

Préproduction, app en `MAMONIPAY_PILOTE=simulation` :

1. Après `migrate` : Starter, Business et Premium existent, affichées sur
   la vitrine avec le contenu actuel ; relancer la migration ne change
   rien.
2. L'exploitant modifie le prix, un avantage et son icône, ajoute un badge
   et un 6ᵉ avantage sur Business → vitrine à jour (immédiatement avec P4,
   sinon ≤ 10 min), fr et en, JSON-LD compris.
3. Il masque Premium de la vitrine → la vitrine montre 2 cartes ; Premium
   reste payable dans l'app.
4. App coupée → la vitrine affiche les dernières cartes connues, sans
   erreur.
5. Visiteur anonyme → « Choisir Business » → inscription avec bandeau
   → page « Votre formule », essai jusqu'à J+30 → « Payer maintenant »
   → numéro de test → attente → succès → `date_fin` = J+30 + 1 mois,
   `origine = vitrine`.
6. Même parcours avec « Commencer mon mois d'essai » → `/home`, essai de
   30 j, Business proposée en premier dans « Mon abonnement ».
7. Bailleur déjà connecté → « Choisir Premium » → page « Votre formule »
   directe. Employé → message « Demandez au propriétaire ».
8. `/en/tarifs` → cartes en anglais → app en anglais.
9. Essai réel à petit montant avec le compte marchand MamoniPay (encore à
   obtenir, décision n° 6 d'`ABONNEMENT.md`).

## 8. Points encore ouverts

| # | Question | Proposition |
|---|---|---|
| O1 | Rallonger à 30 j les essais de 14 j en cours ? | Non par défaut ; commande ponctuelle si souhaité. |
| O2 | Le paiement immédiat pendant l'essai démarre-t-il à la fin de l'essai ou tout de suite (essai perdu) ? | À la fin de l'essai (comportement actuel de `ReglementAbonnement`, plus juste pour le client). |
| O3 | Paiement intégré directement à la vitrine, plus tard ? | Pas avant d'avoir mesuré l'abandon du parcours actuel (origine `vitrine` + clics). |

## 9. État côté application (03/12/2026)

P1, P2, P3 et P4 sont livrés (branche `claude/lucid-noether-y0yq5k`,
fusionnée dans `main`). Suite complète : 1120 tests verts.

| Lot | Livré | Fichiers principaux |
|---|---|---|
| P1 | Colonnes `code`, `ordre`, `mise_en_avant`, `afficher_vitrine`, `vitrine` ; Starter / Business / Premium créées par migration idempotente ; essai de 30 jours (« Essai gratuit (1 mois) », l'ancienne formule « Essai gratuit » est renommée, pas doublée) ; encadré « Carte sur la vitrine » avec aperçu en direct, onglets fr/en, copie fr → en, code verrouillé une fois affiché ; `update` ne force plus `statut` ; grille de paiement triée par `ordre` et affichant les mêmes cartes | `app/Support/FormulesVitrine.php` (seule source de la forme du JSON), `config/vitrine.php`, `AbonnementController`, vues `superadmin/pages/abonnement/_carte*.blade.php` |
| P2 | `GET /api/v1/formules` (`api.formules`), cache 10 min vidé par `AbonnementObserver`, `ETag` / 304, `Cache-Control: public, max-age=300`, `throttle:60,1` | `Api\FormulePubliqueController`, `Services\Vitrine\CatalogueFormules` |
| P3 | `GET /souscrire/{code}` ; bandeau sur `/register` et `/login` ; page « Votre formule » (`/abonnement/formule`) ; page « Demandez au propriétaire » ; `origine` et `formule_souhaitee_id` sur le client, `origine` sur la transaction ; la formule souhaitée passe en tête de la grille | `SouscriptionVitrineController`, `Services\SouscriptionVitrine`, `resources/views/abonnement/` |
| P4 | Webhook signé (`timestamp.corps`, HMAC-SHA256) ; bouton « Rafraîchir la vitrine » (`Sa-abonnement.rafraichir_vitrine`) | `Jobs\NotifierVitrineFormules`, `SuperAdmin\VitrineController` |

Écarts et précisions par rapport au plan :

- Liste blanche des icônes = les 28 fichiers `resources/svg/*.svg` de la
  vitrine (communiquée par la session vitrine), dans `config/vitrine.php`.
- `contenu.en` est toujours présent, complété champ par champ par le
  français quand l'exploitant n'a pas traduit.
- En file `sync` (production actuelle), chaque modification de formule
  envoie un webhook ; le regroupement « un par minute » ne joue qu'avec
  une vraie file. Une vitrine injoignable ne bloque jamais
  l'enregistrement (journalisé).
- Les textes créés par la migration sont les chaînes exactes des
  fichiers de langue de la vitrine (communiquées par la session vitrine).
- Test de bout en bout réussi par la session vitrine (app locale,
  `MAMONIPAY_PILOTE=simulation`) : clic « Choisir Business » →
  inscription → « Votre formule » → paiement → `date_fin` = fin d'essai
  + 1 mois, `origine = vitrine` ; modification en base → webhook reçu,
  vitrine à jour aussitôt.
- Restauration de l'instantané de données (`InstantaneDonnees`) : les
  trois formules posées par migration cèdent la place à l'instantané puis
  sont reposées.

À faire au déploiement : `php artisan migrate`, puis
`ABONNEMENT_ESSAI_JOURS=30`, `VITRINE_URL`, `VITRINE_WEBHOOK_SECRET`
(même valeur que `FOCUSRENT_WEBHOOK_SECRET` de la vitrine) dans `.env`.

## 10. Relevé annuel des loyers : l'exemple de la vitrine (26/12/2026)

La vitrine montre un **exemple** du relevé annuel des loyers de
l'application, à données fictives, pour rendre la fonction concrète
(argument de janvier, au moment des déclarations).

### Côté application

Fonction « Relevé annuel » (menu Finances › Relevé annuel), fusionnée dans
`main` le 26/12/2026 (commit `37a80fa`), **pas encore déployée** : routes
`releve_annuel.index`, `.csv`, `.pdf` (`/releve-annuel?annee=AAAA`),
`App\Services\ReleveAnnuel`, `ReleveAnnuelController`, définitions et
limites dans `docs/RELEVE_ANNUEL.md`. Les exports sont fermés aux
visiteurs de la démonstration publique.

### Côté vitrine

Branche `claude/exemple-bilan-annuel-c9f7a2` (commit `ea038f1`), non poussée :

| Élément | Où |
|---|---|
| Fichiers d'exemple (fr, en) | `public/exemples/exemple-releve-annuel-2026{,-en}.{pdf,csv}`, publiés octet pour octet (`.gitattributes`) |
| Page d'aperçu | `/exemple-releve-annuel` et `/en/exemple-releve-annuel` (`resources/views/releve.blade.php`) : tableaux lus dans le CSV publié par `App\Support\ReleveExemple`, liens de téléchargement, définitions |
| Article | `impots-loyers-proprietaire-cameroun.md` : description du relevé dans le bloc « Des chiffres prêts pour votre déclaration » et bouton « Voir un exemple de bilan annuel » |
| Accueil | fonctionnalité « Tableaux de bord et relevé annuel » (`lang/{fr,en}/home.php`) |
| Tests | `tests/Feature/ReleveExempleTest.php` |

Les fichiers sont **produits par l'application**, jamais redessinés : le
générateur de la vitrine (`docs/exemple-releve-annuel/ExempleReleveAnnuelTest.php`,
mode d'emploi dans le `README.md` voisin) s'exécute dans une copie de
l'application, crée l'agence fictive « Les Manguiers Immobilier » dans la
base SQLite en mémoire des tests, appelle `releve_annuel.csv` et
`releve_annuel.pdf` et enregistre les réponses. Langue choisie par la clé
de session `langue` (`config('langues.session')`).

### Ce qui lie les deux dépôts

- **Format du CSV** : la page de la vitrine lit le CSV par position (trois
  blocs séparés d'une ligne vide, montants dans l'ordre de
  `ReleveAnnuel::MONTANTS`, BOM, « ; », CRLF). Changer ce format dans
  l'application impose de régénérer l'exemple et d'adapter
  `ReleveExemple` ; `ReleveExempleTest` le signale.
- **Calcul et mise en page** : si l'application change le calcul ou le
  PDF, régénérer l'exemple (et mettre à jour les totaux attendus du
  générateur).
- **Définitions** : les textes de la vitrine (`lang/{fr,en}/releve.php`,
  `cta_text` de l'article) reprennent `docs/RELEVE_ANNUEL.md`. Une
  définition qui change (attendu, reçu, écart, impayé, net encaissé) se
  reporte sur la vitrine.
- **Ordre de déploiement** : l'application d'abord, la vitrine ensuite. La
  vitrine ne contient aucun lien vers `location.focusrent.cm/releve-annuel`,
  mais elle décrit le menu Finances › Relevé annuel, qui n'existe qu'après
  le déploiement de `37a80fa`.
- **Démonstration** : pas de lien vers le relevé de la démo publique (exports
  fermés, et les données de l'agence de démonstration ne donnent pas un
  relevé crédible) ; l'exemple statique en tient lieu.
