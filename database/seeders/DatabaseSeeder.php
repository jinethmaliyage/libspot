<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Put starting data into the database.
     */
    public function run(): void
    {
        $librarianPassword = config('libspot.librarian_password');

        // Never put the well-known demo password on a public website
        if (app()->isProduction() && (! $librarianPassword || $librarianPassword === 'password')) {
            throw new RuntimeException('Set a private LIBRARIAN_PASSWORD before you put LibSpot online.');
        }

        // Librarian account (admin of the library)
        $this->createUser(
            name: 'Library Admin',
            email: 'librarian@libspot.test',
            role: User::ROLE_LIBRARIAN,
            password: $librarianPassword ?: 'password',
        );

        // Demo student account
        $this->createUser(
            name: 'Demo Student',
            email: 'student@libspot.test',
            role: User::ROLE_STUDENT,
            password: 'password',
        );
    }

    /**
     * Create the user, or update them if the email already exists.
     * This means running the seeder twice won't make duplicates.
     */
    private function createUser(string $name, string $email, string $role, string $password): void
    {
        $user = User::firstOrNew(['email' => $email]);

        $user->name = $name;
        $user->password = $password;   // Laravel hashes this automatically
        $user->role = $role;          // set directly, because role is not fillable
        $user->email_verified_at = now();

        $user->save();
    }
}