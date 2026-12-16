<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileResource;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * GET /api/users — daftar profil (pengganti PostgREST from("profiles")).
     */
    public function index(): JsonResponse
    {
        $profiles = Profile::orderByDesc('created_at')->get();

        return response()->json(ProfileResource::collection($profiles));
    }

    /**
     * POST /api/users — buat user + profil (pengganti Supabase signUp).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(config('aurora.roles'))],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'email_verified_at' => now(),
            ]);

            Profile::create([
                'id' => $user->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role'],
                'phone' => $data['phone'] ?? null,
                'status' => 'ACTIVE',
            ]);

            return $user;
        });

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'profile' => new ProfileResource($user->profile),
        ], 201);
    }

    /**
     * PUT /api/users/{id} — ubah role/status/profil.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'role' => ['sometimes', Rule::in(config('aurora.roles'))],
            'status' => ['sometimes', Rule::in(['ACTIVE', 'INACTIVE'])],
        ]);

        $profile = Profile::findOrFail($id);
        $profile->fill($data);
        $profile->save();

        return response()->json(['profile' => new ProfileResource($profile->fresh())]);
    }

    /**
     * DELETE /api/users/{id} — hapus user (profil ikut terhapus, FK cascade).
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        if ($request->user()?->id === $id) {
            return response()->json(['message' => 'cannot_delete_self'], 403);
        }

        User::findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }
}
