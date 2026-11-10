<?php

namespace Database\Seeders;

use App\Models\Guardian;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StudentUserSeeder extends Seeder
{
    public function run(): void
    {
        $eleveRole = Role::firstOrCreate(['name' => 'Élève']);
        $parentRole = Role::firstOrCreate(['name' => 'Parent']);

        $defaultPassword = Hash::make('password');

        // Lier tous les élèves à un compte utilisateur réel
        Student::whereNull('user_id')->chunkById(100, function ($students) use ($eleveRole, $defaultPassword) {
            foreach ($students as $student) {
                $email = strtolower($student->matricule).'@roisdusahel.ne';
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => "{$student->first_name} {$student->last_name}",
                        'password' => $defaultPassword,
                        'email_verified_at' => now(),
                    ]
                );
                $user->assignRole($eleveRole);
                $student->update(['user_id' => $user->id]);
            }
        });

        // Lier les tuteurs restants
        Guardian::whereNull('user_id')->chunkById(100, function ($guardians) use ($parentRole, $defaultPassword) {
            foreach ($guardians as $guardian) {
                $rawDigits = preg_replace('/[^0-9]/', '', $guardian->phone_primary ?? $guardian->phone_secondary ?? '');
                $phone = strlen($rawDigits) >= 8 ? substr($rawDigits, -8) : null;
                $email = $guardian->email ?: 'parent.'.($phone ?? $guardian->id).".{$guardian->id}@roisdusahel.ne";
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => "{$guardian->first_name} {$guardian->last_name}",
                        'phone' => $phone,
                        'password' => $defaultPassword,
                        'email_verified_at' => now(),
                    ]
                );
                $user->assignRole($parentRole);
                $guardian->update(['user_id' => $user->id]);
            }
        });
    }
}
