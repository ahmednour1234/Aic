<?php

namespace Tests\Unit\Repositories;

use App\Models\Admin;
use App\Models\Branch\Branch;
use App\Models\Client;
use App\Models\Form;
use App\Models\Visit;
use App\Repositories\VisitRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VisitRepositoryTest extends TestCase
{
    use DatabaseTransactions;

    protected $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new VisitRepository();
    }

    /** @test */
    public function it_can_get_visits_for_user_filtered_by_branches()
    {
        $client = Client::factory()->create();
        $branch1 = Branch::factory()->create(['client_id' => $client->id]);
        $branch2 = Branch::factory()->create(['client_id' => $client->id]);
        $branch3 = Branch::factory()->create(['client_id' => $client->id]);

        $admin = Admin::factory()->create();
        $admin->branches()->attach([$branch1->id, $branch2->id]);

        $form = Form::factory()->create();

        // Create visits in branches the admin has access to
        $visit1 = Visit::factory()->create(['branch_id' => $branch1->id, 'form_id' => $form->id]);
        $visit2 = Visit::factory()->create(['branch_id' => $branch2->id, 'form_id' => $form->id]);
        
        // Create visit in branch the admin doesn't have access to
        $visit3 = Visit::factory()->create(['branch_id' => $branch3->id, 'form_id' => $form->id]);

        $visits = $this->repository->getVisitsForUser($admin, 'admin');

        $this->assertCount(2, $visits);
        $this->assertTrue($visits->contains('id', $visit1->id));
        $this->assertTrue($visits->contains('id', $visit2->id));
        $this->assertFalse($visits->contains('id', $visit3->id));
    }

    /** @test */
    public function it_returns_empty_collection_for_user_with_no_branches()
    {
        $admin = Admin::factory()->create();

        $visits = $this->repository->getVisitsForUser($admin, 'admin');

        $this->assertCount(0, $visits);
    }

    /** @test */
    public function it_can_filter_visits_by_status()
    {
        $client = Client::factory()->create();
        $branch = Branch::factory()->create(['client_id' => $client->id]);
        $admin = Admin::factory()->create();
        $admin->branches()->attach($branch->id);
        $form = Form::factory()->create();

        Visit::factory()->create(['branch_id' => $branch->id, 'form_id' => $form->id, 'status' => 'in_progress']);
        Visit::factory()->create(['branch_id' => $branch->id, 'form_id' => $form->id, 'status' => 'completed']);

        $visits = $this->repository->getVisitsForUser($admin, 'admin', ['status' => 'in_progress']);

        $this->assertCount(1, $visits);
        $this->assertEquals('in_progress', $visits->first()->status);
    }

    /** @test */
    public function it_can_create_visit_with_branch_access_check()
    {
        $client = Client::factory()->create();
        $branch = Branch::factory()->create(['client_id' => $client->id]);
        $admin = Admin::factory()->create();
        $admin->branches()->attach($branch->id);
        $form = Form::factory()->create();

        $visitData = [
            'branch_id' => $branch->id,
            'form_id' => $form->id,
            'check_in_date' => now(),
            'notes' => 'Test visit',
        ];

        $visit = $this->repository->create($visitData, $admin);

        $this->assertInstanceOf(Visit::class, $visit);
        $this->assertEquals($branch->id, $visit->branch_id);
        $this->assertEquals($admin->id, $visit->created_by);
    }

    /** @test */
    public function it_prevents_creating_visit_in_unauthorized_branch()
    {
        $client = Client::factory()->create();
        $branch1 = Branch::factory()->create(['client_id' => $client->id]);
        $branch2 = Branch::factory()->create(['client_id' => $client->id]);
        $admin = Admin::factory()->create();
        $admin->branches()->attach($branch1->id);
        $form = Form::factory()->create();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Unauthorized: You do not have access to this branch.');

        $visitData = [
            'branch_id' => $branch2->id,
            'form_id' => $form->id,
            'check_in_date' => now(),
        ];

        $this->repository->create($visitData, $admin);
    }

    /** @test */
    public function it_can_get_single_visit_by_id_for_authorized_user()
    {
        $client = Client::factory()->create();
        $branch = Branch::factory()->create(['client_id' => $client->id]);
        $admin = Admin::factory()->create();
        $admin->branches()->attach($branch->id);
        $form = Form::factory()->create();

        $visit = Visit::factory()->create(['branch_id' => $branch->id, 'form_id' => $form->id]);

        $foundVisit = $this->repository->getVisitByIdForUser($visit->id, $admin);

        $this->assertNotNull($foundVisit);
        $this->assertEquals($visit->id, $foundVisit->id);
    }

    /** @test */
    public function it_returns_null_for_visit_in_unauthorized_branch()
    {
        $client = Client::factory()->create();
        $branch1 = Branch::factory()->create(['client_id' => $client->id]);
        $branch2 = Branch::factory()->create(['client_id' => $client->id]);
        $admin = Admin::factory()->create();
        $admin->branches()->attach($branch1->id);
        $form = Form::factory()->create();

        $visit = Visit::factory()->create(['branch_id' => $branch2->id, 'form_id' => $form->id]);

        $foundVisit = $this->repository->getVisitByIdForUser($visit->id, $admin);

        $this->assertNull($foundVisit);
    }

    /** @test */
    public function it_can_update_visit_with_branch_access_check()
    {
        $client = Client::factory()->create();
        $branch = Branch::factory()->create(['client_id' => $client->id]);
        $admin = Admin::factory()->create();
        $admin->branches()->attach($branch->id);
        $form = Form::factory()->create();

        $visit = Visit::factory()->create(['branch_id' => $branch->id, 'form_id' => $form->id, 'notes' => 'Original']);

        $updatedVisit = $this->repository->update($visit, ['notes' => 'Updated'], $admin);

        $this->assertEquals('Updated', $updatedVisit->notes);
    }

    /** @test */
    public function it_prevents_updating_visit_in_unauthorized_branch()
    {
        $client = Client::factory()->create();
        $branch1 = Branch::factory()->create(['client_id' => $client->id]);
        $branch2 = Branch::factory()->create(['client_id' => $client->id]);
        $admin = Admin::factory()->create();
        $admin->branches()->attach($branch1->id);
        $form = Form::factory()->create();

        $visit = Visit::factory()->create(['branch_id' => $branch2->id, 'form_id' => $form->id]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Unauthorized: You do not have access to this visit.');

        $this->repository->update($visit, ['notes' => 'Updated'], $admin);
    }
}

