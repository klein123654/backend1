<?php

namespace Tests\Feature;

use App\Models\PublisherApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublisherApplicationRulesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => 'Test '.Str::random(6),
            'email' => Str::uuid().'@example.test',
            'password' => Hash::make('TestPassword123!'),
            'role' => $role,
            'account_status' => 'active',
        ]);
    }

    public function test_developer_applications_are_refused(): void
    {
        Sanctum::actingAs($this->makeUser('buyer'));

        $this->postJson('/api/my/publisher-application', ['requested_role' => 'developer'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('requested_role');
    }

    public function test_company_or_developer_ownership_is_refused(): void
    {
        Sanctum::actingAs($this->makeUser('buyer'));

        $this->postJson('/api/my/publisher-application', ['requested_role' => 'owner', 'ownership_type' => 'company'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ownership_type');
    }

    public function test_owner_applications_keep_only_owner_details(): void
    {
        Sanctum::actingAs($this->makeUser('buyer'));

        $this->postJson('/api/my/publisher-application', [
            'requested_role' => 'owner',
            'ownership_type' => 'representative',
            'business_name' => 'Ignored Corp.',
            'license_number' => 'ignored-for-owners',
        ])
            ->assertCreated()
            ->assertJsonPath('data.ownership_type', 'representative')
            ->assertJsonMissingPath('data.business_name')
            ->assertJsonPath('data.license_number', null);
    }

    public function test_migration_turns_company_applications_into_individual_owners(): void
    {
        $user = $this->makeUser('buyer');
        $application = PublisherApplication::create(['user_id' => $user->id, 'requested_role' => 'owner', 'ownership_type' => 'company', 'status' => 'pending']);

        $migration = require database_path('migrations/2026_11_29_120000_remove_company_ownership_and_business_name.php');
        $migration->up();

        $this->assertSame('individual', $application->fresh()->ownership_type);
        $this->assertFalse(Schema::hasColumn('publisher_applications', 'business_name'));
    }

    public function test_a_leftover_developer_account_cannot_publish(): void
    {
        $user = $this->makeUser('buyer');
        DB::table('users')->where('id', $user->id)->update(['role' => 'developer']);
        Sanctum::actingAs($user->fresh());

        $this->postJson('/api/my/properties', [
            'title' => 'Lot', 'property_type' => 'lot', 'listing_type' => 'sale',
            'description' => 'Commercial lot.', 'price' => 100, 'address_line' => 'Ampayon',
            'city' => 'Butuan City', 'province' => 'Agusan del Norte',
        ])->assertForbidden();
    }

    public function test_migration_converts_developer_accounts_and_applications_to_owner(): void
    {
        $user = $this->makeUser('buyer');
        DB::table('users')->where('id', $user->id)->update(['role' => 'developer']);
        $application = PublisherApplication::create(['user_id' => $user->id, 'requested_role' => 'developer', 'status' => 'pending']);

        $migration = require database_path('migrations/2026_11_19_090000_convert_developer_accounts_to_owner.php');
        $migration->up();

        $this->assertSame('owner', $user->fresh()->role);
        $this->assertSame('owner', $application->fresh()->requested_role);
        $this->assertSame('individual', $application->fresh()->ownership_type);
    }
}
