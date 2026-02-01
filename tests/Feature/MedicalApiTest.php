<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Provider;
use App\Models\Department;
use App\Models\Specialty;
use App\Models\Service;
use App\Models\Order;
use App\Models\Coupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicalApiTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $providerUser;
    protected $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Users
        $this->user = User::create([
            'name' => 'Regular User',
            'phone' => '0123456789',
            'password' => \Hash::make('password'),
            'role' => 'user',
        ]);

        $this->providerUser = User::create([
            'name' => 'Dr Smith',
            'phone' => '0987654321',
            'password' => \Hash::make('password'),
            'role' => 'provider',
        ]);

        $this->adminUser = User::create([
            'name' => 'Admin',
            'phone' => '0100000000',
            'password' => \Hash::make('password'),
            'role' => 'admin',
        ]);

        // Setup Provider Profile
        $dept = Department::create(['name' => 'Dentistry', 'name_ar' => 'أسنان', 'name_en' => 'Dentistry']);
        $spec = Specialty::create(['name' => 'General', 'name_ar' => 'عام', 'name_en' => 'General', 'department_id' => $dept->id]);

        $this->providerUser->provider()->create([
            'provider_type' => 'individual',
            'department_id' => $dept->id,
            'specialty_id' => $spec->id,
            'license_number' => 'LC123',
            'verification_status' => 'approved',
            'wallet_balance' => 1000,
        ]);

        // Create a Service
        Service::create([
            'specialty_id' => $spec->id,
            'name' => 'Consultation',
            'name_ar' => 'كشف',
            'name_en' => 'Consultation',
            'base_price' => 200,
        ]);
    }

    /** @test */
    public function can_login_and_get_profile()
    {
        $response = $this->postJson('/api/login', [
            'phone' => '0123456789',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['access_token', 'user']);
    }

    /** @test */
    public function can_update_profile()
    {
        $token = $this->user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/user/profile', [
                'name' => 'Updated Name',
                'medical_history' => 'Asthma',
            ]);

        $response->assertStatus(200);
        $this->assertEquals('Updated Name', $this->user->fresh()->name);
        $this->assertEquals('Asthma', $this->user->fresh()->medical_history);
    }

    /** @test */
    public function can_manage_family_members()
    {
        $token = $this->user->createToken('test')->plainTextToken;

        // Create
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/family-members', [
                'name' => 'Child Name',
                'relationship' => 'son',
                'birth_date' => '2020-01-01',
                'gender' => 'male',
            ]);

        $response->dump();
        $response->assertStatus(201);
        $this->user->refresh();
        $this->assertCount(1, $this->user->familyMembers);
    }

    /** @test */
    public function can_create_order_with_supplies()
    {
        $token = $this->user->createToken('test')->plainTextToken;
        $service = Service::first();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/orders', [
                'service_id' => $service->id,
                'provider_id' => $this->providerUser->provider->id,
                'address' => 'Test Address',
                'requested_supplies' => ['Bandage', 'Alcohol'],
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('orders', ['requested_supplies' => json_encode(['Bandage', 'Alcohol'])]);
    }

    /** @test */
    public function provider_can_complete_order()
    {
        $order = Order::create([
            'user_id' => $this->user->id,
            'provider_id' => $this->providerUser->provider->id,
            'service_id' => Service::first()->id,
            'status' => 'accepted',
        ]);

        $token = $this->providerUser->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/orders/{$order->id}/complete", [
                'medical_notes' => 'Treated successfully',
                'prescriptions' => [['medicine' => 'Panadol', 'dosage' => '1x3']],
                'digital_signature' => 'signed_data',
            ]);

        $response->assertStatus(200);
        $this->assertEquals('completed', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);
    }

    /** @test */
    public function can_validate_coupon()
    {
        Coupon::create([
            'code' => 'SAVE50',
            'type' => 'percentage',
            'value' => 50,
            'is_active' => true,
        ]);

        $token = $this->user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/coupons/validate', [
                'code' => 'SAVE50',
                'amount' => 200,
            ]);

        $response->assertStatus(200)
            ->assertJson(['valid' => true, 'discount' => 100]);
    }

    /** @test */
    public function provider_can_update_location()
    {
        $token = $this->providerUser->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/provider/location', [
                'latitude' => 24.1234,
                'longitude' => 46.1234,
            ]);

        $response->assertStatus(200);
        $this->assertEquals(24.1234, $this->providerUser->fresh()->latitude);
    }
}
