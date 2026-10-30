<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_student_can_register(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Sam',
            'email' => 'sam@example.com',
            'password' => 'geheim123',
            'password_confirmation' => 'geheim123',
        ])
            ->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $this->assertDatabaseHas('users', ['email' => 'sam@example.com', 'is_admin' => false]);
    }

    public function test_a_student_can_log_in_and_use_the_token(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);

        $token = $this->postJson('/api/login', [
            'email' => 'sam@example.com',
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', 'sam@example.com');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);

        $this->postJson('/api/login', [
            'email' => 'sam@example.com',
            'password' => 'fout',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_register_cannot_make_someone_admin(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Sam',
            'email' => 'sam@example.com',
            'password' => 'geheim123',
            'password_confirmation' => 'geheim123',
            'is_admin' => true,
        ])->assertCreated();

        $this->assertFalse(User::first()->is_admin);
    }
}
