<?php
namespace App\Repositories;
use App\Models\User;

class UserRepository
{
    public function all()
    {
        return User::latest()->paginate(15);
    }

    public function find(User $user): User
    {
        return $user;
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);
        return $user;
    }

    public function delete(User $user): void
    {
        $user->delete();
    }
}