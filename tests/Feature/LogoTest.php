<?php

namespace Tests\Feature;

use App\Models\Parametre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Logo de l'école téléversé par l'admin et affiché partout (RG29). */
class LogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_l_admin_televerse_le_logo_et_il_s_affiche_partout(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.logo.update'), ['logo' => UploadedFile::fake()->image('logo.png', 200, 200)])
            ->assertSessionHas('succes');

        $chemin = Parametre::lire(Parametre::LOGO);
        Storage::disk('local')->assertExists($chemin);

        // Dans l'en-tête des pages connectées…
        $this->actingAs($admin)->get('/admin')->assertSee('class="logo__image"', false);
        // … et sur la page de connexion, servi par l'adresse publique /logo.
        auth()->logout();
        $this->get('/login')->assertSee(route('logo'), false);
        $this->get(route('logo'))->assertOk()->assertHeader('content-type', 'image/png');
    }

    public function test_remplacer_le_logo_supprime_l_ancien_fichier(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.logo.update'), ['logo' => UploadedFile::fake()->image('a.png', 100, 100)]);
        $ancien = Parametre::lire(Parametre::LOGO);

        $this->actingAs($admin)->post(route('admin.logo.update'), ['logo' => UploadedFile::fake()->image('b.jpg', 100, 100)]);

        Storage::disk('local')->assertMissing($ancien);
        Storage::disk('local')->assertExists(Parametre::lire(Parametre::LOGO));
    }

    public function test_retirer_le_logo(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.logo.update'), ['logo' => UploadedFile::fake()->image('a.png', 100, 100)]);

        $this->actingAs($admin)->delete(route('admin.logo.destroy'));

        $this->assertNull(Parametre::lire(Parametre::LOGO));
        $this->get(route('logo'))->assertNotFound();
    }

    public function test_seul_l_admin_peut_changer_le_logo_et_seules_les_images_sont_acceptees(): void
    {
        $this->actingAs(User::factory()->chef()->create())
            ->post(route('admin.logo.update'), ['logo' => UploadedFile::fake()->image('a.png', 100, 100)])
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.logo.update'), ['logo' => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')])
            ->assertSessionHasErrors('logo');

        $this->assertNull(Parametre::lire(Parametre::LOGO));
    }
}
