<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Message;
use App\Models\Channel;

class MessageController extends Controller
{

    public function index(Channel $channel)
    {
        $this->authorizeChannelAccess($channel);
        
        $messages = $channel->messages()->with('user')->latest()->paginate(50);
        return response()->json($messages);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'channel_id' => 'required|exists:channels,id',
            'content' => 'required|string',
            'attachment_url' => 'nullable|string'
        ]);

        $channel = Channel::findOrFail($validated['channel_id']);
        $this->authorizeChannelAccess($channel);

        $message = $channel->messages()->create([
            'user_id' => auth()->id(),
            'content' => $validated['content'],
            'attachment_url' => $validated['attachment_url'] ?? null,
        ]);

        return response()->json($message->load('user'), 201);
    }

    private function authorizeChannelAccess(Channel $channel)
    {
        // Check Team access
        if (!$channel->team->users()->where('user_id', auth()->id())->exists() && $channel->team->workspace->owner_id !== auth()->id()) {
             abort(403, 'Unauthorized for team');
        }
        
        // Check Channel access if private
        if ($channel->type !== 'public') {
             if (!$channel->users()->where('user_id', auth()->id())->exists()) {
                  abort(403, 'Unauthorized for private channel');
             }
        }
    }
}
