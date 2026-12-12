<?php

namespace App\Http\Controllers;

use App\Models\Credential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CredentialController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $credentials = Credential::where('user_id', $request->user()->id)->latest()->get();

        return response()->json($credentials->map(fn (Credential $credential) => $this->payload($credential))->values());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'url' => ['nullable', 'string', 'max:2048'],
            'notes' => ['nullable', 'string'],
        ]);

        $credential = Credential::create([...$data, 'user_id' => $request->user()->id]);

        return response()->json($this->payload($credential), 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json($this->payload($this->find($request, $id)));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $credential = $this->find($request, $id);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => ['sometimes', 'nullable', 'string', 'max:255'],
            'password' => ['sometimes', 'required', 'string'],
            'url' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $credential->update($data);

        return response()->json($this->payload($credential));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->find($request, $id)->delete();

        return response()->json(null, 204);
    }

    private function find(Request $request, int $id): Credential
    {
        return Credential::where('user_id', $request->user()->id)->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Credential $credential): array
    {
        return [
            'id' => $credential->id,
            'name' => $credential->name,
            'username' => $credential->username,
            'password' => $credential->password,
            'url' => $credential->url,
            'notes' => $credential->notes,
            'created_at' => $credential->created_at,
            'updated_at' => $credential->updated_at,
        ];
    }
}
