<?php

namespace Tests\Feature;

use App\Models\Catatan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_catatan_page_displays_all_saved_notes(): void
    {
        for ($number = 1; $number <= 15; $number++) {
            Catatan::create([
                'judul' => "Catatan {$number}",
                'isi' => "Isi catatan {$number}",
            ]);
        }

        $response = $this->get('/catatan');

        $response->assertOk()
            ->assertViewIs('catatan.index');

        for ($number = 1; $number <= 15; $number++) {
            $response->assertSee("Catatan {$number}");
        }
    }
}
