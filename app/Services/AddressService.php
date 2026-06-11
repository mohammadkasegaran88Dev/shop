<?php

namespace App\Services;

use App\Models\Address;
use App\Repositories\AddressRepository;

class AddressService
{
    public function __construct(private AddressRepository $repo)
    {
    }

    public function list(int $userId)
    {
        return $this->repo->getUserAddresses($userId);
    }

    public function create(int $userId, array $data): Address
    {
        if (!empty($data['is_default'])) {
            $this->repo->clearDefault($userId);
        }

        return $this->repo->create(array_merge($data, ['user_id' => $userId]));
    }

    public function update(Address $address, array $data): Address
    {
        if (!empty($data['is_default'])) {
            $this->repo->clearDefault($address->user_id);
        }

        return $this->repo->update($address, $data);
    }

    public function delete(Address $address): void
    {
        $this->repo->delete($address);
    }
}
