<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($request->user()->notes()->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
        ]);

        return response()->json($request->user()->notes()->create($data), 201);
    }

    public function show(Request $request, Note $note): JsonResponse
    {
        $this->authorizeOwner($request, $note);

        return response()->json($note);
    }

    public function update(Request $request, Note $note): JsonResponse
    {
        $this->authorizeOwner($request, $note);

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'body' => ['sometimes', 'nullable', 'string'],
        ]);

        $note->update($data);

        return response()->json($note);
    }

    public function destroy(Request $request, Note $note): JsonResponse
    {
        $this->authorizeOwner($request, $note);
        $note->delete();

        return response()->json(null, 204);
    }

    private function authorizeOwner(Request $request, Note $note): void
    {
        abort_unless($note->user_id === $request->user()->id, 404);
    }
}
