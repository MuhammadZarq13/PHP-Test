<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class UserApiTest extends TestCase
{
    
    use RefreshDatabase;

    public function test_user_can_register_and_login()
    {
        $register = $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'JoinBrands123',
        ]);

        $register->assertStatus(201);

        $login = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'JoinBrands123',
        ]);
        
        $login->assertStatus(200)->assertJsonStructure(['token', 'expires_in']);
    }

    public function test_authenticated_user_can_view_profile()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $token = JWTAuth::fromUser($user);

        $this->withHeader('Authorization', "Bearer $token")->getJson('/api/user')->assertOk()->assertJsonFragment(['email' => $user->email]);
    }

    public function test_base_crud()
    {
        $me = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);
        $otherUser = User::factory()->create();
        $victim = User::factory()->create();
        
        $token = JWTAuth::fromUser($me);
        $headers = ['Authorization' => "Bearer {$token}"];
        
        //Index
        $this->withHeaders($headers)->getJson('/api/users')->assertOk();
        
        //Show
        $this->withHeaders($headers)->getJson("/api/users/{$otherUser->id}")->assertOk();
        
        //Update
        $this->withHeaders($headers)->putJson("/api/users/{$me->id}", ['name' => 'Rename', 'password' => 'password123213'])->assertOk();
        $this->assertTrue(Hash::check('password123213', $me->fresh()->password));

        //destroy
        $this->withHeaders($headers)->deleteJson("/api/users/{$victim->id}")->assertNoContent();
        $this->assertDataBaseMissing('users', ['id'=> $victim->id]);
        
    }
}
