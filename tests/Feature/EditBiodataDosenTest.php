<?php

namespace Tests\Feature;

use App\Filament\EditBiodataDosen;
use App\Models\Dosen;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EditBiodataDosenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Schema::create('program_studis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_prodi');
        });
        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
            $table->string('email');
            $table->unsignedBigInteger('id_prodi');
            $table->string('foto')->nullable();
            $table->timestamps();
        });
        DB::table('program_studis')->insert([['id' => 1, 'nama_prodi' => 'Informatika'], ['id' => 2, 'nama_prodi' => 'Sistem Informasi']]);
        DB::table('dosens')->insert([
            ['nidn' => '123', 'nama_dosen' => 'Rina Kartika', 'email' => 'rina@example.test', 'id_prodi' => 1, 'foto' => null],
            ['nidn' => '999', 'nama_dosen' => 'Dosen Lain', 'email' => 'lain@example.test', 'id_prodi' => 1, 'foto' => null],
        ]);
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::findOrFail('123'), 'dosen');
    }

    public function test_built_in_profile_page_updates_only_authenticated_lecturer(): void
    {
        $this->get('/dosen/profile')->assertOk()->assertSee('Edit Biodata')->assertSee('Data Diri')->assertSee('Ganti Foto')
            ->assertSee('<span class="text-sm text-gray-500 dark:text-gray-400">Perbarui data diri sebagai dosen pengampu</span>', false);
        Livewire::test(EditBiodataDosen::class)
            ->assertFormSet(['nama_dosen' => 'Rina Kartika', 'nidn' => '123', 'id_prodi' => 1])
            ->fillForm(['nama_dosen' => 'Rina Baru', 'id_prodi' => 2, 'nidn' => '999'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('dosens', ['nidn' => '123', 'nama_dosen' => 'Rina Baru', 'id_prodi' => 2]);
        $this->assertDatabaseHas('dosens', ['nidn' => '999', 'nama_dosen' => 'Dosen Lain', 'id_prodi' => 1]);
    }

    public function test_name_and_program_are_validated(): void
    {
        Livewire::test(EditBiodataDosen::class)
            ->fillForm(['nama_dosen' => '', 'id_prodi' => 99])
            ->call('save')->assertHasFormErrors(['nama_dosen', 'id_prodi']);
        $this->assertDatabaseHas('dosens', ['nidn' => '123', 'nama_dosen' => 'Rina Kartika', 'id_prodi' => 1]);
    }

    public function test_photo_is_private_and_only_owner_can_retrieve_it(): void
    {
        Livewire::test(EditBiodataDosen::class)
            ->fillForm(['foto' => $this->photo()])
            ->call('save')->assertHasNoFormErrors();
        $path = Dosen::findOrFail('123')->foto;
        $this->assertStringStartsWith('foto-dosen/313233/', $path);
        Storage::disk('local')->assertExists($path);
        $this->assertSame(route('dosen.foto'), Dosen::findOrFail('123')->getFilamentAvatarUrl());
        $this->get('/dosen/profile')->assertOk()->assertSee(route('dosen.foto'));
        $this->get(route('dosen.foto'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs(Dosen::findOrFail('999'), 'dosen');
        $this->get(route('dosen.foto'))->assertNotFound();
    }

    public function test_photo_can_be_replaced_and_removed(): void
    {
        Livewire::test(EditBiodataDosen::class)
            ->fillForm(['foto' => $this->photo()])
            ->call('save')->assertHasNoFormErrors();
        $original = Dosen::findOrFail('123')->foto;

        Livewire::test(EditBiodataDosen::class)
            ->fillForm(['foto' => null])
            ->fillForm(['foto' => [$this->photo()]])
            ->call('save')->assertHasNoFormErrors();
        $replacement = Dosen::findOrFail('123')->foto;
        $this->assertNotSame($original, $replacement);
        Storage::disk('local')->assertExists($replacement);

        Livewire::test(EditBiodataDosen::class)
            ->fillForm(['foto' => null])
            ->call('save')->assertHasNoFormErrors();
        $this->assertNull(Dosen::findOrFail('123')->getFilamentAvatarUrl());
        $this->get(route('dosen.foto'))->assertNotFound();
    }

    public function test_photo_type_and_foreign_paths_are_rejected(): void
    {
        Livewire::test(EditBiodataDosen::class)
            ->fillForm(['foto' => UploadedFile::fake()->create('file.txt', 10, 'text/plain')])
            ->call('save')->assertHasFormErrors(['foto']);
        Storage::disk('local')->put('foto-dosen/393939/secret.jpg', 'secret');
        Livewire::test(EditBiodataDosen::class)
            ->set('data.foto', ['file' => 'foto-dosen/393939/secret.jpg'])
            ->call('save')->assertHasFormErrors(['foto']);
        $this->assertDatabaseHas('dosens', ['nidn' => '123', 'foto' => null]);
    }

    public function test_photo_size_is_limited(): void
    {
        Livewire::test(EditBiodataDosen::class)
            ->fillForm(['foto' => $this->photo(str_repeat('x', 2048 * 1024))])
            ->call('save')->assertHasFormErrors(['foto']);
        $this->assertDatabaseHas('dosens', ['nidn' => '123', 'foto' => null]);
    }

    public function test_profile_requires_lecturer_authentication(): void
    {
        auth('dosen')->logout();
        $this->get('/dosen/profile')->assertRedirect();
        $this->get(route('dosen.foto'))->assertRedirect();
    }

    private function photo(string $padding = ''): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'foto.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l1sAAAAASUVORK5CYII=').$padding,
        );
    }
}
