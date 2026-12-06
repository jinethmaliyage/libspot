<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Put starting data into the database.
     */
    public function run(): void
    {
        // Librarian account (admin of the library)
        $this->createUser(
            name: 'Library Admin',
            email: 'librarian@libspot.test',
            role: User::ROLE_LIBRARIAN,
        );

        // Demo student account
        $this->createUser(
            name: 'Demo Student',
            email: 'student@libspot.test',
            role: User::ROLE_STUDENT,
        );
    }

    /**
     * Create the user, or update them if the email already exists.
     * This means running the seeder twice won't make duplicates.
     */
    private function createUser(string $name, string $email, string $role): void
    {
        $user = User::firstOrNew(['email' => $email]);

        $user->name = $name;
        $user->password = 'password'; // Laravel hashes this automatically
        $user->role = $role;          // set directly, because role is not fillable
        $user->email_verified_at = now();

        $user->save();
    }
}