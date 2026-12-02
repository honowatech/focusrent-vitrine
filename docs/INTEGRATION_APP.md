# Intégration vitrine ↔ application Focus Rent

Plan du 02/12/2026. Objectif : les formules affichées sur la vitrine sont
**celles de l'application**, et « Choisir une formule » **déclenche la
souscription et le paiement** au lieu d'ouvrir WhatsApp.

Dépôts : `honowatech/focusrent-vitrine` (ce dépôt, `focusrent.cm`) et
`honowatech/focusrent` (l'application, `location.focusrent.cm`).

## 1. État des lieux

### Vitrine

| Élément | Où | Constat |
|---|---|---|
| Formules | `lang/{fr,en}/home.php` → `pricing.plans` | Codées en dur : Starter 10 000, Business 28 000, Premium 59 000 FCFA/mois, avec espaces, utilisateurs, avantages. |
| Bouton « Choisir X » | `resources/views/components/pricing-plans.blade.php:19` | Lien `wa.me` avec un message prérempli. |
| Prix réutilisés | `app/Support/Seo.php:230` (JSON-LD `Offer`), `SeoController.php:165` (llms.txt), `SearchIndex.php:82` | Lisent `price_value` dans les fichiers de langue. |
| Liens vers l'app | `lang/*/site.php` : `register_url`, `demo_url` | URL absolues `https://location.focusrent.cm/...`. |

### Application (déjà en place, voir `docs/ABONNEMENT.md` de l'app)

- Formules en base : `super_admin_abonnement` (`titre`, `montant`,
  `accumulateur` × `type_periode`, `periode_grace`, `statut`,
  `est_interne`), scope `Abonnement::vendables()`, gérées par l'exploitant
  sur `/superadmin/Sa-abonnement`.
- Inscription `/register` → `CreationBailleur::creer()` pose un **essai
  gratuit de 14 jours**.
- Paiement **MamoniPay (PayMe)** : grille `Sc-transaction.create`, puis
  `?formule={id}&duree={1|3|6|12}` = récapitulatif + numéro Mobile Money,
  `store` → push sur le téléphone → page d'attente `Sc-transaction.attente`
  → crédit idempotent (`ReglementAbonnement`). **Exige une session.**
- `routes/api.php` : seulement les callbacks de paiement ; aucune API
  publique de lecture. Sanctum est installé.
- Les formules ne portent **aucune limite** (espaces, utilisateurs) : la
  décision n° 5 d'`ABONNEMENT.md` les a laissées hors périmètre.

## 2. Principe retenu

> **La vitrine affiche, l'application encaisse.**

La vitrine ne détient aucun secret de paiement, ne crée pas de compte et ne
touche pas à l'argent. Elle :

1. **lit** les formules vendables par une API publique en lecture seule de
   l'application (prix, durées, identifiant stable) et les fusionne avec
   son contenu marketing (avantages, icônes, traductions) ;
2. **envoie** le visiteur qui choisit une formule vers une URL de
   souscription de l'application, porteuse de la formule et de la durée ;
3. l'application **mémorise l'intention**, fait s'inscrire (ou se
   connecter) le visiteur, puis l'amène **directement** au récapitulatif
   de paiement de la formule choisie, déjà existant.

Pourquoi pas un paiement directement sur la vitrine (saisie du numéro
MoMo sur `focusrent.cm`, appel serveur à serveur) : il faudrait créer le
compte bailleur depuis la vitrine (courriel, mot de passe), dupliquer la
validation, la page d'attente et le suivi des statuts, et partager un
secret entre les deux serveurs. Le parcours « handoff » réutilise 100 % du
tunnel MamoniPay testé (≈ 60 tests) et garde un seul endroit où l'argent
est traité. Une version « paiement intégré » reste possible plus tard
(§ 7).

```
Vitrine (focusrent.cm)                       Application (location.focusrent.cm)
───────────────────────                      ────────────────────────────────────
 GET /api/v1/formules  ───────────────────▶  FormulePubliqueController (cache 10 min)
   ◀── JSON [code, titre, montant, durées]

 Carte « Business » ── clic ──▶  GET /souscrire/business?duree=1&lang=fr&src=vitrine
                                   │ session['souscription'] = {formule, durée, src}
                                   ├─ invité  → /register (bandeau « Formule Business »)
                                   │             → après inscription ↓
                                   └─ connecté ↓
                                 Sc-transaction.create?formule=ID&duree=1
                                   → numéro MoMo → push → attente → succès
```

## 3. Correspondance des formules

### 3.1 Identifiant stable : `code`

Le `titre` est modifiable et traduisible, l'`id` diffère entre local,
préproduction et production. On ajoute à `super_admin_abonnement` une
colonne **`code`** (slug unique, nullable, ex. `starter`, `business`,
`premium`), saisie par l'exploitant dans le formulaire de formule.

La vitrine indexe son contenu marketing par ce même `code` :

```php
// lang/fr/home.php
'plans' => [
    'starter'  => ['name' => 'Starter',  'units' => '1 à 10 espaces à louer', 'features' => [...], ...],
    'business' => [...],
    'premium'  => [...],
],
```

### 3.2 Qui fait foi

| Donnée | Source | Repli si l'API ne répond pas |
|---|---|---|
| Liste des formules affichées, ordre | **Application** (`vendables()` + `code` renseigné) | Formules des fichiers de langue |
| Prix, devise, périodicité, durées proposées | **Application** | `price_value` des fichiers de langue (dernière valeur connue en cache) |
| Nom commercial, avantages, icônes, nb d'espaces, utilisateurs | **Vitrine** (traductions fr/en) | — |
| Formule sans contenu vitrine | Affichée avec le titre de l'app et des avantages génériques (ou masquée : à trancher, décision D3) | — |

### 3.3 À aligner dans l'application avant la mise en ligne

Créer (ou renommer) en production trois formules vendables mensuelles :
`starter` 10 000, `business` 28 000, `premium` 59 000 XAF,
`accumulateur = 1`, `type_periode = mois`. Désactiver les autres formules
vendables, ou leur donner un `code` si la vitrine doit les montrer.

## 4. Travaux dans l'application (`honowatech/focusrent`)

### Lot P1 : API publique des formules

- Migration : `super_admin_abonnement.code` (string 40, unique, nullable)
  + `ordre` (int, défaut 0) — `ordre` est déjà prévu au lot A3 ; ajouter
  `code` à `$fillable`/`$visible`, au formulaire et à la validation
  (`alpha_dash`, unique hors soft-deleted) d'`AbonnementController`.
- Route `GET /api/v1/formules` (dans `routes/api.php`, `throttle:60,1`),
  contrôleur `Api\FormulePubliqueController@index` :

  ```json
  {
    "version": 1,
    "devise": "XAF",
    "essai_jours": 14,
    "durees": [1, 3, 6, 12],
    "formules": [
      {
        "code": "business",
        "titre": "Business",
        "montant": 28000,
        "periode": {"nombre": 1, "unite": "mois", "libelle": "1 mois"},
        "ordre": 2,
        "url_souscription": "https://location.focusrent.cm/souscrire/business"
      }
    ],
    "maj": "2026-12-02T10:00:00+01:00"
  }
  ```

  Seules les formules `vendables()` avec un `code` ; aucun champ interne
  (`id`, `periode_grace`, statistiques). Réponse en cache
  (`Cache::remember`, 10 min), vidé par un observer sur `Abonnement`
  (création, mise à jour, suppression). En-têtes `Cache-Control: public,
  max-age=300` et `ETag`.
- Pas d'authentification : ce sont des prix publics. Pas de CORS
  nécessaire, la vitrine appelle côté serveur.
- Tests : forme du JSON, essai et formules inactives exclus, formule sans
  `code` exclue, cache vidé à la modification.

### Lot P2 : URL de souscription et reprise après inscription

- Route web publique `GET /souscrire/{code}` (hors `Check_Sa_Client_Error`,
  `throttle`) : valide `code` (formule vendable), `duree`
  (`Transaction::dureeValide`), `lang` (langues de `config/langues.php`),
  `src` (liste blanche : `vitrine`) ; range
  `session(['souscription' => [...]])` ; puis :
  - **invité** → `/register` (ou `/login` si `?compte=1`) ;
  - **connecté gestionnaire** → `Sc-transaction.create?formule={id}&duree=…` ;
  - **connecté employé / locataire** → page « Demandez au propriétaire » ;
  - **session démo** → sortie de la démo puis `/register` (le middleware
    `hors_demo` bloque l'inscription en démo).
- `/register` et `/login` : bandeau « Vous avez choisi la formule
  Business — 28 000 FCFA/mois » lu dans la session, lien « changer ».
- Après inscription (`RegisterController::registered()`) et après
  connexion (`LoginController::authenticated()`) : si
  `session('souscription')` existe, la consommer (`pull`) et rediriger vers
  le récapitulatif de paiement ; sinon comportement actuel.
- **Articulation avec l'essai gratuit** (décision D1) : l'essai reste posé
  à l'inscription ; le paiement immédiat **prolonge** à partir de la fin
  de l'essai (`ReglementAbonnement` ne raccourcit jamais `date_fin`). Le
  récapitulatif doit l'afficher : « Votre formule démarre le 16/12/2026,
  à la fin de vos 14 jours d'essai ». Le bouton « Plus tard, commencer
  l'essai » mène à `/home`.
- Origine : colonne `super_admin_transaction.origine` (nullable,
  `vitrine`) et `super_admin_client.origine` posées depuis la session, pour
  mesurer la conversion côté exploitant.
- S'appuie sur le lot A2 prévu (`/abonnement/bienvenue`) : si A2 est fait
  avant, la redirection après inscription saute l'étape de bienvenue
  quand une formule est déjà choisie.
- Tests : invité → inscription → récapitulatif de la bonne formule ;
  connecté → récapitulatif direct ; code inconnu / formule retirée →
  grille ; durée invalide → 1 ; employé ; démo ; la session n'est
  consommée qu'une fois.

### Lot P3 (optionnel) : prévenir la vitrine d'un changement de prix

Webhook sortant `POST https://focusrent.cm/api/app/formules-modifiees`,
signé HMAC-SHA256 (`X-FocusRent-Signature`, secret partagé
`VITRINE_WEBHOOK_SECRET`), déclenché par l'observer de P1 (job en file,
3 tentatives). Sans P3, la vitrine se met à jour au plus tard à
l'expiration de son cache (10 min) : P3 n'est utile que si ce délai gêne.

## 5. Travaux dans la vitrine (ce dépôt)

### Lot V1 : client de l'API et fusion des formules

- `config/focusrent.php` :
  `app_url` (`FOCUSRENT_APP_URL`, défaut `https://location.focusrent.cm`),
  `formules_ttl` (600 s), `timeout` (3 s), `webhook_secret`.
  `register_url` et `demo_url` de `lang/*/site.php` en dérivent.
- `App\Support\FocusRentApi` (façade `Http`) : `formules()` →
  `Cache::remember('focusrent.formules', ttl)` ; en cas d'échec (timeout,
  5xx, JSON invalide), renvoie la **dernière valeur connue** (clé
  `focusrent.formules.last`, sans expiration) puis, à défaut, `null` ;
  journalise l'échec sans bloquer la page.
- `App\Support\Formules::pour(string $locale): array` : fusionne les
  formules de l'API (prix, période, URL) avec le contenu marketing indexé
  par `code` ; si l'API est muette, renvoie les formules des fichiers de
  langue telles qu'aujourd'hui. **Seul point d'entrée** pour les vues, le
  SEO et la recherche.
- Remplacer les lectures directes de `__('home.pricing.plans')` :
  `pricing-plans.blade.php`, `pricing.blade.php:33` (tableau comparatif),
  `Seo.php:243`, `SeoController.php:165`, `SearchIndex.php:82`.
- Restructurer `lang/{fr,en}/home.php` → `plans` indexé par `code`,
  supprimer les clés `whatsapp` des formules.
- Formatage du prix : `number_format($montant, 0, ',', ' ')` en fr,
  `','` en en ; période depuis `periode.libelle` traduite.
- Commande `php artisan focusrent:formules --refresh` (vide le cache et
  affiche ce que l'API renvoie) ; à lancer au déploiement. Penser à
  `search:index`, qui indexe les prix au build.
- Tests (`Http::fake`) : fusion, repli sur la dernière valeur, repli sur
  les fichiers de langue, formule sans contenu vitrine, formatage fr/en,
  JSON-LD avec le prix de l'API.

### Lot V2 : bouton « Choisir » vers la souscription

- `pricing-plans.blade.php` : le bouton pointe vers
  `url_souscription?duree=1&lang={locale}&src=vitrine` (+ `utm_*` si
  présents dans la session de visite), `target` identique au bouton
  « Créer un compte » du menu.
- Sélecteur de durée (1, 3, 6, 12 mois) sur la page Tarifs si l'app
  propose plusieurs durées (`durees` de l'API) ; prix total affiché,
  calculé à partir du montant mensuel. Facultatif pour la première
  livraison.
- Mention sous les cartes : « 14 jours d'essai gratuit, puis paiement par
  Orange Money ou MTN MoMo » (valeur `essai_jours` de l'API).
- Le lien WhatsApp **« Plus de 120 espaces à louer ? »** reste : c'est un
  devis sur mesure, pas une formule. Les CTA « Demander une démo »
  (`pricing.blade.php:105`, `about.blade.php:92`) aussi.
- Suivi : enregistrer le clic (« formule choisie : business ») dans le
  suivi existant (`RecordPageView` / table `page_views` ou nouvelle table
  `plan_clicks`) et l'afficher dans l'admin Visites.
- Mode secours : si `formules()` renvoie `null` **et** que l'option
  `FOCUSRENT_CTA_SECOURS=whatsapp` est active, le bouton revient au lien
  WhatsApp actuel ; sinon il pointe vers `/souscrire/{code}` (l'app
  saura répondre même si son API a été lente).

### Lot V3 (si P3) : réception du webhook

- `POST /api/app/formules-modifiees` hors CSRF, `throttle:30,1`, vérifie
  la signature (`hash_equals`), vide `focusrent.formules`, relance
  `search:index` en file. Répond 204.

## 6. Ordre, déploiement, vérifications

| Étape | Dépôt | Dépend de |
|---|---|---|
| P1 API formules + `code` | app | — |
| Saisie des codes `starter`/`business`/`premium` en production | app (exploitant) | P1 |
| V1 client + fusion (bouton encore WhatsApp) | vitrine | P1 déployé |
| P2 `/souscrire/{code}` + reprise après inscription | app | P1 |
| V2 bouton vers `/souscrire` | vitrine | P2 déployé |
| P3 / V3 webhook | les deux | facultatif |

Chaque étape est déployable seule : V1 ne change rien de visible si les
prix concordent ; V2 n'est activé qu'une fois P2 en ligne.

Recette de bout en bout (préproduction avec `MAMONIPAY_PILOTE=simulation`
dans l'app) :

1. Modifier le prix de Business dans l'app → visible sur la vitrine en
   moins de 10 min (ou immédiatement avec P3), JSON-LD compris.
2. Couper l'app → la vitrine affiche les derniers prix connus, sans
   erreur.
3. Visiteur anonyme → « Choisir Business » → inscription avec bandeau →
   récapitulatif Business 1 mois → numéro de test → page d'attente →
   succès → `date_fin` = fin d'essai + 1 mois, `origine = vitrine`.
4. Bailleur déjà connecté → « Choisir Premium » → récapitulatif direct.
5. Anglais : `/en/tarifs` → `lang=en` → app en anglais.
6. Essai réel avec un petit montant sur le compte marchand MamoniPay
   (encore à obtenir, décision n° 6 d'`ABONNEMENT.md` de l'app).

## 7. Décisions à prendre

| # | Question | Proposition |
|---|---|---|
| D1 | Formule choisie sur la vitrine : payer tout de suite ou essai d'abord ? | Essai posé à l'inscription **et** paiement proposé tout de suite (non bloquant), la formule démarrant à la fin de l'essai. Alternative : sans essai quand une formule est choisie. |
| D2 | Limites des formules (10 / 50 / 120 espaces, 1 seul utilisateur pour Starter) | Aujourd'hui annoncées par la vitrine mais **non appliquées** par l'app. À ajouter dans l'app (`max_espaces`, `max_utilisateurs` sur la formule, contrôle à la création d'un local / d'un utilisateur) et à exposer dans l'API ; la vitrine les afficherait alors depuis l'API. Chantier séparé, mais à trancher avant de vendre en libre-service. |
| D3 | Formule vendable dans l'app sans contenu vitrine | Ne l'afficher que si elle a un `code` **et** un contenu dans la vitrine. |
| D4 | Ouvrir l'app dans un nouvel onglet ? | Même onglet pour la souscription (moins d'abandons), contrairement au bouton du menu. |
| D5 | Paiement intégré à la vitrine plus tard ? | Pas avant d'avoir mesuré l'abandon sur le parcours actuel ; il exigerait une API authentifiée de création de compte et d'initiation de paiement côté app. |
| D6 | Domaine de la session | Les deux sites sont sur des sous-domaines différents : aucun partage de cookie n'est nécessaire, l'intention passe dans l'URL. |
