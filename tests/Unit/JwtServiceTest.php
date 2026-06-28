<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Auth\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JwtServiceTest extends TestCase
{
    use RefreshDatabase;

    protected JwtService $jwtService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->jwtService = new JwtService;
    }

    public function test_it_can_generate_a_jwt_token_for_a_user()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
        ]);

        $token = $this->jwtService->generateToken($user);

        $this->assertNotEmpty($token);
        $parts = explode('.', $token);
        $this->assertCount(3, $parts);
    }

    public function test_it_can_validate_and_decode_a_valid_jwt_token()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
        ]);

        $token = $this->jwtService->generateToken($user);
        $payload = $this->jwtService->validateToken($token);

        $this->assertNotNull($payload);
        $this->assertEquals($user->id, $payload['sub']);
        $this->assertEquals($user->email, $payload['email']);
    }

    public function test_it_returns_null_for_an_invalid_signature()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
        ]);

        $token = $this->jwtService->generateToken($user);
        $invalidToken = $token.'manipulated';

        $payload = $this->jwtService->validateToken($invalidToken);

        $this->assertNull($payload);
    }
}
