<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_request_otp(): void
    {
        $role = Role::create([
            'name' => 'VISITOR', // MUST BE UPPERCASE
        ]);

        $user = User::factory()->create([
            'mobile' => '9876543210',
            'role_id' => $role->id,
        ]);

        $response = $this->post(route('visitor.login'), [
            'mobile' => '9876543210',
        ]);

        $response->assertSessionHas('otp_user_id', $user->id);
        $this->assertDatabaseMissing('users', [
            'mobile' => '9876543210',
            'otp_token' => null,
        ]);
    }

    public function test_visitor_can_login_with_valid_otp(): void
    {
        $role = Role::create([
            'name' => 'VISITOR',
        ]);

        $user = User::factory()->create([
            'mobile' => '9876543210',
            'role_id' => $role->id,
        ]);

        // Step 1: Generate OTP
        $this->post(route('visitor.login'), [
            'mobile' => '9876543210',
        ]);

        $user->refresh();

        // Step 2: Verify OTP
        $this->withSession([
            'otp_user_id' => $user->id,
        ]);

        $this->post(route('visitor.otp.verify'), [
            'otp' => $user->otp_token,
        ]);

        $this->assertAuthenticated('visitor'); // IMPORTANT: visitor guard
    }

    public function test_visitor_cannot_login_with_wrong_otp(): void
    {
        $role = Role::create([
            'name' => 'VISITOR',
        ]);

        $user = User::factory()->create([
            'mobile' => '9876543210',
            'role_id' => $role->id,
        ]);

        $this->post(route('visitor.login'), [
            'mobile' => '9876543210',
        ]);

        $this->withSession([
            'otp_user_id' => $user->id,
        ]);

        $this->post(route('visitor.otp.verify'), [
            'otp' => '000000',
        ]);

        $this->assertGuest('visitor');
    }
}