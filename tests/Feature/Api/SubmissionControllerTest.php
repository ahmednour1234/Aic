<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Branch\Branch;
use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Visit;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class SubmissionControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $admin;
    protected $token;
    protected $client;
    protected $branch;
    protected $form;
    protected $visit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = Client::factory()->create();
        $this->branch = Branch::factory()->create(['client_id' => $this->client->id]);
        $this->admin = Admin::factory()->create();
        $this->admin->branches()->attach($this->branch->id);
        $this->form = Form::factory()->create();
        $this->visit = Visit::factory()->create([
            'branch_id' => $this->branch->id,
            'form_id' => $this->form->id,
        ]);

        $this->token = JWTAuth::customClaims(['guard' => 'admin'])->fromUser($this->admin);
    }

    /** @test */
    public function authenticated_admin_can_get_form_structure_for_visit()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/visits/{$this->visit->id}/form");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'form_id',
                    'title',
                    'language',
                    'has_pass_fail',
                    'sections',
                ],
            ])
            ->assertJson([
                'success' => true,
            ]);
    }

    /** @test */
    public function authenticated_admin_can_save_submission()
    {
        $submissionData = [
            'submission_data' => [
                'sections' => [
                    [
                        'id' => 1,
                        'title' => ['en' => 'Test Section'],
                        'weight' => 100,
                        'deduction' => 0,
                        'additional_deduction' => 0,
                        'fields' => [
                            [
                                'id' => 1,
                                'type' => 'boolean',
                                'answer' => 1,
                                'is_na' => false,
                                'weight' => 100,
                            ],
                        ],
                        'subsections' => [],
                    ],
                ],
                'field_comments' => [],
                'is_locked' => false,
            ],
            'is_complete' => false,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/visits/{$this->visit->id}/submission", $submissionData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'visit_id',
                    'total_score',
                    'pass_fail_status',
                    'status',
                ],
            ])
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('form_submissions', [
            'visit_id' => $this->visit->id,
        ]);
    }

    /** @test */
    public function authenticated_admin_can_view_existing_submission()
    {
        $submission = FormSubmission::create([
            'visit_id' => $this->visit->id,
            'form_id' => $this->form->id,
            'submission_data' => [
                'sections' => [],
                'field_comments' => [],
                'is_locked' => false,
            ],
            'total_score' => 100,
            'pass_fail_status' => 'pass',
            'total_deductions' => 0,
            'na_field_count' => 0,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/visits/{$this->visit->id}/submission");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'visit_id',
                    'submission_data',
                    'total_score',
                    'pass_fail_status',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $submission->id,
                    'visit_id' => $this->visit->id,
                ],
            ]);
    }

    /** @test */
    public function authenticated_admin_can_add_comment_to_field()
    {
        FormSubmission::create([
            'visit_id' => $this->visit->id,
            'form_id' => $this->form->id,
            'submission_data' => [
                'sections' => [],
                'field_comments' => [],
                'is_locked' => false,
            ],
            'total_score' => 100,
            'pass_fail_status' => 'pass',
            'total_deductions' => 0,
            'na_field_count' => 0,
        ]);

        $commentData = [
            'field_key' => 'field_1',
            'text' => 'This is a test comment',
            'attachments' => [],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/visits/{$this->visit->id}/comments", $commentData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Comment added successfully.',
            ]);
    }

    /** @test */
    public function authenticated_admin_can_update_own_comment()
    {
        $submission = FormSubmission::create([
            'visit_id' => $this->visit->id,
            'form_id' => $this->form->id,
            'submission_data' => [
                'sections' => [],
                'field_comments' => [
                    'field_1' => [
                        [
                            'text' => 'Original comment',
                            'commenter_id' => $this->admin->id,
                            'commenter_type' => get_class($this->admin),
                            'commenter_name' => $this->admin->name,
                            'attachments' => [],
                            'created_at' => now()->toDateTimeString(),
                        ],
                    ],
                ],
                'is_locked' => false,
            ],
            'total_score' => 100,
            'pass_fail_status' => 'pass',
            'total_deductions' => 0,
            'na_field_count' => 0,
        ]);

        $updateData = [
            'text' => 'Updated comment',
            'attachments' => [],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/visits/{$this->visit->id}/comments/field_1/0", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Comment updated successfully.',
            ]);
    }

    /** @test */
    public function authenticated_admin_can_delete_own_comment()
    {
        $submission = FormSubmission::create([
            'visit_id' => $this->visit->id,
            'form_id' => $this->form->id,
            'submission_data' => [
                'sections' => [],
                'field_comments' => [
                    'field_1' => [
                        [
                            'text' => 'Comment to delete',
                            'commenter_id' => $this->admin->id,
                            'commenter_type' => get_class($this->admin),
                            'commenter_name' => $this->admin->name,
                            'attachments' => [],
                            'created_at' => now()->toDateTimeString(),
                        ],
                    ],
                ],
                'is_locked' => false,
            ],
            'total_score' => 100,
            'pass_fail_status' => 'pass',
            'total_deductions' => 0,
            'na_field_count' => 0,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson("/api/visits/{$this->visit->id}/comments/field_1/0");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Comment deleted successfully.',
            ]);
    }

    /** @test */
    public function admin_cannot_access_submission_from_unauthorized_branch()
    {
        $otherBranch = Branch::factory()->create(['client_id' => $this->client->id]);
        $otherVisit = Visit::factory()->create([
            'branch_id' => $otherBranch->id,
            'form_id' => $this->form->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/visits/{$otherVisit->id}/form");

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Visit not found or access denied.',
            ]);
    }

    /** @test */
    public function saving_submission_requires_submission_data()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/visits/{$this->visit->id}/submission", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['submission_data']);
    }

    /** @test */
    public function adding_comment_requires_field_key_and_text()
    {
        FormSubmission::create([
            'visit_id' => $this->visit->id,
            'form_id' => $this->form->id,
            'submission_data' => ['sections' => [], 'field_comments' => []],
            'total_score' => 100,
            'pass_fail_status' => 'pass',
            'total_deductions' => 0,
            'na_field_count' => 0,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/visits/{$this->visit->id}/comments", []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['field_key', 'text']);
    }
}

