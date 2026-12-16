<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use App\Models\UserPrivilege;
use Illuminate\Database\Eloquent\Factories\Factory;

/** Builds rows in the test replica of tdh_user. Without a role state the user has no DMS access. */
class UserFactory extends Factory
{
    public function definition()
    {
        return [
            'fname' => $this->faker->firstName(),
            'mname' => $this->faker->lastName(),
            'lname' => $this->faker->lastName(),
            'username' => $this->faker->unique()->userName(),
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
            'designation' => 0,
            'division' => 0,
            'section' => 0,
            'status' => '1',
        ];
    }

    public function doctor(): static
    {
        return $this->role(Role::Doctor);
    }

    public function medicalRecords(): static
    {
        return $this->role(Role::MedicalRecords);
    }

    public function admin(): static
    {
        return $this->role(Role::Admin);
    }

    public function inactive(): static
    {
        return $this->state(['status' => '0']);
    }

    public function role(Role $role): static
    {
        return $this->afterCreating(function (User $user) use ($role) {
            UserPrivilege::create([
                'user_id' => $user->id,
                'syscode' => config('tdh.syscode'),
                'level' => $role->value,
            ]);
            $user->unsetRelation('privilege');
        });
    }
}
