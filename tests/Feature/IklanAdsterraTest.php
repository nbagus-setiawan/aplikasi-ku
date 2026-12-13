<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IklanAdsterraTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_publik_menampilkan_slot_iklan_utuh(): void
    {
        foreach (['/', '/profil', '/program-pendidikan', '/pendaftaran-santri', '/pengumuman', '/kontak'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('<script async fetchpriority="high" data-cfasync="false" src="https://bauval.org/21/d2b3582db7c2c11d85b18a3dcd0f0a31"></script>', false)
                ->assertSee('<div id="container-d2b3582db7c2c11d85b18a3dcd0f0a31"></div>', false)
                ->assertSee('Iklan');
        }
    }

    public function test_halaman_login_tanpa_iklan(): void
    {
        $this->get('/login')->assertDontSee('bauval.org', false);
    }
}
