<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use Illuminate\Cache\Events\CacheEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

// CRUD for note
class NoteController extends Controller
{
    // Builds the Redis key for one user's notes list, ex: "notes:user:5".
    // Each user gets their own key so nobody sees another user's cached note.
    private function cacheKey(int $userId): String
    {
        return "notes:user:{$userId}";
    }

    // POST /api/notes -> 201 {} or 401 or 422
    // Create note
    public function create(CreateNoteRequest $request){
        // For the user who made the request,
        // create note with it's input validated
        // public function notes(): HasMany {...} inside of Models/User.php
        $note = $request->user()->notes()->create($request->validated());
        
        // A new note exists, so the cached list is out of date: delete it.
        // $this->cacheKey($request->user()->id) means the user who made the request Redis key.
        Cache::forget($this->cacheKey($request->user()->id));

        return response()->json($note,201);
    }
    // GET /api/notes -> 200 {} or 401
    // Read note
    public function read(Request $request){
        // Read the entry
        $key = $this->cacheKey($request->user()->id);
        $cached = Cache::get($key);
    
        // Cache hit: Return the cache list without touching the database
        if ($cached !== null){
            return response()->json($cached,200)->header('X-Cache','HIT');
        }

        // toArray() avoids PHP 13 bug
        $notes = $request->user()->notes()->latest()->get()->toArray();
        // Cache miss: Store the list for 60 seconds, then return it.
        Cache::put($key,$notes,now()->addSeconds(60));
        
        return response()->json($notes,200)->header('X-Cache','MISS');
    }
    // GET /api/notes/{id}
    // Read {id} note
    // Not cached: since it reads a single note straight from the database
    public function readid(Request $request, $id){
        $note = $request->user()->notes()->findOrFail($id);
        
        return response()->json($note,200);
    }

    // PUT /api/notes/{id} -> 200 {} or 404 or 401
    // Update note
    public function update(UpdateNoteRequest $request, int $id){
        // find the note with the specified id
        $note = $request->user()->notes()->findOrFail($id);
        // Then update it, after input validation
        $note->update($request->validated());
        // New note update, cache forget
        Cache::forget($this->cacheKey($request->user()->id));

        return response()->json($note, 200);
    }
    
    // DELETE /api/notes/{id} -> 200 {} or 404 or 401
    // Delete note
    public function delete(Request $request, int $id){
        $note = $request->user()->notes()->findOrFail($id);
        $note->delete();
        // Note deletion: cache forget
       Cache::forget($this->cacheKey($request->user()->id));
        return response()->noContent();
    }
    
}
