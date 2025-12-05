<?php

namespace App\Jobs;

use App\Models\FormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AutoLockSubmissions implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $lockedCount = 0;
        
        $submissions = FormSubmission::whereNotNull('submitted_at')
            ->where('manually_locked', false)
            ->whereHas('visit', function ($query) {
                $query->where('status', 'completed')
                    ->whereHas('client', function ($clientQuery) {
                        $clientQuery->withoutGlobalScope('client_scope')
                            ->whereNotNull('auto_lock_after')
                            ->where('auto_lock_after', '>', 0);
                    });
            })
            ->with(['visit.client' => function ($query) {
                $query->withoutGlobalScope('client_scope');
            }])
            ->get();
        
        foreach ($submissions as $submission) {
            $client = $submission->visit->client ?? null;
            
            if (!$client || !$client->auto_lock_after) {
                continue;
            }
            
            $submittedAt = $submission->submitted_at;
            $autoLockAfterHours = $client->auto_lock_after;
            $lockTime = $submittedAt->copy()->addHours($autoLockAfterHours);
            
            if (Carbon::now()->gte($lockTime)) {
                $submissionData = $submission->submission_data ?? [];
                
                if (!isset($submissionData['is_locked']) || !$submissionData['is_locked']) {
                    $submissionData['is_locked'] = true;
                    
                    $submission->submission_data = $submissionData;
                    $submission->save();
                    
                    $lockedCount++;
                    
                    Log::info('Auto-locked submission', [
                        'submission_id' => $submission->id,
                        'visit_id' => $submission->visit_id,
                        'client_id' => $client->id,
                        'submitted_at' => $submittedAt->toDateTimeString(),
                        'auto_lock_after_hours' => $autoLockAfterHours,
                    ]);
                }
            }
        }
        
        if ($lockedCount > 0) {
            Log::info("Auto-locked {$lockedCount} submissions");
        }
    }
}
