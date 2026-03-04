<?php

namespace Database\Seeders;

use App\Models\Judge;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $roles = ['admin', 'judges', 'viewer'];

        foreach ($roles as $role) {
            Role::findOrCreate($role, 'web');
        }

        $allPermissions = Permission::query()->pluck('name')->all();

        Role::findByName('admin', 'web')->syncPermissions($allPermissions);
        Role::findByName('judges', 'web')->syncPermissions([
            'View:JudgeDashboard',
            'View:JudgeScoring',
            'View:JudgeScoringPage',
            'View:Results',
        ]);
        Role::findByName('viewer', 'web')->syncPermissions([
            'View:Results',
        ]);

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'role' => 'admin',
                'password' => bcrypt('password'),
            ]
        );
        $admin->assignRole('admin');

        $judgeUser = User::query()->updateOrCreate(
            ['email' => 'judge@example.com'],
            [
                'name' => 'Judge User',
                'role' => 'judges',
                'password' => bcrypt('password'),
            ]
        );
        $judgeUser->assignRole('judges');

        $viewer = User::query()->updateOrCreate(
            ['email' => 'viewer@example.com'],
            [
                'name' => 'Viewer User',
                'role' => 'viewer',
                'password' => bcrypt('password'),
            ]
        );
        $viewer->assignRole('viewer');

        Judge::query()->updateOrCreate(
            ['user_id' => $judgeUser->id],
            [
                'name' => $judgeUser->name,
                'email' => $judgeUser->email,
            ]
        );
    }
}
