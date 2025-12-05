<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch\Branch;
use App\Models\Form;
use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FilterController extends Controller
{
    /**
     * Get list of branches accessible by the authenticated user
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getBranches(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            $guard = auth()->getDefaultDriver();

            // Super admin can see all branches
            if (isset($user->is_super_admin) && $user->is_super_admin) {
                $branches = Branch::withoutGlobalScope('branch_scope')
                    ->with(['client' => function ($query) {
                        $query->withoutGlobalScope('client_scope');
                    }])
                    ->with('translations')
                    ->get()
                    ->map(function ($branch) {
                        return [
                            'id' => $branch->id,
                            'name' => $branch->name ?? 'Branch #' . $branch->id,
                            'client_id' => $branch->client_id,
                            'client_name' => $branch->client?->name ?? null,
                        ];
                    })
                    ->sortBy('name')
                    ->values();
            } else {
                // Regular users - only their assigned branches
                $branchIds = $user->branches->pluck('id')->toArray();
                $branches = Branch::withoutGlobalScope('branch_scope')
                    ->with(['client' => function ($query) {
                        $query->withoutGlobalScope('client_scope');
                    }])
                    ->with('translations')
                    ->whereIn('id', $branchIds)
                    ->get()
                    ->map(function ($branch) {
                        return [
                            'id' => $branch->id,
                            'name' => $branch->name ?? 'Branch #' . $branch->id,
                            'client_id' => $branch->client_id,
                            'client_name' => $branch->client?->name ?? null,
                        ];
                    })
                    ->sortBy('name')
                    ->values();
            }

            return response()->json([
                'success' => true,
                'data' => $branches,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load branches: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get list of forms
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getForms(Request $request): JsonResponse
    {
        try {
            $forms = Form::get()
                ->map(function ($form) {
                    $title = is_array($form->title) ? ($form->title['en'] ?? $form->title['ar'] ?? 'Untitled') : $form->title;
                    return [
                        'id' => $form->id,
                        'title' => $title,
                    ];
                })
                ->sortBy('title')
                ->values();

            return response()->json([
                'success' => true,
                'data' => $forms,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load forms: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get list of clients accessible by the authenticated user
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getClients(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            $guard = auth()->getDefaultDriver();

            // Super admin can see all clients
            if (isset($user->is_super_admin) && $user->is_super_admin) {
                $clients = Client::withoutGlobalScope('client_scope')
                    ->get()
                    ->map(function ($client) {
                        return [
                            'id' => $client->id,
                            'name' => $client->name,
                        ];
                    })
                    ->sortBy('name')
                    ->values();
            } else {
                // Regular users - only clients from their assigned branches
                $branchIds = $user->branches->pluck('id')->toArray();
                $clientIds = Branch::whereIn('id', $branchIds)->pluck('client_id')->unique();
                
                $clients = Client::withoutGlobalScope('client_scope')
                    ->whereIn('id', $clientIds)
                    ->get()
                    ->map(function ($client) {
                        return [
                            'id' => $client->id,
                            'name' => $client->name,
                        ];
                    })
                    ->sortBy('name')
                    ->values();
            }

            return response()->json([
                'success' => true,
                'data' => $clients,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load clients: ' . $e->getMessage(),
            ], 500);
        }
    }
}

