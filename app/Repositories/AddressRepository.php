<?php

namespace App\Repositories;

use App\Models\Address;

class AddressRepository
{
    public function getUserAddresses(int $userId)
    {
        return Address::where('user_id', $userId)->get();
    }

    public function find(int $id): ?Address
    {
        return Address::findOrFail($id);
    }

    public function create(array $data): Address
    {
        return Address::create($data);
    }

    public function update(Address $address, array $data): Address
    {
        $address->update($data);
        return $address;
    }

    public function delete(Address $address): void
    {
        $address->delete();
    }

    public function clearDefault(int $userId): void
    {
        Address::where('user_id', $userId)->update(['is_default' => false]);
    }
}
