<?php

namespace Tests\Feature;

use App\Enums\ImageEtablissement;
use App\Models\Parametre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Logo (RG29) et image de la page de connexion (RG30), téléversés par l'admin. */
class ImagesEtablissementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
    }

    private function televerser(ImageEtablissement $image, UploadedFile $fichier)
    {
        return $this->actingAs($this->admin)->post(route('admin.etablissement.update', $image), ['image' => $fichier]);
    }

    public function test_le_logo_televerse_s_affiche_partout(): void
    {
        $this->televerser(ImageEtablissement::Logo, UploadedFile::fake()->image('logo.png', 200, 200))
            ->assertSessionHas('succes');

        Storage::disk('local')->assertExists(Parametre::lire('logo_chemin'));
        $this->actingAs($this->admin)->get('/admin')->assertSee('class="logo__image"', false);

        auth()->logout();
        $this->get('/login')->assertSee(route('etablissement.image', 'logo'), false);
        $this->get(route('etablissement.image', 'logo'))->assertOk()->assertHeader('content-type', 'image/png');
    }

    public function test_l_image_de_connexion_s_affiche_a_gauche_de_la_page_de_connexion(): void
    {
        $this->get('/login')->assertDontSee('connexion--avec-image');

        $this->televerser(ImageEtablissement::Connexion, UploadedFile::fake()->image('ecole.jpg', 1200, 900))
            ->assertSessionHas('succes');

        auth()->logout();
        $this->get('/login')
            ->assertSee('connexion--avec-image')
            ->assertSee(route('etablissement.image', 'connexion'), false);
        $this->get(route('etablissement.image', 'connexion'))->assertOk();
    }

    public function test_une_image_de_connexion_trop_petite_est_refusee(): void
    {
        $this->televerser(ImageEtablissement::Connexion, UploadedFile::fake()->image('petite.jpg', 300, 200))
            ->assertSessionHasErrors('image');

        $this->assertNull(Parametre::lire('image_connexion_chemin'));
    }

    public function test_remplacer_une_image_supprime_l_ancien_fichier(): void
    {
        $this->televerser(ImageEtablissement::Logo, UploadedFile::fake()->image('a.png', 100, 100));
        $ancien = Parametre::lire('logo_chemin');

        $this->televerser(ImageEtablissement::Logo, UploadedFile::fake()->image('b.jpg', 100, 100));

        Storage::disk('local')->assertMissing($ancien);
        Storage::disk('local')->assertExists(Parametre::lire('logo_chemin'));
    }

    public function test_retirer_une_image(): void
    {
        $this->televerser(ImageEtablissement::Connexion, UploadedFile::fake()->image('ecole.jpg', 1200, 900));

        $this->actingAs($this->admin)->delete(route('admin.etablissement.destroy', 'connexion'));

        $this->assertNull(Parametre::lire('image_connexion_chemin'));
        $this->get(route('etablissement.image', 'connexion'))->assertNotFound();
    }

    public function test_seul_l_admin_peut_changer_les_images_et_seules_les_images_sont_acceptees(): void
    {
        $this->actingAs(User::factory()->chef()->create())
            ->post(route('admin.etablissement.update', 'connexion'), ['image' => UploadedFile::fake()->image('a.jpg', 1200, 900)])
            ->assertForbidden();

        $this->televerser(ImageEtablissement::Logo, UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'))
            ->assertSessionHasErrors('image');

        $this->get('/etablissement/autre')->assertNotFound(); // valeur hors de l'enum
        $this->assertNull(Parametre::lire('logo_chemin'));
    }
}
