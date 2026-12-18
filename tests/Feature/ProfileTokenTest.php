<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_loads_with_passport_token_tables(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/profile')
            ->assertOk()
            ->assertSee('OAuth2 / REST API')
            ->assertSee('Создать токен');
    }
}
