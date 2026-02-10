<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Workspace;
use App\Models\User;

class WorkspaceController extends Controller
{

    public function index()
    {
        $user = auth()->user();
        // Return workspaces owned by user OR where user is a member
        $owned = $user->workspaces;
        $joined = $user->joinedWorkspaces;
        return response()->json($owned->merge($joined));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $workspace = auth()->user()->workspaces()->create($validated);
        
        // Add owner as member too with admin role? Or just rely on owner relation.
        // Let's rely on owner relation for ownership, but pivot for membership can be useful.
        $workspace->users()->attach(auth()->id(), ['role' => 'admin']);

        return response()->json($workspace, 201);
    }

    public function show(Workspace $workspace)
    {
        $this->authorizeUser($workspace);
        return response()->json($workspace->load('teams', 'users'));
    }

    public function update(Request $request, Workspace $workspace)
    {
        if ($workspace->owner_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        $validated = $request->validate([
            'name' => 'string|max:255',
            'description' => 'nullable|string',
        ]);

        $workspace->update($validated);
        return response()->json($workspace);
    }

    public function destroy(Workspace $workspace)
    {
        if ($workspace->owner_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $workspace->delete();
        return response()->json(['message' => 'Workspace deleted']);
    }

    public function addUser(Request $request, Workspace $workspace)
    {
        if ($workspace->owner_id !== auth()->id()) { // strict: only owner adds users
             // Check if auth user is admin in pivot? For now simple ownership check.
             return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'role' => 'string|in:member,admin'
        ]);

        $user = User::where('email', $validated['email'])->first();
        
        if ($workspace->users()->where('user_id', $user->id)->exists()) {
             return response()->json(['message' => 'User already in workspace'], 409);
        }

        $workspace->users()->attach($user->id, ['role' => $request->input('role', 'member')]);

        return response()->json(['message' => 'User added to workspace']);
    }

    private function authorizeUser(Workspace $workspace)
    {
        // Allow if owner or member
        if ($workspace->owner_id !== auth()->id() && !$workspace->users()->where('user_id', auth()->id())->exists()) {
            abort(403, 'Unauthorized');
        }
    }
}
