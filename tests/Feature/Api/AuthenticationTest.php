<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Branch\Branch;
use App\Models\Client;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /** @test */
    public function admin_can_login_with_valid_credentials()
    {
        $admin = Admin::factory()->create([
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->postJson('/api/login', [
            'email' => 'admin@test.com',
            'password' => 'password123',
            'guard' => 'admin',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'token',
                    'token_type',
                    'expires_in',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'guard',
                        'branches',
                    ],
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'token_type' => 'bearer',
                    'user' => [
                        'email' => 'admin@test.com',
                        'guard' => 'admin',
                    ],
                ],
            ]);
    }

    /** @test */
    public function admin_login_fails_with_invalid_credentials()
    {
        $admin = Admin::factory()->create([
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@test.com',
            'password' => 'wrongpassword',
            'guard' => 'admin',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Invalid credentials',
            ]);
    }

    /** @test */
    public function login_requires_guard_parameter()
    {
        $response = $this->postJson('/api/login', [
            'email' => 'admin@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['guard']);
    }

    /** @test */
    public function authenticated_admin_can_get_profile()
    {
        $client = Client::factory()->create();
        $branch = Branch::factory()->create(['client_id' => $client->id]);
        
        $admin = Admin::factory()->create();
        $admin->branches()->attach($branch->id);

        $token = JWTAuth::customClaims(['guard' => 'admin'])->fromUser($admin);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/profile');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'guard',
                    'branches',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $admin->id,
                    'email' => $admin->email,
                    'guard' => 'admin',
                ],
            ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_profile()
    {
        $response = $this->getJson('/api/profile');

        $response->assertStatus(401);
    }

    /** @test */
    public function authenticated_admin_can_logout()
    {
        $admin = Admin::factory()->create();
        $token = JWTAuth::customClaims(['guard' => 'admin'])->fromUser($admin);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Successfully logged out',
            ]);
    }

    /** @test */
    public function authenticated_admin_can_refresh_token()
    {
        $admin = Admin::factory()->create();
        $token = JWTAuth::customClaims(['guard' => 'admin'])->fromUser($admin);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/refresh');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'token',
                    'token_type',
                    'expires_in',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'token_type' => 'bearer',
                ],
            ]);
    }

    /** @test */
    public function admin_login_returns_branches_with_client_info()
    {
        $client = Client::factory()->create(['name' => 'Test Client']);
        $branch = Branch::factory()->create([
            'client_id' => $client->id,
        ]);
        
        // Add branch translation
        \DB::table('branch_translations')->insert([
            'branch_id' => $branch->id,
            'locale' => 'en',
            'name' => 'Test Branch',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $admin = Admin::factory()->create([
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
        ]);
        $admin->branches()->attach($branch->id);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@test.com',
            'password' => 'password123',
            'guard' => 'admin',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.user.branches.0.id', $branch->id)
            ->assertJsonPath('data.user.branches.0.name', 'Test Branch')
            ->assertJsonPath('data.user.branches.0.client.id', $client->id)
            ->assertJsonPath('data.user.branches.0.client.name', 'Test Client');
    }
}

