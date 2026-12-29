<?php

namespace Tests\Feature;

use App\Filament\Resources\MahasiswaResource;
use App\Filament\Resources\MahasiswaResource\Pages\ListMahasiswas;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Js;
use Livewire\Livewire;
use Tests\TestCase;

class MahasiswaAdminDeleteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('program_studis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_prodi');
        });
        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->foreignId('id_prodi');
            $table->string('angkatan');
            $table->timestamps();
        });
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Informatika']);
        DB::table('mahasiswas')->insert([
            ['nim' => '00123', 'nama_lengkap' => 'Mahasiswa Satu', 'id_prodi' => 1, 'angkatan' => '2024'],
            ['nim' => '00456', 'nama_lengkap' => 'Mahasiswa Dua', 'id_prodi' => 1, 'angkatan' => '2024'],
        ]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['name' => 'Admin']), 'web');
        DeleteRestrictedMahasiswaResource::$allowDelete = true;
    }

    public function test_delete_opens_filament_confirmation_and_cancel_preserves_student(): void
    {
        $component = Livewire::test(ListMahasiswas::class)
            ->assertSee('Mahasiswa Satu')
            ->assertDontSee('wire:confirm', false)
            ->assertSee("mountAction('deleteMahasiswa'", false);

        $document = new \DOMDocument;
        $document->loadHTML($component->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $buttons = (new \DOMXPath($document))->query('//tr[@*[name()="wire:key"]="mhs-row-00123"]//button[contains(@*[name()="wire:click"], "deleteMahasiswa")]');
        $this->assertCount(1, $buttons);
        $this->assertSame("mountAction('deleteMahasiswa', ".Js::from(['key' => '00123']).')', $buttons->item(0)->getAttribute('wire:click'));

        $component->mountAction('deleteMahasiswa', ['key' => '00123'])
            ->assertActionMounted('deleteMahasiswa')
            ->assertSee('Delete Student')
            ->assertSee('Are you sure you want to delete this student?')
            ->assertSee('Delete')
            ->assertSee('Cancel');

        $this->assertDatabaseHas('mahasiswas', ['nim' => '00123']);
        $component->unmountAction()->assertActionNotMounted('deleteMahasiswa');
        $this->assertDatabaseHas('mahasiswas', ['nim' => '00123']);
    }

    public function test_confirm_deletes_only_selected_student_and_missing_student_is_safe(): void
    {
        Livewire::test(ListMahasiswas::class)
            ->mountAction('deleteMahasiswa', ['key' => '00123'])
            ->callMountedAction()
            ->assertNotified('Student deleted successfully');

        $this->assertDatabaseMissing('mahasiswas', ['nim' => '00123']);
        $this->assertDatabaseHas('mahasiswas', ['nim' => '00456']);

        Livewire::test(ListMahasiswas::class)
            ->mountAction('deleteMahasiswa', ['key' => '00123'])
            ->callMountedAction()
            ->assertNotified('Student not found');
        $this->assertDatabaseHas('mahasiswas', ['nim' => '00456']);
    }

    public function test_invalid_student_key_shows_error(): void
    {
        Livewire::test(ListMahasiswas::class)
            ->mountAction('deleteMahasiswa', ['key' => []])
            ->callMountedAction()
            ->assertNotified('Invalid student identifier');

        $this->assertDatabaseCount('mahasiswas', 2);
    }

    public function test_authorization_is_checked_again_when_confirming(): void
    {
        $component = Livewire::test(DeleteRestrictedMahasiswaList::class)
            ->mountAction('deleteMahasiswa', ['key' => '00123']);

        DeleteRestrictedMahasiswaResource::$allowDelete = false;

        $component->callMountedAction()
            ->assertNotified('You are not authorized to delete this student');
        $this->assertDatabaseHas('mahasiswas', ['nim' => '00123']);

        Livewire::test(DeleteRestrictedMahasiswaList::class)
            ->assertDontSee("mountAction('deleteMahasiswa'", false)
            ->mountAction('deleteMahasiswa', ['key' => '00123'])
            ->callMountedAction();
        $this->assertDatabaseHas('mahasiswas', ['nim' => '00123']);
    }
}

class DeleteRestrictedMahasiswaResource extends MahasiswaResource
{
    protected static ?string $slug = 'mahasiswas';

    public static bool $allowDelete = true;

    public static function canDelete(Model $record): bool
    {
        return static::$allowDelete;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }
}

class DeleteRestrictedMahasiswaList extends ListMahasiswas
{
    protected static string $resource = DeleteRestrictedMahasiswaResource::class;
}
