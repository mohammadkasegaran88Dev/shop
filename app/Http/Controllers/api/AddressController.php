<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Services\AddressService;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function __construct(private AddressService $service)
    {
    }

    public function index(Request $request)
    {
        return AddressResource::collection(
            $this->service->list($request->user()->id)
        );
    }

    public function store(AddressRequest $request)
    {
        $address = $this->service->create($request->user()->id, $request->validated());
        return new AddressResource($address);
    }

    public function show(Address $address)
    {
        $this->authorize('view', $address);
        return new AddressResource($address);
    }

    public function update(AddressRequest $request, Address $address)
    {
        $this->authorize('update', $address);
        return new AddressResource($this->service->update($address, $request->validated()));
    }

    public function destroy(Address $address)
    {
        $this->authorize('delete', $address);
        $this->service->delete($address);
        return response()->noContent();
    }
}
