<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Channel;
use App\Models\Team;
use App\Models\User;

class ChannelController extends Controller
{

    public function index()
    {
        // Return channels user has access to? Or usually fetched via Team.
        // Let's implement getting channels by team_id
        $teamId = request('team_id');
        if (!$teamId) {
             return response()->json(['message' => 'team_id required'], 400);
        }
        
        $team = Team::findOrFail($teamId);
        $this->authorizeTeamMember($team);

        // Public channels + private/direct channels where user is member
        $public = $team->channels()->where('type', 'public')->get();
        $private = auth()->user()->channels()->where('team_id', $teamId)->get();

        return response()->json($public->merge($private)->unique('id'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'team_id' => 'required|exists:teams,id',
            'name' => 'required|string|max:255',
            'type' => 'required|in:public,private,direct',
        ]);

        $team = Team::findOrFail($validated['team_id']);
        $this->authorizeTeamMember($team);

        $channel = $team->channels()->create([
            'name' => $validated['name'],
            'type' => $validated['type'],
        ]);

        // If private or direct, add creator
        if ($validated['type'] !== 'public') {
            $channel->users()->attach(auth()->id());
        }

        return response()->json($channel, 201);
    }

    public function show(Channel $channel)
    {
        $this->authorizeChannelAccess($channel);
        return response()->json($channel->load('users'));
    }

    public function update(Request $request, Channel $channel)
    {
        // Only team admin or channel creator (if tracked) ?? 
        // Let's say team admin or member depending on complexity. 
        // For now, let's restrict to team admin or workspace owner.
        $this->authorizeChannelAdmin($channel);

        $validated = $request->validate([
            'name' => 'string|max:255',
        ]);

        $channel->update($validated);
        return response()->json($channel);
    }

    public function destroy(Channel $channel)
    {
        $this->authorizeChannelAdmin($channel);
        $channel->delete();
        return response()->json(['message' => 'Channel deleted']);
    }

    public function addUser(Request $request, Channel $channel)
    {
        // Add user to private channel
        if ($channel->type === 'public') {
             return response()->json(['message' => 'Cannot add users to public channel manually, they have access'], 400);
        }

        // Who can add? Members of the private channel?
        $this->authorizeChannelAccess($channel);

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $validated['email'])->first();

        // Check if user is in the team
        if (!$channel->team->users()->where('user_id', $user->id)->exists() && $channel->team->workspace->owner_id !== $user->id) {
            return response()->json(['message' => 'User must be a member of the team first'], 409);
        }

        if ($channel->users()->where('user_id', $user->id)->exists()) {
             return response()->json(['message' => 'User already in channel'], 409);
        }

        $channel->users()->attach($user->id);

        return response()->json(['message' => 'User added to channel']);
    }

    private function authorizeTeamMember(Team $team)
    {
        if (!$team->users()->where('user_id', auth()->id())->exists() && $team->workspace->owner_id !== auth()->id()) {
             abort(403, 'Unauthorized for team');
        }
    }

    private function authorizeChannelAccess(Channel $channel)
    {
        $this->authorizeTeamMember($channel->team);
        
        if ($channel->type !== 'public') {
             if (!$channel->users()->where('user_id', auth()->id())->exists()) {
                  abort(403, 'Unauthorized for private channel');
             }
        }
    }

    private function authorizeChannelAdmin(Channel $channel)
    {
         // Simplified: Team Admin or Workspace Owner
        $isWorkspaceOwner = $channel->team->workspace->owner_id === auth()->id();
        $isTeamAdmin = $channel->team->users()->where('user_id', auth()->id())->wherePivot('role', 'admin')->exists();

        if (!$isWorkspaceOwner && !$isTeamAdmin) {
            abort(403, 'Unauthorized action');
        }
    }
}
