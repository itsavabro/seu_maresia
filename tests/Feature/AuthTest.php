<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/tela-pedidos')->assertRedirect('/login');
        $this->get('/historico-diario')->assertRedirect('/login');
        $this->get('/cardapio')->assertRedirect('/login');
    }

    public function test_login_screen_renders_with_seu_maresia_branding(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Seu Maresia');
    }

    public function test_team_member_can_authenticate_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'equipe@seumaresia.com.br',
            'password' => Hash::make('maresia123'),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'equipe@seumaresia.com.br')
            ->set('password', 'maresia123')
            ->call('authenticate')
            ->assertRedirect(route('tables.index'));

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'equipe@seumaresia.com.br',
            'password' => Hash::make('maresia123'),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'equipe@seumaresia.com.br')
            ->set('password', 'senha-errada')
            ->call('authenticate')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }
}
