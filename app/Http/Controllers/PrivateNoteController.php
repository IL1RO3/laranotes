<?php

namespace App\Http\Controllers;

use App\Models\PrivateNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrivateNoteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notes = PrivateNote::where('user_id', $request->user()->id)->latest()->get();

        return response()->json($notes->map(fn (PrivateNote $note) => $this->payload($note))->values());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
        ]);

        $note = PrivateNote::create([...$data, 'user_id' => $request->user()->id]);

        return response()->json($this->payload($note), 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json($this->payload($this->find($request, $id)));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $note = $this->find($request, $id);

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'body' => ['sometimes', 'nullable', 'string'],
        ]);

        $note->update($data);

        return response()->json($this->payload($note));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->find($request, $id)->delete();

        return response()->json(null, 204);
    }

    private function find(Request $request, int $id): PrivateNote
    {
        return PrivateNote::where('user_id', $request->user()->id)->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(PrivateNote $note): array
    {
        return [
            'id' => $note->id,
            'title' => $note->title,
            'body' => $note->body,
            'created_at' => $note->created_at,
            'updated_at' => $note->updated_at,
        ];
    }
}
