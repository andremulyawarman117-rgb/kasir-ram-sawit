<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /** Pengunjung yang belum login diarahkan ke halaman masuk, dan halaman masuk bisa dibuka. */
    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }

    public function test_file_pwa_tersedia(): void
    {
        foreach (['manifest.json', 'sw.js', 'offline.html', 'css/app.css', 'js/alpine.min.js', 'js/pwa.js'] as $f) {
            $this->assertFileExists(public_path($f));
        }
        $m = json_decode(file_get_contents(public_path('manifest.json')), true);
        $this->assertSame('standalone', $m['display']);
        foreach ($m['icons'] as $ik) {
            $this->assertFileExists(public_path(ltrim($ik['src'], '/')));
        }
    }
}
