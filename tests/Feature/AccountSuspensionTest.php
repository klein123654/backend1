<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesListings;
use Tests\TestCase;

/** Suspension ends a user's sessions and is enforced on every signed-in endpoint. */
class AccountSuspensionTest extends TestCase
{
    use MakesListings, RefreshDatabase;

    public function test_suspending_a_user_signs_them_out_everywhere(): void
    {
        $buyer = $this->makeUser('buyer');
        $buyer->createToken('phone');
        $buyer->createToken('laptop');
        Sanctum::actingAs($this->makeUser('admin'));

        $this->patchJson("/api/admin/users/{$buyer->id}", ['account_status' => 'suspended'])->assertOk();

        $this->assertSame(0, $buyer->tokens()->count());
    }

    public function test_a_suspended_account_is_refused_on_signed_in_endpoints(): void
    {
        Sanctum::actingAs($this->makeUser('owner', ['account_status' => 'suspended']));

        $this->getJson('/api/my/saved-searches')->assertForbidden()->assertJsonPath('message', 'This account is not active.');
        $this->getJson('/api/my/dashboard')->assertForbidden();
        $this->postJson('/api/ai/describe', ['title' => 'Office'])->assertForbidden();
    }

    public function test_active_accounts_pass_the_check(): void
    {
        Sanctum::actingAs($this->makeUser('buyer'));

        $this->getJson('/api/my/saved-searches')->assertOk();
    }
}
