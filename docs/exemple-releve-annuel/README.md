# Exemple de relevé annuel des loyers

Fichiers publiés : `public/exemples/exemple-releve-annuel-2026.{pdf,csv}`
(français) et `…-2026-en.{pdf,csv}` (anglais). La page
`/exemple-releve-annuel` (`resources/views/releve.blade.php`) lit le CSV
publié (`App\Support\ReleveExemple`) : ses tableaux sont toujours ceux des
fichiers.

Ils sont produits par l'application Focus Rent elle-même (dépôt
`honowatech/focusrent`, fonction « Relevé annuel », `docs/RELEVE_ANNUEL.md`
de l'application), jamais redessinés à la main : le générateur
[`ExempleReleveAnnuelTest.php`](ExempleReleveAnnuelTest.php) crée une agence
fictive dans la base SQLite en mémoire des tests, puis appelle les routes
`releve_annuel.csv` et `releve_annuel.pdf` et enregistre leurs réponses.

## Données

« Les Manguiers Immobilier (exemple fictif) », année 2026 arrêtée au
31 décembre, sept locaux et huit baux, tout inventé (locataires désignés par
un prénom et une initiale ou une raison sociale imaginaire, aucun téléphone,
aucune adresse) :

| Local | Loyer | Particularité en 2026 |
|---|---|---|
| A01 studio meublé | 60 000 | novembre payé à moitié (impayé 30 000) |
| A02 appartement 2 ch. | 120 000 | régulier |
| A03 appartement 3 ch. | 180 000 | décembre payé en partie (impayé 80 000) |
| B01 boutique | 150 000 | octobre payé le 4 novembre |
| B02 bureau | 250 000 | locataire entreprise, précompte de 10 % retenu |
| C01 chambre | 35 000 | un bail résilié au 1er avril, un nouveau bail le 1er mai (deux mois d'avance) |
| C02 chambre | 35 000 | régulier |

Totaux attendus (vérifiés par le générateur avant d'écrire) : attendu
9 925 000, reçu 9 815 000, écart 110 000, impayé 110 000, précompte 300 000,
net encaissé 9 515 000 FCFA.

## Régénérer

Ne rien écrire dans le dépôt de l'application : travailler dans une copie.

```powershell
$app  = "C:\Users\DELL\dev\Focus Rent"
$copy = "$env:TEMP\focusrent-releve"
robocopy $app $copy /E /XJ /MT:16 /XD .git .claude node_modules logs docs /XF *.log .env .env.* *.sqlite
Copy-Item docs\exemple-releve-annuel\ExempleReleveAnnuelTest.php "$copy\tests\Feature\"
New-Item -ItemType Directory -Force "$copy\sortie"
$env:APP_KEY = "base64:" + [Convert]::ToBase64String((1..32 | ForEach-Object { Get-Random -Maximum 256 }))
$env:EXEMPLE_SORTIE = "$copy\sortie"
Push-Location $copy; C:\xampp\php\php.exe vendor\bin\phpunit --filter ExempleReleveAnnuelTest; Pop-Location
Copy-Item "$copy\sortie\*" public\exemples\
```

Le générateur fige l'horloge au 31/12/2026 à 18 h ; le PDF porte « Édité le
31/12/2026 ». Si l'application change le calcul ou la mise en page du relevé,
régénérer, puis lancer les tests de la vitrine (`ReleveExempleTest` vérifie
que les totaux du CSV se recoupent). Si les totaux changent, mettre à jour
`TOTAUX` dans le générateur et le tableau ci-dessus.

Les fichiers sont publiés octet pour octet (`.gitattributes` : BOM et CRLF
du CSV conservés).
