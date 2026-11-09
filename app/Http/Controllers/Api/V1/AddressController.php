<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Http\Resources\AddressResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        return AddressResource::collection(
            $request->user()->addresses()->orderByDesc('is_default')->latest()->get()
        );
    }

    public function store(AddressRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        $address = DB::transaction(function () use ($user, $data) {
            // alamat pertama otomatis jadi default
            if (! $user->addresses()->exists() || ! empty($data['is_default'])) {
                $user->addresses()->update(['is_default' => false]);
                $data['is_default'] = true;
            }

            return $user->addresses()->create($data);
        });

        return (new AddressResource($address))->response()->setStatusCode(201);
    }

    public function update(AddressRequest $request, int $id)
    {
        $user = $request->user();
        $address = $user->addresses()->findOrFail($id);
        $data = $request->validated();

        DB::transaction(function () use ($user, $address, $data) {
            if (! empty($data['is_default'])) {
                $user->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }
            $address->update($data);
        });

        return new AddressResource($address->fresh());
    }

    public function destroy(Request $request, int $id)
    {
        $request->user()->addresses()->findOrFail($id)->delete();

        return response()->json(['message' => 'Alamat dihapus.']);
    }
}