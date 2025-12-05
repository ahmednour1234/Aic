<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Branch\Branch;
use App\Models\Client;
use App\Models\Form;
use App\Models\Visit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class VisitControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $admin;
    protected $token;
    protected $client;
    protected $branch;
    protected $form;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = Client::factory()->create();
        $this->branch = Branch::factory()->create(['client_id' => $this->client->id]);
        $this->admin = Admin::factory()->create();
        $this->admin->branches()->attach($this->branch->id);
        $this->form = Form::factory()->create();

        $this->token = JWTAuth::customClaims(['guard' => 'admin'])->fromUser($this->admin);
    }

    /** @test */
    public function authenticated_admin_can_list_visits()
    {
        Visit::factory()->count(3)->create([
            'branch_id' => $this->branch->id,
            'form_id' => $this->form->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/visits');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'branch',
                        'form',
                        'check_in_date',
                        'status',
                    ],
                ],
            ])
            ->assertJsonCount(3, 'data');
    }

    /** @test */
    public function admin_only_sees_visits_from_their_branches()
    {
        $otherBranch = Branch::factory()->create(['client_id' => $this->client->id]);

        Visit::factory()->create(['branch_id' => $this->branch->id, 'form_id' => $this->form->id]);
        Visit::factory()->create(['branch_id' => $otherBranch->id, 'form_id' => $this->form->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/visits');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    /** @test */
    public function authenticated_admin_can_create_visit()
    {
        $visitData = [
            'branch_id' => $this->branch->id,
            'form_id' => $this->form->id,
            'check_in_date' => now()->toDateString(),
            'notes' => 'Test visit',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/visits', $visitData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'branch',
                    'form',
                    'status',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'notes' => 'Test visit',
                ],
            ]);

        $this->assertDatabaseHas('visits', [
            'branch_id' => $this->branch->id,
            'form_id' => $this->form->id,
            'notes' => 'Test visit',
        ]);
    }

    /** @test */
    public function admin_cannot_create_visit_in_unauthorized_branch()
    {
        $otherBranch = Branch::factory()->create(['client_id' => $this->client->id]);

        $visitData = [
            'branch_id' => $otherBranch->id,
            'form_id' => $this->form->id,
            'check_in_date' => now()->toDateString(),
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/visits', $visitData);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
            ]);
    }

    /** @test */
    public function authenticated_admin_can_view_visit_details()
    {
        $visit = Visit::factory()->create([
            'branch_id' => $this->branch->id,
            'form_id' => $this->form->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/visits/{$visit->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'branch' => ['id', 'name', 'client'],
                    'form' => ['id', 'title'],
                    'status',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $visit->id,
                ],
            ]);
    }

    /** @test */
    public function admin_cannot_view_visit_from_unauthorized_branch()
    {
        $otherBranch = Branch::factory()->create(['client_id' => $this->client->id]);
        $visit = Visit::factory()->create([
            'branch_id' => $otherBranch->id,
            'form_id' => $this->form->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/visits/{$visit->id}");

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Visit not found or access denied.',
            ]);
    }

    /** @test */
    public function authenticated_admin_can_update_visit()
    {
        $visit = Visit::factory()->create([
            'branch_id' => $this->branch->id,
            'form_id' => $this->form->id,
            'notes' => 'Original notes',
        ]);

        $updateData = [
            'notes' => 'Updated notes',
            'status' => 'completed',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/visits/{$visit->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'notes' => 'Updated notes',
                    'status' => 'completed',
                ],
            ]);

        $this->assertDatabaseHas('visits', [
            'id' => $visit->id,
            'notes' => 'Updated notes',
            'status' => 'completed',
        ]);
    }

    /** @test */
    public function authenticated_admin_can_delete_visit()
    {
        $visit = Visit::factory()->create([
            'branch_id' => $this->branch->id,
            'form_id' => $this->form->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson("/api/visits/{$visit->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Visit deleted successfully.',
            ]);

        $this->assertDatabaseMissing('visits', [
            'id' => $visit->id,
            'deleted_at' => null,
        ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_visits()
    {
        $response = $this->getJson('/api/visits');

        $response->assertStatus(401);
    }

    /** @test */
    public function visit_list_can_be_filtered_by_status()
    {
        Visit::factory()->create([
            'branch_id' => $this->branch->id,
            'form_id' => $this->form->id,
            'status' => 'in_progress',
        ]);
        Visit::factory()->create([
            'branch_id' => $this->branch->id,
            'form_id' => $this->form->id,
            'status' => 'completed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/visits?status=in_progress');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'in_progress');
    }

    /** @test */
    public function creating_visit_requires_valid_data()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/visits', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['branch_id', 'form_id']);
    }
}

