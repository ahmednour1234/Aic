<?php

namespace Tests\Unit\Services;

use App\Models\Admin;
use App\Models\Branch\Branch;
use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Visit;
use App\Repositories\SubmissionRepository;
use App\Services\Api\SubmissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SubmissionServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected $service;
    protected $admin;
    protected $visit;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->service = new SubmissionService(new SubmissionRepository());

        $client = Client::factory()->create();
        $branch = Branch::factory()->create(['client_id' => $client->id]);
        $this->admin = Admin::factory()->create();
        $this->admin->branches()->attach($branch->id);
        
        $form = Form::factory()->create();
        $this->visit = Visit::factory()->create([
            'branch_id' => $branch->id,
            'form_id' => $form->id,
        ]);
    }

    /** @test */
    public function it_can_calculate_score_for_boolean_fields()
    {
        $submissionData = [
            'submission_data' => [
                'sections' => [
                    [
                        'id' => 1,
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
            ],
        ];

        $submission = $this->service->saveSubmission($this->visit, $submissionData, $this->admin, false);

        $this->assertEquals(100, $submission->total_score);
    }

    /** @test */
    public function it_can_calculate_score_for_number_range_fields()
    {
        $submissionData = [
            'submission_data' => [
                'sections' => [
                    [
                        'id' => 1,
                        'weight' => 100,
                        'deduction' => 0,
                        'additional_deduction' => 0,
                        'fields' => [
                            [
                                'id' => 1,
                                'type' => 'number-range',
                                'answer' => 75,
                                'max' => 100,
                                'is_na' => false,
                                'weight' => 100,
                            ],
                        ],
                        'subsections' => [],
                    ],
                ],
            ],
        ];

        $submission = $this->service->saveSubmission($this->visit, $submissionData, $this->admin, false);

        $this->assertEquals(75, $submission->total_score);
    }

    /** @test */
    public function it_can_calculate_score_for_checklist_fields()
    {
        $submissionData = [
            'submission_data' => [
                'sections' => [
                    [
                        'id' => 1,
                        'weight' => 100,
                        'deduction' => 0,
                        'additional_deduction' => 0,
                        'fields' => [
                            [
                                'id' => 1,
                                'type' => 'checklist',
                                'answer' => [1, 1, 0, 1], // 3 out of 4 checked
                                'na_options' => [],
                                'is_na' => false,
                                'weight' => 100,
                            ],
                        ],
                        'subsections' => [],
                    ],
                ],
            ],
        ];

        $submission = $this->service->saveSubmission($this->visit, $submissionData, $this->admin, false);

        $this->assertEquals(75, $submission->total_score);
    }

    /** @test */
    public function it_ignores_na_fields_in_score_calculation()
    {
        $submissionData = [
            'submission_data' => [
                'sections' => [
                    [
                        'id' => 1,
                        'weight' => 100,
                        'deduction' => 0,
                        'additional_deduction' => 0,
                        'fields' => [
                            [
                                'id' => 1,
                                'type' => 'boolean',
                                'answer' => 0,
                                'is_na' => true, // N/A field
                                'weight' => 50,
                            ],
                            [
                                'id' => 2,
                                'type' => 'boolean',
                                'answer' => 1,
                                'is_na' => false,
                                'weight' => 50,
                            ],
                        ],
                        'subsections' => [],
                    ],
                ],
            ],
        ];

        $submission = $this->service->saveSubmission($this->visit, $submissionData, $this->admin, false);

        // Only field 2 is scored, field 1 is N/A
        $this->assertEquals(100, $submission->total_score);
        $this->assertEquals(1, $submission->na_field_count);
    }

    /** @test */
    public function it_applies_section_deductions()
    {
        $submissionData = [
            'submission_data' => [
                'sections' => [
                    [
                        'id' => 1,
                        'weight' => 100,
                        'deduction' => 10,
                        'additional_deduction' => 5,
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
            ],
        ];

        $submission = $this->service->saveSubmission($this->visit, $submissionData, $this->admin, false);

        $this->assertEquals(85, $submission->total_score); // 100 - 10 - 5
        $this->assertEquals(15, $submission->total_deductions);
    }

    /** @test */
    public function it_can_add_comment_to_submission()
    {
        FormSubmission::create([
            'visit_id' => $this->visit->id,
            'form_id' => $this->visit->form_id,
            'submission_data' => [
                'sections' => [],
                'field_comments' => [],
            ],
            'total_score' => 100,
            'pass_fail_status' => 'pass',
            'total_deductions' => 0,
            'na_field_count' => 0,
        ]);

        $commentData = [
            'text' => 'Test comment',
            'attachments' => [],
        ];

        $submission = $this->service->addComment($this->visit, 'field_1', $commentData, $this->admin);

        $this->assertNotEmpty($submission->submission_data['field_comments']);
        $this->assertArrayHasKey('field_1', $submission->submission_data['field_comments']);
        $this->assertEquals('Test comment', $submission->submission_data['field_comments']['field_1'][0]['text']);
    }

    /** @test */
    public function it_updates_submission_when_already_exists()
    {
        $existingSubmission = FormSubmission::create([
            'visit_id' => $this->visit->id,
            'form_id' => $this->visit->form_id,
            'submission_data' => [
                'sections' => [],
            ],
            'total_score' => 50,
            'pass_fail_status' => 'fail',
            'total_deductions' => 0,
            'na_field_count' => 0,
        ]);

        $submissionData = [
            'submission_data' => [
                'sections' => [
                    [
                        'id' => 1,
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
            ],
        ];

        $updatedSubmission = $this->service->saveSubmission($this->visit, $submissionData, $this->admin, false);

        $this->assertEquals($existingSubmission->id, $updatedSubmission->id);
        $this->assertEquals(100, $updatedSubmission->total_score);
    }

    /** @test */
    public function it_sets_submitted_by_and_date_when_complete()
    {
        $submissionData = [
            'submission_data' => [
                'sections' => [
                    [
                        'id' => 1,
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
            ],
        ];

        $submission = $this->service->saveSubmission($this->visit, $submissionData, $this->admin, true);

        $this->assertEquals($this->admin->id, $submission->submitted_by);
        $this->assertNotNull($submission->submitted_at);
    }
}

