<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login endpoint for both admin and manager
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'guard' => 'required|in:admin,manager',
        ]);

        $guard = 'api_' . $request->guard;
        $credentials = $request->only(['email', 'password']);

        if (!$token = Auth::guard($guard)->attempt($credentials)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        $user = Auth::guard($guard)->user();

        // For admin, load branches (bypass global scopes for API)
        if ($request->guard === 'admin') {
            $user->load(['branches' => function ($query) {
                $query->withoutGlobalScope('branch_scope')
                    ->with(['client' => function ($q) {
                        $q->withoutGlobalScope('client_scope');
                    }]);
            }]);
        }

        // For manager, load client and branches (bypass global scopes for API)
        if ($request->guard === 'manager') {
            $user->load([
                'client' => function ($query) {
                    $query->withoutGlobalScope('client_scope');
                },
                'branches' => function ($query) {
                    $query->withoutGlobalScope('branch_scope');
                }
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'token_type' => 'bearer',
                'expires_in' => Auth::guard($guard)->factory()->getTTL() * 60,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'guard' => $request->guard,
                    'branches' => $request->guard === 'admin' 
                        ? $user->branches->map(fn($b) => [
                            'id' => $b->id,
                            'name' => $b->name,
                            'client' => [
                                'id' => $b->client->id ?? null,
                                'name' => $b->client->name ?? null,
                            ]
                        ])
                        : $user->branches->map(fn($b) => [
                            'id' => $b->id,
                            'name' => $b->name,
                        ]),
                    'client' => $request->guard === 'manager' ? [
                        'id' => $user->client->id ?? null,
                        'name' => $user->client->name ?? null,
                    ] : null,
                ],
            ],
        ]);
    }

    /**
     * Get authenticated user profile
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function profile(Request $request)
    {
        $user = $request->user();
        $guard = $user->getJWTCustomClaims()['guard'] ?? 'admin';

        if ($guard === 'admin') {
            $user->load(['branches' => function ($query) {
                $query->withoutGlobalScope('branch_scope')
                    ->with(['client' => function ($q) {
                        $q->withoutGlobalScope('client_scope');
                    }]);
            }]);
        } else {
            $user->load([
                'client' => function ($query) {
                    $query->withoutGlobalScope('client_scope');
                },
                'branches' => function ($query) {
                    $query->withoutGlobalScope('branch_scope');
                }
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'guard' => $guard,
                'branches' => $guard === 'admin' 
                    ? $user->branches->map(fn($b) => [
                        'id' => $b->id,
                        'name' => $b->name,
                        'client' => [
                            'id' => $b->client->id ?? null,
                            'name' => $b->client->name ?? null,
                        ]
                    ])
                    : $user->branches->map(fn($b) => [
                        'id' => $b->id,
                        'name' => $b->name,
                    ]),
                'client' => $guard === 'manager' && $user->client ? [
                    'id' => $user->client->id,
                    'name' => $user->client->name,
                ] : null,
            ],
        ]);
    }

    /**
     * Refresh JWT token
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh(Request $request)
    {
        $user = $request->user();
        $guard = $user->getJWTCustomClaims()['guard'] ?? 'admin';
        $guardName = 'api_' . $guard;

        $token = Auth::guard($guardName)->refresh();

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'token_type' => 'bearer',
                'expires_in' => Auth::guard($guardName)->factory()->getTTL() * 60,
            ],
        ]);
    }

    /**
     * Logout user (invalidate token)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        $guard = $user->getJWTCustomClaims()['guard'] ?? 'admin';
        $guardName = 'api_' . $guard;

        Auth::guard($guardName)->logout();

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out',
        ]);
    }
}

