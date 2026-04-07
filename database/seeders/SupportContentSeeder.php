<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SupportContent;

class SupportContentSeeder extends Seeder
{
    public function run(): void
    {
        SupportContent::truncate();

        SupportContent::insert([
            [
                'section' => 'visitor',
                'title' => '👤 Visitor Support',
                'description' => 'Visitors can reach out for help related to accessing the platform, understanding features, or general inquiries.',
                'points' => json_encode([
                    'Website navigation help',
                    'Registration guidance',
                    'General questions',
                ]),
                'contact' => 'support@yourapp.com',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'section' => 'user',
                'title' => '🙋 User Support',
                'description' => 'Registered users can get assistance with account-related and application usage issues.',
                'points' => json_encode([
                    'Login or password issues',
                    'Profile and settings',
                    'Feature usage support',
                ]),
                'contact' => 'usersupport@yourapp.com',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'section' => 'admin',
                'title' => '🛠 Admin Support',
                'description' => 'Administrators can contact support for system-level and management-related assistance.',
                'points' => json_encode([
                    'User management issues',
                    'Access control & permissions',
                    'System or performance issues',
                ]),
                'contact' => 'admin@yourapp.com',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
