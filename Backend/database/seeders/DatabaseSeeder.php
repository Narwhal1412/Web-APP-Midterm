<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create the test account,
        // firstOrCreate makes sure test account already exists, if not
        // create it
        $user = User::firstOrCreate(
            ['email' => 'test@demo.com'],
            [
                'name' => 'Test Account',
                'password' => 'test@123',
            ]
        );
        // Notes for the test account
        $notes = [
            [
                'title' => 'Welcome to Notes App',
                'content' => 'This is Pre-made by DatabaseSeeder',
            ],
            [
                'title' => 'Redis Cache Test',
                'content' => 'Reload the list to see X-Cache flip from MISS to HIT.',
            ],
            [
                'title' => 'Volume Persistence Check',
                'content' => 'Run docker compose down && docker compose up — this note should survive.',
            ],
        ];

        foreach ($notes as $note) {
            $user->notes()->firstOrCreate(
                ['title' => $note['title']],
                ['content' => $note['content']],
            );
        }
    }
}
