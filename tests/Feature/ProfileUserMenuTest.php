<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ProfileUserMenuTest extends TestCase
{
    public function test_profile_menu_shows_the_current_users_name_and_links_to_biodata(): void
    {
        $users = [
            ['admin', 'web', new User(['name' => 'Admin Satu']), 'Admin Satu'],
            ['dosen', 'dosen', new Dosen(['nidn' => '123', 'nama_dosen' => 'Dosen Dua']), 'Dosen Dua'],
            ['mahasiswa', 'mahasiswa', new Mahasiswa(['nim' => '456', 'nama_lengkap' => 'Mahasiswa Tiga']), 'Mahasiswa Tiga'],
        ];

        foreach ($users as [$panel, $guard, $user, $name]) {
            Filament::setCurrentPanel(Filament::getPanel($panel));
            $this->actingAs($user, $guard);

            $html = Blade::render('<x-filament-panels::user-menu />');
            $document = new DOMDocument;
            $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
            $links = (new DOMXPath($document))->query('//a[@href="'.route("filament.{$panel}.auth.profile").'"]');

            $this->assertCount(1, $links, $panel);
            $this->assertSame($name, trim($links->item(0)->textContent), $panel);
        }
    }
}
