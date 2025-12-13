<?php

namespace Modules\Driver\Actions;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Modules\User\Models\User;
use Modules\Driver\Models\DriverProfile;
use Modules\Common\Actions\BaseAction;

class RegisterDriverAction extends BaseAction
{
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $user->assignRole('driver');

            DriverProfile::create([
                'user_id' => $user->id,
                'license_number' => $data['license_number'],
                'license_expiry' => $data['license_expiry'],
                'years_experience' => $data['years_experience'] ?? 0,
                'status' => 'active',
            ]);

            return $user;
        });
    }
}
