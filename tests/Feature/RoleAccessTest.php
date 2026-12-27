<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    // Helper. Makes a student
    private function student(): User
    {
        return User::factory()->create(['role' => User::ROLE_STUDENT]);
    }

    // Helper. Makes a librarian
    private function librarian(): User
    {
        return User::factory()->create(['role' => User::ROLE_LIBRARIAN]);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/librarian/dashboard')->assertRedirect('/login');
    }

    public function test_student_cannot_open_librarian_dashboard(): void
    {
        $this->actingAs($this->student())
            ->get('/librarian/dashboard')
            ->assertForbidden();
    }

    public function test_librarian_can_open_librarian_dashboard(): void
    {
        $this->actingAs($this->librarian())
            ->get('/librarian/dashboard')
            ->assertOk()
            ->assertSee('The library right now');
    }

    public function test_librarian_is_sent_to_their_own_dashboard(): void
    {
        $this->actingAs($this->librarian())
            ->get('/dashboard')
            ->assertRedirect('/librarian/dashboard');
    }

    public function test_librarian_cannot_open_student_booking_page(): void
    {
        $this->actingAs($this->librarian())
            ->get('/bookings/create')
            ->assertForbidden();
    }

    public function test_nobody_can_register_as_a_librarian(): void
    {
        $this->post('/register', [
            'name' => 'Sneaky Student',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'librarian', // trying to cheat
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'sneaky@example.com',
            'role' => 'student',
        ]);
    }
}