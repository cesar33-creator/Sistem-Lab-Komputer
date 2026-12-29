<?php

namespace Tests\Feature;

use App\Filament\EditBiodataAdmin;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Models\Contracts\HasAvatar;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EditBiodataAdminTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('foto')->nullable();
            $table->timestamps();
        });
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Admin Satu', 'email' => 'satu@example.test', 'password' => 'password-satu', 'foto' => null],
            ['id' => 2, 'name' => 'Admin Lain', 'email' => 'lain@example.test', 'password' => 'password-lain', 'foto' => null],
        ]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::findOrFail(1), 'web');
    }

    public function test_profile_updates_only_the_authenticated_admin(): void
    {
        $this->get('/admin/profile')->assertOk()->assertSee('Edit Biodata')->assertSee('Data Diri')->assertSee('Ganti Foto')
            ->assertSee('<span class="text-sm text-gray-500 dark:text-gray-400">Perbarui data diri administrator</span>', false);

        Livewire::test(EditBiodataAdmin::class)
            ->assertFormSet(['name' => 'Admin Satu', 'email' => 'satu@example.test'])
            ->fillForm(['name' => 'Admin Baru', 'email' => 'baru@example.test', 'id' => 2])
            ->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', ['id' => 1, 'name' => 'Admin Baru', 'email' => 'baru@example.test', 'password' => 'password-satu']);
        $this->assertDatabaseHas('users', ['id' => 2, 'name' => 'Admin Lain', 'email' => 'lain@example.test', 'password' => 'password-lain', 'foto' => null]);
    }

    public function test_admin_can_keep_their_own_email(): void
    {
        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['name' => 'Nama Baru', 'email' => 'satu@example.test'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', ['id' => 1, 'name' => 'Nama Baru', 'email' => 'satu@example.test']);
    }

    public function test_profile_form_has_default_english_actions_without_extra_back_button(): void
    {
        app()->setLocale('en');
        $response = $this->get('/admin/profile')->assertOk();
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $actions = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " fi-form-actions ")]');
        $this->assertCount(1, $actions);
        $this->assertStringContainsString('Save changes', $actions->item(0)->textContent);
        $this->assertStringContainsString('Cancel', $actions->item(0)->textContent);
        $this->assertStringNotContainsString('Simpan Perubahan', $actions->item(0)->textContent);
        $this->assertStringNotContainsString('Batal', $actions->item(0)->textContent);
        $this->assertStringNotContainsString('Kembali ke Dashboard', $actions->item(0)->textContent);
    }

    public function test_updated_email_is_used_to_log_in(): void
    {
        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
        });
        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
        });
        DB::table('users')->where('id', 1)->update(['password' => Hash::make('kata-sandi')]);

        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['email' => 'baru@example.test'])
            ->call('save')->assertHasNoFormErrors();
        auth('web')->logout();

        $this->post('/login', ['identifier' => 'satu@example.test', 'password' => 'kata-sandi'])
            ->assertSessionHasErrors('identifier');
        $this->post('/login', ['identifier' => 'baru@example.test', 'password' => 'kata-sandi'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs(User::findOrFail(1), 'web');
    }

    public function test_admin_account_only_accesses_admin_panel(): void
    {
        $admin = User::findOrFail(1);
        $this->assertTrue($admin->canAccessPanel(Filament::getPanel('admin')));
        $this->assertFalse($admin->canAccessPanel(Filament::getPanel('dosen')));
        $this->assertFalse($admin->canAccessPanel(Filament::getPanel('mahasiswa')));
    }

    public function test_name_and_email_are_validated(): void
    {
        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['name' => '', 'email' => 'lain@example.test'])
            ->call('save')->assertHasFormErrors(['name', 'email']);

        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['name' => str_repeat('a', 256), 'email' => 'not-an-email'])
            ->call('save')->assertHasFormErrors(['name', 'email']);

        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['name' => 'Admin Satu', 'email' => ''])
            ->call('save')->assertHasFormErrors(['email']);

        $this->assertDatabaseHas('users', ['id' => 1, 'name' => 'Admin Satu', 'email' => 'satu@example.test']);
        $this->assertDatabaseHas('users', ['id' => 2, 'name' => 'Admin Lain', 'email' => 'lain@example.test']);
    }

    public function test_photo_is_private_and_only_the_owner_can_retrieve_it(): void
    {
        $this->assertInstanceOf(HasAvatar::class, User::findOrFail(1));
        $this->assertNull(User::findOrFail(1)->getFilamentAvatarUrl());

        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['foto' => $this->photo()])
            ->call('save')->assertHasNoFormErrors();

        $admin = User::findOrFail(1);
        $this->assertStringStartsWith('foto-admin/'.bin2hex('1').'/', $admin->foto);
        Storage::disk('local')->assertExists($admin->foto);
        $this->assertSame(route('admin.foto'), $admin->getFilamentAvatarUrl());
        $this->get('/admin/profile')->assertOk()->assertSee(route('admin.foto'));
        $this->get(route('admin.foto'))->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs(User::findOrFail(2), 'web');
        $this->get(route('admin.foto'))->assertNotFound();
        DB::table('users')->where('id', 2)->update(['foto' => $admin->foto]);
        $this->actingAs(User::findOrFail(2), 'web');
        $this->get(route('admin.foto'))->assertNotFound();
    }

    public function test_photo_can_be_replaced_and_removed(): void
    {
        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['foto' => $this->photo()])
            ->call('save')->assertHasNoFormErrors();
        $original = User::findOrFail(1)->foto;

        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['foto' => null])
            ->fillForm(['foto' => [$this->photo()]])
            ->call('save')->assertHasNoFormErrors();
        $replacement = User::findOrFail(1)->foto;
        $this->assertNotSame($original, $replacement);
        $this->assertStringStartsWith('foto-admin/'.bin2hex('1').'/', $replacement);
        Storage::disk('local')->assertExists($replacement);

        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['foto' => null])
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('users', ['id' => 1, 'foto' => null]);
        $this->assertNull(User::findOrFail(1)->getFilamentAvatarUrl());
        $this->get(route('admin.foto'))->assertNotFound();
    }

    public function test_photo_type_and_foreign_paths_are_rejected(): void
    {
        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['foto' => UploadedFile::fake()->create('file.txt', 10, 'text/plain')])
            ->call('save')->assertHasFormErrors(['foto']);

        $foreignPath = 'foto-admin/'.bin2hex('2').'/secret.jpg';
        Storage::disk('local')->put($foreignPath, 'secret');
        Livewire::test(EditBiodataAdmin::class)
            ->set('data.foto', ['file' => $foreignPath])
            ->call('save')->assertHasFormErrors(['foto']);

        $this->assertDatabaseHas('users', ['id' => 1, 'foto' => null]);
        Storage::disk('local')->assertExists($foreignPath);
    }

    public function test_photo_size_is_limited(): void
    {
        Livewire::test(EditBiodataAdmin::class)
            ->fillForm(['foto' => $this->photo(str_repeat('x', 2048 * 1024))])
            ->call('save')->assertHasFormErrors(['foto']);

        $this->assertDatabaseHas('users', ['id' => 1, 'foto' => null]);
    }

    public function test_profile_and_photo_require_admin_authentication(): void
    {
        auth('web')->logout();

        $this->get('/admin/profile')->assertRedirect();
        $this->get(route('admin.foto'))->assertRedirect();
    }

    private function photo(string $padding = ''): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'foto.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l1sAAAAASUVORK5CYII=').$padding,
        );
    }
}
