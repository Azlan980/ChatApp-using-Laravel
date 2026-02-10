<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Team;
use App\Models\Workspace;
use App\Models\User;

class TeamController extends Controller
{

    public function index()
    {
        // Maybe filter by workspace_id if provided ?workspace_id=X
        $user = auth()->user();
        // Return teams user belongs to
        return response()->json($user->teams->load('workspace'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'workspace_id' => 'required|exists:workspaces,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $workspace = Workspace::findOrFail($validated['workspace_id']);
        $this->authorizeWorkspaceMember($workspace);

        $team = $workspace->teams()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        // Creator is added as member automatically?
        $team->users()->attach(auth()->id(), ['role' => 'admin']);

        return response()->json($team, 201);
    }

    public function show(Team $team)
    {
        $this->authorizeTeamMember($team);
        return response()->json($team->load('channels', 'users'));
    }

    public function update(Request $request, Team $team)
    {
        $this->authorizeTeamAdmin($team);
        
        $validated = $request->validate([
            'name' => 'string|max:255',
            'description' => 'nullable|string',
        ]);

        $team->update($validated);
        return response()->json($team);
    }

    public function destroy(Team $team)
    {
        $this->authorizeTeamAdmin($team);
        $team->delete();
        return response()->json(['message' => 'Team deleted']);
    }

    public function addUser(Request $request, Team $team)
    {
        $this->authorizeTeamAdmin($team);

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'role' => 'string|in:member,admin'
        ]);

        $user = User::where('email', $validated['email'])->first();
        
        // Ensure user is part of the workspace first?
        if (!$team->workspace->users()->where('user_id', $user->id)->exists() && $team->workspace->owner_id !== $user->id) {
             return response()->json(['message' => 'User must be a member of the workspace first'], 409);
        }

        if ($team->users()->where('user_id', $user->id)->exists()) {
             return response()->json(['message' => 'User already in team'], 409);
        }

        $team->users()->attach($user->id, ['role' => $request->input('role', 'member')]);

        return response()->json(['message' => 'User added to team']);
    }

    private function authorizeWorkspaceMember(Workspace $workspace)
    {
        if ($workspace->owner_id !== auth()->id() && !$workspace->users()->where('user_id', auth()->id())->exists()) {
            abort(403, 'Unauthorized for workspace');
        }
    }

    private function authorizeTeamMember(Team $team)
    {
        if (!$team->users()->where('user_id', auth()->id())->exists() && $team->workspace->owner_id !== auth()->id()) {
             // also checked workspace owner?
             abort(403, 'Unauthorized for team');
        }
    }

    private function authorizeTeamAdmin(Team $team)
    {
        // Check if user is admin in team pivot OR workspace owner
        $isWorkspaceOwner = $team->workspace->owner_id === auth()->id();
        $isTeamAdmin = $team->users()->where('user_id', auth()->id())->wherePivot('role', 'admin')->exists();

        if (!$isWorkspaceOwner && !$isTeamAdmin) {
            abort(403, 'Unauthorized action');
        }
    }
}
