<?php

namespace Tests\Feature;

use App\Models\Evenement;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Création d'un événement depuis l'assistant en étapes : un jour ou
 * plusieurs, billets à la journée, packs et jauges par jour.
 */
class EvenementCreationAssistantTest extends TestCase
{
    private User $organisateur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTables();
        $this->organisateur = $this->creerOrganisateur();
    }

    public function test_l_image_de_couverture_est_obligatoire_a_la_creation(): void
    {
        $donnees = [
            'duree' => 'un',
            'date_event' => $this->date(5, '20:00'),
            'capacite' => 300,
            'tarifs' => [['nom' => 'Standard', 'prix' => 5000, 'qte' => 200]],
        ];

        $this->envoyer($donnees + ['image' => ''])->assertSessionHasErrors('image');
        $this->assertSame(0, Evenement::count());
    }

    public function test_un_evenement_payant_d_un_jour_avec_vip_automatique(): void
    {
        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(5, '20:00'),
            'capacite' => 300,
            'tarifs' => [
                ['nom' => 'Standard', 'prix' => 5000, 'qte' => 200],
                ['nom' => 'Étudiant', 'prix' => 2500, 'qte' => 100],
            ],
            'generer_vip' => 1,
        ])->assertRedirect(route('admin.evenements.index'));

        $evenement = Evenement::firstOrFail();
        $this->assertSame(1, $evenement->dates()->count());
        $this->assertSame(
            [['Standard', null, 200], ['Étudiant', null, 100], ['VIP', null, null]],
            $evenement->tarifs()->orderBy('id')->get()->map(fn ($t) => [$t->nom, $t->evenement_date_id, $t->quantite_disponible])->all()
        );
        $this->assertSame(10000.0, (float) $evenement->tarifs()->where('nom', 'VIP')->value('prix'));
    }

    public function test_un_evenement_sur_plusieurs_jours_rattache_billets_et_jauges_au_bon_jour(): void
    {
        // Jours saisis dans le désordre : le serveur les remet dans l'ordre.
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [
                0 => $this->date(6, '16:00'),
                1 => $this->date(4, '18:00'),
                2 => $this->date(5, '18:00'),
            ],
            'capacite' => 500,
            'meme_capacite' => 0,
            'capacites_jours' => [0 => '', 1 => 300, 2 => ''],
            // Un tarif par jour (le nom envoyé est ignoré : « Jour N ») + deux packs
            'tarifs' => [
                ['nom' => 'Jour', 'prix' => 0, 'qte' => 150, 'jour' => '1'],
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 50, 'jour' => '2'],
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 50, 'jour' => '0'],
                ['nom' => 'Pack Simple', 'prix' => 8000, 'qte' => 100, 'jour' => 'pack'],
                ['nom' => 'Pack VIP', 'prix' => 18000, 'qte' => 20, 'jour' => 'pack'],
            ],
        ])->assertRedirect(route('admin.evenements.index'));

        $evenement = Evenement::firstOrFail();
        $jours = $evenement->dates()->get();

        $this->assertCount(3, $jours);
        $this->assertSame($this->date(4, '18:00'), $jours[0]->date_debut->format('Y-m-d\TH:i'));
        $this->assertSame($this->date(4, '18:00'), $evenement->date_event->format('Y-m-d\TH:i'));
        // La jauge de 300 saisie pour le 2e jour du formulaire va au premier jour chronologique.
        $this->assertSame([300, null, null], $jours->pluck('capacite')->all());

        // Chaque tarif à la journée est nommé d'après son jour chronologique.
        $tarifs = $evenement->tarifs()->get()->keyBy('nom');
        $this->assertSame($jours[0]->id, $tarifs['Jour 1']->evenement_date_id);
        $this->assertSame(0.0, (float) $tarifs['Jour 1']->prix);
        $this->assertSame($jours[1]->id, $tarifs['Jour 2']->evenement_date_id);
        $this->assertSame($jours[2]->id, $tarifs['Jour 3']->evenement_date_id);
        $this->assertNull($tarifs['Pack Simple']->evenement_date_id);
        $this->assertNull($tarifs['Pack VIP']->evenement_date_id);
    }

    public function test_un_jour_au_prix_vide_ou_a_zero_est_gratuit(): void
    {
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00'), $this->date(6, '18:00')],
            'capacite' => 500,
            'meme_capacite' => 1,
            'tarifs' => [
                ['nom' => 'Jour', 'prix' => '', 'qte' => '', 'jour' => '0'],
                ['nom' => 'Jour', 'prix' => 0, 'qte' => '', 'jour' => '1'],
                ['nom' => 'Jour', 'prix' => 1000, 'qte' => 50, 'jour' => '2'],
                ['nom' => 'Pack Simple', 'prix' => 2500, 'qte' => 100, 'jour' => 'pack'],
            ],
        ])->assertSessionHasNoErrors();

        $evenement = Evenement::latest('id')->firstOrFail();
        $prix = $evenement->tarifs()->whereNotNull('evenement_date_id')->orderBy('evenement_date_id')->pluck('prix')->map(fn ($p) => (float) $p)->all();
        $this->assertSame([0.0, 0.0, 1000.0], $prix);
        $this->assertSame(1000.0, $evenement->fresh('tarifs')->prixAPartirDe());
    }

    public function test_un_pack_sans_prix_est_refuse(): void
    {
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00')],
            'capacite' => 500,
            'meme_capacite' => 1,
            'tarifs' => [
                ['nom' => 'Jour', 'prix' => 1000, 'qte' => 10, 'jour' => '0'],
                ['nom' => 'Jour', 'prix' => 1000, 'qte' => 10, 'jour' => '1'],
                ['nom' => 'Pack Simple', 'prix' => '', 'qte' => 10, 'jour' => 'pack'],
            ],
        ])->assertSessionHasErrors('tarifs.2.prix');
    }

    public function test_la_billetterie_peut_etre_ouverte_plus_tard_puis_ouverte_a_la_main(): void
    {
        $ouverture = now()->addDays(2)->format('Y-m-d\TH:i');
        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(10, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
            'billetterie_plus_tard' => 1,
            'billetterie_ouvre_le' => $ouverture,
        ])->assertRedirect(route('admin.evenements.index'));

        $evenement = Evenement::firstOrFail();
        $this->assertFalse($evenement->billetterie_ouverte);
        $this->assertTrue($evenement->billetteriePasOuverte());
        $this->assertSame('sales_not_open', $evenement->raisonBlocageVente());

        // Page publique : l'événement reste consultable, sans bouton d'achat.
        auth()->logout();
        $this->get(route('evenements.public.show', $evenement))->assertOk()
            ->assertSee('Billetterie bientôt ouverte')->assertDontSee('id="formAchat"', false);

        $this->actingAs($this->organisateur)
            ->post(route('admin.evenements.billetterie', $evenement->id), ['action' => 'ouvrir'])
            ->assertRedirect();
        $this->assertFalse($evenement->fresh()->billetteriePasOuverte());
        $this->assertNull($evenement->fresh()->billetterie_ouvre_le);

        $this->actingAs($this->organisateur)
            ->post(route('admin.evenements.billetterie', $evenement->id), ['action' => 'fermer', 'ouvre_le' => $ouverture])
            ->assertRedirect();
        $this->assertTrue($evenement->fresh()->billetteriePasOuverte());
    }

    public function test_un_profil_non_valide_publie_mais_la_billetterie_ouvre_a_la_validation(): void
    {
        foreach (['incomplet', 'en_attente', 'corrections_demandees', 'corrections_apportees'] as $statut) {
            $this->organisateur->update(['statut' => $statut]);
            Evenement::query()->delete();

            $redirectionAttendue = $statut === 'incomplet'
                ? route('dashboard')
                : route('admin.evenements.index');

            $this->envoyer([
                'duree' => 'un',
                'date_event' => $this->date(10, '20:00'),
                'capacite' => 100,
                'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
            ])->assertRedirect($redirectionAttendue);

            $evenement = Evenement::firstOrFail();
            $this->assertSame('publié', $evenement->statut, $statut);
            $this->assertTrue($evenement->billetteriePasOuverte(), $statut);
            $this->assertSame('sales_not_open', $evenement->raisonBlocageVente(), $statut);
        }

        // La validation du compte ouvre la billetterie, sans toucher à l'événement.
        $this->organisateur->update(['statut' => 'actif']);
        $evenement = Evenement::firstOrFail();
        $this->assertFalse($evenement->billetteriePasOuverte());
        $this->assertNull($evenement->raisonBlocageVente());
    }

    public function test_un_compte_valide_publie_et_la_billetterie_est_ouverte_par_defaut(): void
    {
        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(10, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
            'statut' => 'publié',
        ])->assertRedirect(route('admin.evenements.index'));

        $evenement = Evenement::firstOrFail();
        $this->assertSame('publié', $evenement->statut);
        $this->assertFalse($evenement->billetteriePasOuverte());
        $this->assertNull($evenement->raisonBlocageVente());
    }

    public function test_les_evenements_d_un_organisateur_rejete_ne_s_ouvrent_pas_a_la_vente(): void
    {
        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(10, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
        ]);
        $this->organisateur->update(['statut' => 'en_attente']);
        $this->assertTrue(Evenement::firstOrFail()->billetteriePasOuverte());

        // Refusé par PaxEvent après la publication : la vente reste fermée.
        $this->organisateur->update(['statut' => 'rejete']);
        $this->assertTrue(Evenement::firstOrFail()->billetteriePasOuverte());
    }

    public function test_l_organisateur_voit_pourquoi_la_vente_est_fermee(): void
    {
        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(10, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
        ]);
        $evenement = Evenement::firstOrFail();

        $this->assertTrue($evenement->etatVenteOrganisateur()['ouverte']);

        $this->organisateur->update(['statut' => 'en_attente']);
        $this->assertStringContainsString('profil n\'est pas encore validé', $evenement->fresh()->etatVenteOrganisateur()['raison']);

        $this->organisateur->update(['statut' => 'actif']);
        $evenement->update(['statut' => 'brouillon']);
        $this->assertStringContainsString('brouillon', $evenement->fresh()->etatVenteOrganisateur()['raison']);

        $evenement->update(['statut' => 'publié', 'billetterie_ouverte' => false, 'billetterie_ouvre_le' => now()->addDays(3)]);
        $this->assertStringContainsString('ouverture le', $evenement->fresh()->etatVenteOrganisateur()['raison']);
    }

    public function test_un_profil_non_valide_ne_peut_pas_fixer_d_ouverture_differee(): void
    {
        $this->organisateur->update(['statut' => 'incomplet']);

        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(10, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
            'billetterie_plus_tard' => 1,
            'billetterie_ouvre_le' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ]);

        // L'option n'est pas retenue : à la validation, la billetterie s'ouvre toute seule.
        $evenement = Evenement::firstOrFail();
        $this->assertTrue($evenement->billetterie_ouverte);
        $this->assertNull($evenement->billetterie_ouvre_le);
        $this->organisateur->update(['statut' => 'actif']);
        $this->assertFalse($evenement->fresh()->billetteriePasOuverte());
    }

    public function test_un_seul_interrupteur_billetterie_et_le_message_public_suit_la_situation(): void
    {
        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(10, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
        ]);
        $evenement = Evenement::firstOrFail();
        $this->assertSame('ouverte', $evenement->etatVitrine());

        // Fermée avant toute vente : « bientôt ouverte ».
        $this->actingAs($this->organisateur)->post(route('admin.evenements.billetterie', $evenement->id), ['action' => 'fermer']);
        $evenement = $evenement->fresh();
        $this->assertSame('bientot', $evenement->etatVitrine());
        $this->assertSame('sales_not_open', $evenement->raisonBlocageVente());

        // Fermée alors que des billets sont déjà vendus : « clôturée ».
        $evenement->update(['quota_vendu' => 5]);
        $evenement = $evenement->fresh();
        $this->assertSame('cloturee', $evenement->etatVitrine());
        $this->assertSame('sales_closed', $evenement->raisonBlocageVente());
        auth()->logout();
        $this->get(route('evenements.public.show', $evenement))->assertOk()->assertSee('clôturées');

        // Une date de réouverture annoncée redonne « bientôt ouverte », même après des ventes.
        $evenement->update(['billetterie_ouvre_le' => now()->addDays(2)]);
        $this->assertSame('bientot', $evenement->fresh()->etatVitrine());

        // Réouverture.
        $this->actingAs($this->organisateur)->post(route('admin.evenements.billetterie', $evenement->id), ['action' => 'ouvrir']);
        $this->assertSame('ouverte', $evenement->fresh()->etatVitrine());
    }

    public function test_ouvrir_la_billetterie_avec_un_profil_non_valide_affiche_la_raison(): void
    {
        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(10, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
        ]);
        $evenement = Evenement::firstOrFail();
        $this->organisateur->update(['statut' => 'en_attente']);

        $reponse = $this->actingAs($this->organisateur)
            ->post(route('admin.evenements.billetterie', $evenement->id), ['action' => 'ouvrir']);

        $reponse->assertRedirect(route('admin.evenements.show', $evenement->id));
        $reponse->assertSessionHas('warning', fn ($m) => str_contains($m, 'après la validation de votre profil'));
        $this->assertSame('bientot', $evenement->fresh()->etatVitrine());

        $this->actingAs($this->organisateur)->get(route('admin.evenements.show', $evenement->id))
            ->assertSee('Billetterie disponible après la validation de votre profil');
    }

    public function test_un_compte_rejete_ou_bloque_ne_peut_pas_creer_d_evenement(): void
    {
        foreach (['rejete', 'bloque'] as $statut) {
            $this->organisateur->update(['statut' => $statut]);

            $this->envoyer([
                'duree' => 'un',
                'date_event' => $this->date(10, '20:00'),
                'capacite' => 100,
                'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
            ])->assertRedirect();
        }

        // Un compte rejeté ou bloqué ne crée rien (refusé par le contrôleur ou plus tôt).
        $this->assertSame(0, Evenement::count());
    }

    public function test_deux_tarifs_le_meme_jour_sont_refuses(): void
    {
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00')],
            'capacite' => 500,
            'meme_capacite' => 1,
            'tarifs' => [
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 10, 'jour' => '0'],
                ['nom' => 'Jour', 'prix' => 9000, 'qte' => 10, 'jour' => '0'],
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 10, 'jour' => '1'],
            ],
        ])->assertSessionHasErrors('tarifs');

        $this->assertSame(0, Evenement::count());
    }

    public function test_chaque_jour_doit_avoir_son_tarif(): void
    {
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00')],
            'capacite' => 500,
            'meme_capacite' => 1,
            'tarifs' => [
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 10, 'jour' => '0'],
                ['nom' => 'Pack Simple', 'prix' => 8000, 'qte' => 10, 'jour' => 'pack'],
            ],
        ])->assertSessionHasErrors('tarifs');

        $this->assertSame(0, Evenement::count());
    }

    public function test_seuls_pack_simple_et_pack_vip_sont_acceptes(): void
    {
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00')],
            'capacite' => 500,
            'meme_capacite' => 1,
            'tarifs' => [
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 10, 'jour' => '0'],
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 10, 'jour' => '1'],
                ['nom' => 'Pass complet', 'prix' => 8000, 'qte' => 10, 'jour' => 'pack'],
            ],
        ])->assertSessionHasErrors('tarifs');

        $this->assertSame(0, Evenement::count());
    }

    public function test_billets_du_jour_et_packs_ne_depassent_pas_la_jauge_du_jour(): void
    {
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00')],
            'capacite' => 500,
            'meme_capacite' => 0,
            'capacites_jours' => [100, ''],
            'tarifs' => [
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 80, 'jour' => '0'],
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 80, 'jour' => '1'],
                ['nom' => 'Pack Simple', 'prix' => 8000, 'qte' => 30, 'jour' => 'pack'],
            ],
        ])->assertSessionHasErrors(['tarifs' => 'Jour 1 : les billets du jour (80) et les packs (30) font 110 places, au-delà de la capacité du jour (100 places).']);

        $this->assertSame(0, Evenement::count());
    }

    public function test_les_packs_ne_sont_pas_comptes_deux_fois_sur_le_premier_jour(): void
    {
        // Jour 1 : 70 + packs 30 = 100 = jauge. Accepté.
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00')],
            'capacite' => 500,
            'meme_capacite' => 0,
            'capacites_jours' => [100, ''],
            'tarifs' => [
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 70, 'jour' => '0'],
                ['nom' => 'Jour', 'prix' => 5000, 'qte' => 70, 'jour' => '1'],
                ['nom' => 'Pack Simple', 'prix' => 8000, 'qte' => 30, 'jour' => 'pack'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Evenement::count());
    }

    public function test_un_evenement_gratuit_sur_plusieurs_jours_a_un_seul_billet(): void
    {
        $this->envoyer([
            'gratuit' => 1,
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00')],
            'capacite' => 200,
            'meme_capacite' => 1,
            'co_parrainage_actif' => 1,
            'co_parrainage_pourcentage' => 10,
        ])->assertRedirect(route('admin.evenements.index'));

        $evenement = Evenement::firstOrFail();
        $this->assertTrue($evenement->gratuit);
        $this->assertFalse((bool) $evenement->co_parrainage_actif);
        $this->assertSame([['Gratuit', null]], $evenement->tarifs()->get()->map(fn ($t) => [$t->nom, $t->evenement_date_id])->all());
    }

    public function test_un_billet_personnalise_prend_son_nom_libre(): void
    {
        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(5, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Personnalisé', 'nom_perso' => 'Enfant', 'prix' => 1000, 'qte' => 50]],
        ])->assertSessionHasNoErrors();

        $this->assertSame('Enfant', Evenement::firstOrFail()->tarifs()->value('nom'));
    }

    public function test_un_billet_personnalise_sans_nom_est_refuse(): void
    {
        $this->envoyer([
            'duree' => 'un',
            'date_event' => $this->date(5, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Personnalisé', 'nom_perso' => '', 'prix' => 1000, 'qte' => 50]],
        ])->assertSessionHasErrors('tarifs.0.nom_perso');

        $this->assertSame(0, Evenement::count());
    }

    public function test_un_billet_rattache_a_un_jour_inexistant_est_refuse(): void
    {
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00')],
            'capacite' => 100,
            'meme_capacite' => 1,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 10, 'jour' => '7']],
        ])->assertSessionHasErrors('tarifs.0.jour');
    }

    public function test_la_categorie_autre_et_le_brouillon(): void
    {
        $this->envoyer([
            'categorie' => 'Autre',
            'autre_categorie' => 'Salon professionnel',
            'statut' => 'brouillon',
            'duree' => 'un',
            'date_event' => $this->date(5, '20:00'),
            'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 100]],
        ])->assertSessionHasNoErrors();

        $evenement = Evenement::firstOrFail();
        $this->assertSame('Salon professionnel', $evenement->categorie);
        $this->assertSame('brouillon', $evenement->statut);
    }

    public function test_un_evenement_sur_plusieurs_jours_exige_deux_jours(): void
    {
        $this->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00')],
            'capacite' => 100,
            'tarifs' => [['nom' => 'Standard', 'prix' => 1000, 'qte' => 10, 'jour' => '0']],
        ])->assertSessionHasErrors('jours');
    }

    public function test_la_page_de_l_assistant_s_affiche_et_rouvre_l_etape_en_erreur(): void
    {
        // Mise en page minimale : le vrai layout interroge des tables hors sujet ici.
        $dossier = sys_get_temp_dir().'/wz-layout-'.uniqid();
        mkdir($dossier.'/layouts', 0777, true);
        file_put_contents($dossier.'/layouts/app.blade.php', "@yield('styles')@yield('content')@yield('scripts')");
        \Illuminate\Support\Facades\View::getFinder()->prependLocation($dossier);

        $this->actingAs($this->organisateur)
            ->get(route('admin.evenements.create'))
            ->assertOk()
            ->assertSee('id="wz-form"', false)
            ->assertSee('Gratuit ou payant');

        // Après un refus, la page revient avec la saisie et l'étape en erreur.
        $this->from(route('admin.evenements.create'))->envoyer([
            'duree' => 'plusieurs',
            'jours' => [$this->date(4, '18:00'), $this->date(5, '18:00')],
            'capacite' => 10,
            'meme_capacite' => 1,
            'tarifs' => [
                ['nom' => 'Jour', 'prix' => 1000, 'qte' => 50, 'jour' => '0'],
                ['nom' => 'Jour', 'prix' => 1000, 'qte' => 5, 'jour' => '1'],
            ],
        ])->assertRedirect(route('admin.evenements.create'));

        $this->actingAs($this->organisateur)
            ->get(route('admin.evenements.create'))
            ->assertOk()
            ->assertSee('const ETAPE_ERREUR = "billets"', false)
            ->assertSee('au-delà de la capacité du jour');
    }

    public function test_l_organisateur_choisit_qui_paie_la_commission(): void
    {
        $billets = ['duree' => 'un', 'date_event' => $this->date(5, '20:00'), 'capacite' => 300,
            'tarifs' => [['nom' => 'Standard', 'prix' => 5000, 'qte' => 200]]];
        $partCreee = function (array $choix) use ($billets) {
            $this->envoyer($billets + $choix)->assertRedirect(route('admin.evenements.index'));

            return (float) Evenement::latest('id')->first()->commission_part_acheteur;
        };

        $this->assertSame(0.0, $partCreee([])); // à la charge de l'organisateur par défaut
        $this->assertSame(0.0, $partCreee(['commission_payeur' => 'organisateur', 'commission_part_acheteur' => 2]));
        $this->assertSame(4.0, $partCreee(['commission_payeur' => 'acheteur', 'commission_part_acheteur' => 2]));
        $this->assertSame(1.0, $partCreee(['commission_payeur' => 'partage', 'commission_part_acheteur' => 1]));
        $this->assertSame(3.0, $partCreee(['commission_payeur' => 'partage', 'commission_part_acheteur' => 3]));

        // Part saisie librement, décimales comprises ; ignorée si le partage n'est pas choisi
        $this->assertSame(1.25, $partCreee(['commission_payeur' => 'partage', 'commission_part_acheteur' => 1.25]));
        $this->assertSame(0.0, $partCreee(['commission_payeur' => 'organisateur', 'commission_part_acheteur' => '']));

        // Valeurs refusées
        foreach ([['commission_payeur' => 'autre'], ['commission_payeur' => 'partage'],
            ['commission_payeur' => 'partage', 'commission_part_acheteur' => 4], ['commission_payeur' => 'partage', 'commission_part_acheteur' => 0],
            ['commission_payeur' => 'partage', 'commission_part_acheteur' => 1.255],
            ['commission_payeur' => 'partage', 'commission_part_acheteur' => -1]] as $choix) {
            $this->envoyer($billets + $choix)->assertSessionHasErrors();
        }
        $this->envoyer($billets + ['commission_payeur' => 'partage', 'commission_part_acheteur' => 9])
            ->assertSessionHasErrors(['commission_part_acheteur' => 'Partage des frais : chaque part doit être comprise entre 0 et 4 % (2 décimales maximum).']);
    }

    public function test_l_affiliation_est_plafonnee_au_reste_apres_la_commission(): void
    {
        $donnees = ['duree' => 'un', 'date_event' => $this->date(5, '20:00'), 'capacite' => 300,
            'tarifs' => [['nom' => 'Standard', 'prix' => 5000, 'qte' => 200]],
            'co_parrainage_actif' => 1, 'co_parrainage_pourcentage' => 98];

        $this->envoyer($donnees)->assertSessionHasErrors('co_parrainage_pourcentage');
        $this->envoyer($donnees + ['commission_payeur' => 'partage', 'commission_part_acheteur' => 2])->assertSessionHasNoErrors();
    }

    private function envoyer(array $donnees)
    {
        return $this->actingAs($this->organisateur)->post(route('admin.evenements.store'), array_merge([
            'type_evenement' => 'spectacle',
            'categorie' => 'Festival',
            'titre' => 'Festival test',
            'description' => 'Description',
            'image' => \Illuminate\Http\UploadedFile::fake()->image('affiche.jpg'),
            'gratuit' => 0,
            'lieu' => 'Cotonou',
            'statut' => 'publié',
        ], $donnees));
    }

    private function date(int $jours, string $heure): string
    {
        return now()->addDays($jours)->format('Y-m-d').'T'.$heure;
    }

    private function creerOrganisateur(): User
    {
        $id = DB::table('users')->insertGetId([
            'nom' => 'Organisateur',
            'email' => 'orga-'.uniqid().'@example.test',
            'mot_de_passe' => bcrypt('secret'),
            'role' => 'admin',
            'statut' => 'actif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    public function test_le_wizard_propose_le_cashback_acheteur(): void
    {
        $source = file_get_contents(resource_path('views/evenements/create.blade.php'));

        $this->assertStringContainsString('75 %', $source);
    }

    private function createTables(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->softDeletes();
            $table->string('statut_avant_suppression', 30)->nullable();
            $table->string('supprime_par')->nullable();
            $table->string('nom');
            $table->string('email')->unique();
            $table->string('mot_de_passe');
            $table->string('role')->default('admin');
            $table->string('statut')->default('actif');
            $table->decimal('commission_pourcentage', 5, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('evenement', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('titre');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->dateTime('date_event')->nullable();
            $table->string('lieu')->nullable();
            $table->string('categorie')->nullable();
            $table->unsignedInteger('capacite')->default(0);
            $table->unsignedInteger('quota_vendu')->default(0);
            $table->string('image')->nullable();
            $table->string('statut')->default('publié');
            $table->string('type_evenement')->default('spectacle');
            $table->boolean('gratuit')->default(false);
            $table->boolean('ventes_fermees')->default(false);
            $table->boolean('billetterie_ouverte')->default(true);
            $table->dateTime('billetterie_ouvre_le')->nullable();
            $table->boolean('co_parrainage_actif')->default(false);
            $table->decimal('co_parrainage_pourcentage', 5, 2)->nullable();
            $table->decimal('cashback_pourcentage', 5, 2)->default(0);
            $table->boolean('commission_nouvelle_regle')->default(true);
            $table->decimal('commission_part_acheteur', 5, 2)->nullable()->default(0);
            $table->timestamps();
        });

        Schema::create('evenement_dates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('evenement_id');
            $table->dateTime('date_debut')->nullable();
            $table->unsignedInteger('ordre')->default(0);
            $table->unsignedInteger('capacite')->nullable();
            $table->timestamps();
        });

        Schema::create('tarifs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('evenement_id');
            $table->unsignedBigInteger('evenement_date_id')->nullable();
            $table->string('nom');
            $table->decimal('prix', 10, 2)->default(0);
            $table->unsignedInteger('quantite_disponible')->nullable();
            $table->unsignedInteger('quantite_vendue')->default(0);
            $table->string('statut')->default('actif');
            $table->timestamps();
        });

        Schema::create('ticket', function (Blueprint $table) {
            $table->id();
            $table->boolean('compte_capacite')->default(true);
            $table->timestamp('expire_at')->nullable();
            $table->unsignedBigInteger('evenement_id');
            $table->unsignedBigInteger('evenement_date_id')->nullable();
            $table->unsignedBigInteger('tarif_id')->nullable();
            $table->unsignedBigInteger('lot_physique_id')->nullable();
            $table->string('source')->nullable();
            $table->string('statut_paiement')->default('en_attente');
            $table->boolean('annule')->nullable();
            $table->unsignedInteger('quantite')->default(1);
            $table->decimal('montant', 10, 2)->default(0);
            $table->dateTime('reservation_expire_le')->nullable();
            $table->timestamps();
        });
    }
}
