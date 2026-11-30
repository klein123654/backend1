<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesListings;
use Tests\TestCase;

/** Admin lists page through every record and always show items awaiting review first. */
class AdminListPagingTest extends TestCase
{
    use MakesListings, RefreshDatabase;

    public function test_an_old_pending_listing_stays_on_the_first_page_and_every_listing_is_reachable(): void
    {
        $owner = $this->makeUser('owner');
        $oldPending = $this->makeListing($owner, ['status' => 'pending', 'title' => 'Old pending warehouse']);
        $oldPending->forceFill(['created_at' => now()->subYear()])->save();
        for ($i = 0; $i < 55; $i++) {
            $this->makeListing($owner, ['status' => 'published']);
        }
        Sanctum::actingAs($this->makeUser('admin'));

        $first = $this->getJson('/api/admin/properties')->assertOk()
            ->assertJsonPath('meta.total', 56)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.id', $oldPending->id);
        $this->assertCount(50, $first->json('data'));

        $second = $this->getJson('/api/admin/properties?page=2')->assertOk();
        $ids = [...$first->json('data.*.id'), ...$second->json('data.*.id')];
        $this->assertEqualsCanonicalizing(Property::pluck('id')->all(), $ids);
    }

    public function test_page_size_is_capped(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $this->getJson('/api/admin/users?per_page=101')->assertUnprocessable();
        $this->getJson('/api/admin/users?per_page=100')->assertOk()->assertJsonPath('meta.per_page', 100);
    }
}
