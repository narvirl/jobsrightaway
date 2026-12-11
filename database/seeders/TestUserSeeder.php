<?php

namespace Database\Seeders;

use App\Models\JobProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TestUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'test@test.com'],
            ['name' => 'Test Dev', 'password' => bcrypt('password')]
        );

        JobProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'uuid' => Str::uuid(),
                'full_name' => 'Test Dev',
                'email' => 'test@test.com',
                'city' => 'Mumbai',
                'current_title' => 'Flutter Developer',
                'experience_years' => 3,
                'desired_job_type' => 'full_time',
                'work_mode_preference' => 'remote',
                'skills' => ['Flutter', 'Dart', 'Firebase', 'React Native'],
                'alerts_consent' => true,
                'alert_frequency' => 'daily',
            ]
        );

        $this->command->info('Test user: test@test.com / password');
    }
}
