<?php

namespace Tests\Feature;

use App\Models\AnneeAcademique;
use App\Models\Classe;
use App\Models\Filiere;
use App\Models\ProcesVerbal;
use App\Models\Promotion;
use App\Models\Semestre;
use App\Models\Specialite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Classes / groupes (RG28) et spécialités (RG27). */
class ClassesEtSpecialitesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Filiere $ig;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
        $this->ig = Filiere::factory()->create(['code' => 'IG']);
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('pv.pdf', "%PDF-1.4\n%%EOF");
    }

    public function test_le_libelle_d_une_classe_est_calcule_automatiquement(): void
    {
        $ari = Specialite::factory()->create(['filiere_id' => $this->ig->id, 'code' => 'ARI']);

        $this->assertSame('IG1/A', Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 1, 'groupe' => 'A'])->libelle);
        $this->assertSame('IG3-ARI', Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 3, 'specialite_id' => $ari->id])->libelle);
        $this->assertSame('IG3-ARI/B', Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 3, 'specialite_id' => $ari->id, 'groupe' => 'B'])->libelle);
    }

    public function test_l_admin_ajoute_une_classe_et_refuse_un_doublon(): void
    {
        $this->actingAs($this->admin)->post(route('admin.classes.store'), ['filiere_id' => $this->ig->id, 'niveau' => 1, 'groupe' => 'a'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('classes', ['libelle' => 'IG1/A']);

        $this->actingAs($this->admin)->post(route('admin.classes.store'), ['filiere_id' => $this->ig->id, 'niveau' => 1, 'groupe' => 'A'])
            ->assertSessionHasErrors('groupe');
    }

    public function test_une_specialite_doit_etre_de_la_meme_filiere_et_du_meme_niveau(): void
    {
        $autre = Specialite::factory()->create(['code' => 'XYZ']);
        $ari = Specialite::factory()->create(['filiere_id' => $this->ig->id, 'code' => 'ARI', 'niveau' => 3]);

        $this->actingAs($this->admin)->post(route('admin.classes.store'), ['filiere_id' => $this->ig->id, 'niveau' => 3, 'specialite_id' => $autre->id])
            ->assertSessionHasErrors('specialite_id');
        $this->actingAs($this->admin)->post(route('admin.classes.store'), ['filiere_id' => $this->ig->id, 'niveau' => 1, 'specialite_id' => $ari->id])
            ->assertSessionHasErrors('specialite_id');
    }

    public function test_l_admin_ajoute_une_specialite(): void
    {
        $this->actingAs($this->admin)->post(route('admin.specialites.store'), [
            'filiere_id' => $this->ig->id, 'code' => 'api', 'libelle' => 'Analyse et Programmation Informatique', 'niveau' => 3,
        ])->assertRedirect(route('admin.specialites.index'));

        $this->assertDatabaseHas('specialites', ['code' => 'API', 'filiere_id' => $this->ig->id]);
    }

    public function test_renommer_une_specialite_met_a_jour_le_libelle_des_classes(): void
    {
        $ari = Specialite::factory()->create(['filiere_id' => $this->ig->id, 'code' => 'ARI']);
        $classe = Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 3, 'specialite_id' => $ari->id]);

        $this->actingAs($this->admin)->put(route('admin.specialites.update', $ari), [
            'filiere_id' => $this->ig->id, 'code' => 'RES', 'libelle' => 'Réseaux', 'niveau' => 3,
        ]);

        $this->assertSame('IG3-RES', $classe->fresh()->libelle);
    }

    public function test_deux_groupes_ont_chacun_leur_pv_pour_le_meme_semestre(): void
    {
        $promotion = Promotion::factory()->create(['filiere_id' => $this->ig->id]);
        $annee = AnneeAcademique::factory()->create();
        $s1 = Semestre::factory()->create(['ordre' => 1]);
        $a = Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 1, 'groupe' => 'A']);
        $c = Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 1, 'groupe' => 'C']);
        $base = ['promotion_id' => $promotion->id, 'annee_academique_id' => $annee->id, 'semestre_id' => $s1->id, 'session' => 'normale'];

        $this->actingAs($this->admin)->post(route('pv.store'), $base + ['classe_id' => $a->id, 'fichier' => $this->pdf()])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('pv.store'), $base + ['classe_id' => $c->id, 'fichier' => $this->pdf()])->assertSessionHasNoErrors();
        // Deuxième PV pour IG1/A : doublon (RG13)
        $this->actingAs($this->admin)->post(route('pv.store'), $base + ['classe_id' => $a->id, 'fichier' => $this->pdf()])->assertSessionHasErrors('session');

        $this->assertSame(2, ProcesVerbal::count());
        $this->assertSame('PV '.$s1->code.' · IG1/A · Session normale', ProcesVerbal::where('classe_id', $a->id)->sole()->titre);
    }

    public function test_la_classe_doit_correspondre_a_la_filiere_et_au_semestre(): void
    {
        $promotion = Promotion::factory()->create(['filiere_id' => $this->ig->id]);
        $annee = AnneeAcademique::factory()->create();
        $s5 = Semestre::factory()->create(['ordre' => 5]);
        $ig1a = Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 1, 'groupe' => 'A']);
        $autre = Classe::create(['filiere_id' => Filiere::factory()->create(['code' => 'GRH'])->id, 'niveau' => 3, 'groupe' => 'A']);
        $base = ['promotion_id' => $promotion->id, 'annee_academique_id' => $annee->id, 'semestre_id' => $s5->id, 'session' => 'normale'];

        // IG1/A est en 1re année, S5 est en 3e année
        $this->actingAs($this->admin)->post(route('pv.store'), $base + ['classe_id' => $ig1a->id, 'fichier' => $this->pdf()])
            ->assertSessionHasErrors('classe_id');
        // GRH3/A n'est pas de la filière IG
        $this->actingAs($this->admin)->post(route('pv.store'), $base + ['classe_id' => $autre->id, 'fichier' => $this->pdf()])
            ->assertSessionHasErrors('classe_id');

        $this->assertSame(0, ProcesVerbal::count());
    }

    public function test_filtrer_les_pv_par_classe_et_rechercher_une_classe(): void
    {
        $promotion = Promotion::factory()->create(['filiere_id' => $this->ig->id]);
        $annee = AnneeAcademique::factory()->create();
        $a = Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 1, 'groupe' => 'A']);
        $c = Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 1, 'groupe' => 'C']);
        $pvA = ProcesVerbal::factory()->create(['promotion_id' => $promotion->id, 'annee_academique_id' => $annee->id, 'classe_id' => $a->id]);
        $pvC = ProcesVerbal::factory()->create(['promotion_id' => $promotion->id, 'annee_academique_id' => $annee->id, 'classe_id' => $c->id]);

        $this->actingAs($this->admin)->get(route('consultation.semestres', [$promotion, $annee, 'classe' => $a->id]))
            ->assertOk()
            ->assertSee('Toutes les classes')
            ->assertSee(route('pv.fichier', $pvA))
            ->assertDontSee(route('pv.fichier', $pvC));

        $this->assertSame([$pvC->id], ProcesVerbal::recherche('IG1/C')->pluck('id')->all());
    }

    public function test_on_ne_supprime_pas_une_classe_qui_a_des_pv(): void
    {
        $classe = Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 1, 'groupe' => 'A']);
        ProcesVerbal::factory()->create(['classe_id' => $classe->id]);

        $this->actingAs($this->admin)->delete(route('admin.classes.destroy', $classe))->assertSessionHas('erreur');
        $this->assertModelExists($classe);
    }

    public function test_les_pages_classes_et_specialites_s_affichent(): void
    {
        $ari = Specialite::factory()->create(['filiere_id' => $this->ig->id, 'code' => 'ARI']);
        $classe = Classe::create(['filiere_id' => $this->ig->id, 'niveau' => 3, 'specialite_id' => $ari->id]);

        foreach ([
            route('admin.classes.index'), route('admin.classes.create'), route('admin.classes.edit', $classe),
            route('admin.specialites.index'), route('admin.specialites.create'), route('admin.specialites.edit', $ari),
        ] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }

        $this->actingAs(User::factory()->chef($this->ig)->create())->get(route('admin.classes.index'))->assertForbidden();
    }
}
