<?php

namespace Tests\Feature;

use App\Models\Contrat;
use App\Models\Local;
use App\Models\User;
use App\Models\VersementsLocataire;
use App\Services\ReleveAnnuel;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreeUnBailleur;
use Tests\TestCase;

/**
 * GÉNÉRATEUR de l'exemple de relevé annuel publié sur la vitrine
 * (public/exemples/). Ce fichier vit dans le dépôt de la VITRINE
 * (docs/exemple-releve-annuel/) mais s'exécute dans une COPIE de
 * l'application Focus Rent : mode d'emploi dans docs/EXEMPLE_RELEVE_ANNUEL.md.
 *
 * Il ne dessine rien : il crée une agence fictive dans une base SQLite en
 * mémoire, puis appelle les vraies routes /releve-annuel/csv et
 * /releve-annuel/pdf de l'application et enregistre leurs réponses.
 *
 * Tout est inventé : agence, locaux, locataires (prénom et initiale, ou
 * raison sociale imaginaire), montants. Aucun téléphone, aucune adresse.
 *
 * Nous sommes le 31 décembre 2026, 18 h : l'année est complète.
 */
class ExempleReleveAnnuelTest extends TestCase
{
    use RefreshDatabase;
    use CreeUnBailleur;

    private const ARRETE = '2026-12-31 18:00:00';

    /** Ce que l'exemple doit donner, vérifié avant d'écrire les fichiers. */
    private const TOTAUX = [
        'attendu' => 9925000, 'recu' => 9815000, 'ecart' => 110000, 'impaye' => 110000,
        'precompte' => 300000, 'tva' => 0, 'penalite' => 0, 'net' => 9515000,
    ];

    private const TEXTES = [
        'fr' => [
            'agence'  => 'Les Manguiers Immobilier (exemple fictif)',
            'adresse' => 'Document d’exemple : agence, locataires et montants inventés',
            'locaux'  => [
                'A01' => 'Studio meublé', 'A02' => 'Appartement 2 chambres', 'A03' => 'Appartement 3 chambres',
                'B01' => 'Boutique sur rue', 'B02' => 'Bureau, 1er étage', 'C01' => 'Chambre moderne', 'C02' => 'Chambre moderne',
            ],
        ],
        'en' => [
            'agence'  => 'Les Manguiers Immobilier (fictional example)',
            'adresse' => 'Sample document: invented agency, tenants and amounts',
            'locaux'  => [
                'A01' => 'Furnished studio', 'A02' => '2-bedroom apartment', 'A03' => '3-bedroom apartment',
                'B01' => 'Street-front shop', 'B02' => 'Office, 1st floor', 'C01' => 'Modern room', 'C02' => 'Modern room',
            ],
        ],
    ];

    /**
     * Un bail par ligne : local, loyer, locataire, début, mois d'avance payés
     * à la signature, puis les particularités de 2026.
     *   fin       : jour de la résiliation (exclu)
     *   precompte : taux retenu par un locataire entreprise
     *   partiel   : mois réglé en partie seulement (AAAA-MM => somme versée)
     *   retard    : mois réglé le mois suivant (AAAA-MM => date du versement)
     */
    private const BAUX = [
        ['A01', 60000,  'Solange M.',                   '2025-03-01', 2, 'partiel' => ['2026-11' => 30000]],
        ['A02', 120000, 'Brice T.',                     '2024-09-05', 2],
        ['A03', 180000, 'Clarisse et Hervé N.',         '2025-01-10', 2, 'partiel' => ['2026-12' => 100000]],
        ['B01', 150000, 'Pressing Bel Éclat',           '2025-06-01', 3, 'retard' => ['2026-10' => '2026-11-04']],
        ['B02', 250000, 'Cabinet Horizon Conseil SARL', '2025-02-01', 3, 'precompte' => 10],
        ['C01', 35000,  'Ornella B.',                   '2025-08-01', 2, 'fin' => '2026-04-01'],
        ['C01', 35000,  'Junior K.',                    '2026-05-01', 2],
        ['C02', 35000,  'Patrick E.',                   '2025-10-15', 2],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse(self::ARRETE));
    }

    public function test_exemple_en_francais(): void
    {
        $this->produire('fr');
    }

    public function test_exemple_en_anglais(): void
    {
        $this->produire('en');
    }

    private function produire(string $langue): void
    {
        $sortie = getenv('EXEMPLE_SORTIE') ?: sys_get_temp_dir();
        $textes = self::TEXTES[$langue];

        $this->creerUnBailleur(['client' => $textes['agence']]);
        $this->client->forceFill(['adresse' => $textes['adresse'], 'telephone' => null])->save();

        // Le bail et le local du trait ne servent pas : l'exemple a les siens.
        // Le local sert de modèle (colonnes obligatoires), comme dans ReleveAnnuelTest.
        $modele = $this->local->replicate();
        VersementsLocataire::withoutGlobalScopes()->delete();
        Contrat::withoutGlobalScopes()->delete();
        Local::withoutGlobalScopes()->delete();

        $locaux = [];
        foreach (self::BAUX as $numero => $bail) {
            [$code, $loyer, $nom, $debut, $avance] = $bail;

            $locaux[$code] ??= $this->local($modele, $code, $textes['locaux'][$code], $loyer);
            $contrat = $this->contrat($numero + 1, $locaux[$code], $nom, $loyer, $debut, $avance, $bail['fin'] ?? null);
            $this->payer($contrat, $bail);
        }

        app()->setLocale($langue);
        $this->actingAs($this->gestionnaire);

        $releve = app(ReleveAnnuel::class)->pour(2026);
        $this->assertSame(self::TOTAUX, $releve['totaux']);
        $this->assertSame(0, $releve['anterieur']);
        $this->assertSame('2026-12-31', $releve['arrete_le']->toDateString());
        $this->assertCount(7, $releve['espaces']);

        // Comme le sélecteur de langue de l'application (LangueController).
        $session = [config('langues.session', 'langue') => $langue];

        $csv = $this->withSession($session)->get(route('releve_annuel.csv', ['annee' => 2026]))->assertOk()->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString($langue === 'fr' ? 'Relevé annuel des loyers' : 'Annual rent statement', $csv);
        $this->assertStringContainsString(implode(';', self::TOTAUX), $csv);

        $pdf = $this->withSession($session)->get(route('releve_annuel.pdf', ['annee' => 2026]))->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);

        $suffixe = $langue === 'fr' ? '' : '-en';
        file_put_contents("{$sortie}/exemple-releve-annuel-2026{$suffixe}.csv", $csv);
        file_put_contents("{$sortie}/exemple-releve-annuel-2026{$suffixe}.pdf", $pdf);
    }

    private function local(Local $modele, string $code, string $libelle, int $loyer): Local
    {
        $local = $modele->replicate();
        $local->forceFill([
            'libelle' => $libelle, 'code' => $code, 'loyer' => $loyer, 'loyer_min' => $loyer,
            'ville' => 'Douala', 'quartier' => '—', 'statut' => 'occuppee', 'client_id' => $this->client->id,
        ])->save();

        return $local;
    }

    private function contrat(int $numero, Local $local, string $nom, int $loyer, string $debut, int $avance, ?string $fin): Contrat
    {
        $locataire = new User();
        $locataire->forceFill([
            'id_type' => 2, 'noms' => $nom, 'email' => "locataire{$numero}@example.test",
            'password' => 'x', 'status' => 1, 'have_access' => 0, 'client_id' => $this->client->id,
        ])->save();

        $contrat = new Contrat();
        $contrat->forceFill([
            'code_contrat' => sprintf('BAIL-%s-%04d', substr($debut, 0, 4), $numero),
            'id_saver' => $this->gestionnaire->id, 'id_locataire' => $locataire->id, 'id_local' => $local->id,
            'date_debut' => $debut, 'date_signature' => $debut, 'montant_loyer' => $loyer,
            'nbre_mois' => $avance, 'reduction' => 0, 'caution_versee' => 2 * $loyer,
            'etat' => $fin ? 'resilie' : 'encours', 'date_resiliation' => $fin, 'client_id' => $this->client->id,
        ])->save();

        return $contrat;
    }

    /** Un versement par échéance après l'avance, deux jours après l'échéance. */
    private function payer(Contrat $contrat, array $bail): void
    {
        $debut  = Carbon::parse($bail[3]);
        $limite = $bail['fin'] ?? '2027-01-01';

        for ($rang = $bail[4]; ; $rang++) {
            $echeance = $debut->copy()->addMonthsNoOverflow($rang);
            if ($echeance->toDateString() >= $limite) {
                return;
            }

            $mois    = $echeance->format('Y-m');
            $montant = $bail['partiel'][$mois] ?? $bail[1];
            $taux    = $bail['precompte'] ?? null;

            (new VersementsLocataire())->forceFill([
                'client_id' => $contrat->client_id, 'id_probleme_contrat' => $contrat->id, 'motif' => 'loyer',
                'model' => 'VersementsLocataire', 'montant' => $montant, 'annee_mois' => $mois,
                'date_versement' => $bail['retard'][$mois] ?? $echeance->copy()->addDays(2)->toDateString(),
                ...($taux ? [
                    'montant_brut' => $montant, 'precompte_taux' => $taux,
                    'precompte_montant' => intdiv($montant * $taux, 100),
                ] : []),
            ])->save();
        }
    }
}
