<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Kontak;
use Tests\TestCase;

class KontakTest extends TestCase
{
    use RefreshDatabase;

    public function test_kontak_page_lists_all_contacts_and_message_excerpts(): void
    {
        $longMessage = str_repeat('Awal pesan. ', 10).'AKHIR-RAHASIA';

        for ($number = 1; $number <= 15; $number++) {
            Kontak::create([
                'nama' => "Kontak {$number}",
                'email' => "kontak{$number}@example.com",
                'pesan' => $number === 1 ? $longMessage : "Pesan {$number}",
            ]);
        }

        $response = $this->get('/kontak');

        $response->assertOk()
            ->assertViewIs('kontak.index')
            ->assertSee('Les Laravel')
            ->assertSee('Daftar Kontak')
            ->assertSee('Awal pesan.')
            ->assertDontSee('AKHIR-RAHASIA');

        for ($number = 1; $number <= 15; $number++) {
            $response->assertSee("Kontak {$number}")
                ->assertSee("kontak{$number}@example.com");
        }
    }

    public function test_kontak_page_shows_empty_state_when_no_contacts_exist(): void
    {
        $response = $this->get('/kontak');

        $response->assertOk()
            ->assertSee('Belum ada kontak.');
    }

    public function test_kontak_create_page_renders_the_contact_form(): void
    {
        $response = $this->get('/kontak/create');

        $response->assertOk()
            ->assertViewIs('kontak.create')
            ->assertSee('name="nama"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="pesan"', false);
    }

    public function test_valid_contact_submission_is_saved_and_redirects(): void
    {
        $contact = [
            'nama' => 'Ayu',
            'email' => 'ayu@example.com',
            'pesan' => 'Mohon informasi lebih lanjut.',
        ];

        $response = $this->post('/kontak', $contact);

        $response->assertRedirect(route('kontak.index'))
            ->assertSessionHas('sukses', 'Pesan kontak berhasil dikirim.');
        $this->assertDatabaseHas('kontak', $contact);
    }

    public function test_empty_contact_submission_is_rejected_without_saving(): void
    {
        $response = $this->post('/kontak', []);

        $response->assertSessionHasErrors([
            'nama' => 'The nama field is required.',
            'email' => 'The email field is required.',
            'pesan' => 'The pesan field is required.',
        ]);
        $this->assertDatabaseCount('kontak', 0);
    }

    public function test_duplicate_email_is_rejected_without_saving(): void
    {
        $contact = [
            'nama' => 'Ayu',
            'email' => 'ayu@example.com',
            'pesan' => 'Pesan pertama.',
        ];

        $this->post('/kontak', $contact);

        $response = $this->from('/kontak')->post('/kontak', [
            ...$contact,
            'pesan' => 'Pesan kedua.',
        ]);

        $response->assertRedirect('/kontak')
            ->assertSessionHasErrors([
                'email' => 'The email has already been taken.',
            ]);
        $this->assertDatabaseCount('kontak', 1);
    }

    public function test_invalid_email_is_rejected_without_saving(): void
    {
        $response = $this->post('/kontak', [
            'nama' => 'Ayu',
            'email' => 'bukan-email',
            'pesan' => 'Mohon informasi lebih lanjut.',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'The email field must be a valid email address.',
        ]);
        $this->assertDatabaseCount('kontak', 0);
    }
}
