<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Property;
use App\Notifications\InquiryReplyReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesListings;
use Tests\TestCase;

/** Administrators moderate listings and accounts but never read private conversations. */
class InquiryPrivacyTest extends TestCase
{
    use MakesListings, RefreshDatabase;

    private function inquiry(): Inquiry
    {
        $listing = $this->makeListing($this->makeUser('owner'));
        $buyer = $this->makeUser('buyer');

        $inquiry = Inquiry::create([
            'property_id' => $listing->id, 'buyer_id' => $buyer->id, 'name' => $buyer->name,
            'email' => $buyer->email, 'message' => 'Private question about the lease.', 'status' => 'new', 'ai_priority' => 'unscored',
        ]);
        $inquiry->messages()->create(['sender_id' => $buyer->id, 'body' => 'Private question about the lease.']);

        return $inquiry;
    }

    public function test_admins_cannot_list_read_reply_to_or_change_inquiries(): void
    {
        $inquiry = $this->inquiry();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->getJson('/api/admin/inquiries')->assertNotFound();
        $this->getJson("/api/inquiries/{$inquiry->id}/messages")->assertForbidden();
        $this->postJson("/api/inquiries/{$inquiry->id}/messages", ['body' => 'Hello from admin'])->assertForbidden();
        $this->patchJson("/api/inquiries/{$inquiry->id}", ['status' => 'resolved'])->assertForbidden();
        $this->assertSame(1, $inquiry->messages()->count());
        $this->assertSame('new', $inquiry->fresh()->status);
    }

    public function test_the_admin_dashboard_only_counts_inquiries(): void
    {
        $this->inquiry();
        Sanctum::actingAs($this->makeUser('admin'));

        $response = $this->getJson('/api/admin/dashboard')->assertOk();
        $this->assertStringNotContainsString('Private question', $response->getContent());
    }

    public function test_publishers_cannot_inquire_about_their_own_listing(): void
    {
        $owner = $this->makeUser('owner');
        $listing = $this->makeListing($owner);
        Sanctum::actingAs($owner);

        $this->postJson("/api/properties/{$listing->id}/inquiries", [
            'name' => $owner->name, 'email' => $owner->email, 'message' => 'Testing my own listing inquiry form.',
        ])->assertStatus(409);
        $this->assertSame(0, Inquiry::count());
    }

    public function test_reports_are_only_accepted_for_public_listings(): void
    {
        $draft = $this->makeListing($this->makeUser('owner'), ['status' => 'draft', 'published_at' => null]);
        $this->assertInstanceOf(Property::class, $draft);

        $this->postJson("/api/properties/{$draft->id}/reports", ['reason' => 'Already rented or sold'])->assertNotFound();
    }

    /** @return array<string, array{string}> */
    public static function publisherRoles(): array
    {
        return ['broker' => ['broker'], 'owner' => ['owner']];
    }

    #[DataProvider('publisherRoles')]
    public function test_publishers_can_read_and_reply_to_inquiries_they_sent_about_other_listings(string $role): void
    {
        Notification::fake();
        $listingOwner = $this->makeUser('owner');
        $listing = $this->makeListing($listingOwner);
        $sender = $this->makeUser($role);
        $inquiry = Inquiry::create([
            'property_id' => $listing->id, 'buyer_id' => $sender->id, 'name' => $sender->name,
            'email' => $sender->email, 'message' => 'Is this available?', 'status' => 'new', 'ai_priority' => 'unscored',
        ]);
        $inquiry->messages()->create(['sender_id' => $sender->id, 'body' => 'Is this available?']);
        $inquiry->messages()->create(['sender_id' => $listingOwner->id, 'body' => 'Yes, it is.']);

        Sanctum::actingAs($sender);
        $this->getJson('/api/my/inquiries/sent')->assertOk()->assertJsonPath('data.0.id', $inquiry->id);
        $this->getJson("/api/inquiries/{$inquiry->id}/messages")->assertOk()->assertJsonCount(2, 'data');
        $this->postJson("/api/inquiries/{$inquiry->id}/messages", ['body' => 'Great, can I visit Friday?'])->assertCreated();

        // Sending an inquiry does not make them the publisher of that conversation.
        $this->patchJson("/api/inquiries/{$inquiry->id}", ['status' => 'resolved'])->assertForbidden();
        $this->postJson("/api/inquiries/{$inquiry->id}/suggest-reply")->assertForbidden();
        $this->assertSame('new', $inquiry->fresh()->status);
        Notification::assertSentTo($listingOwner, InquiryReplyReceived::class);
    }

    public function test_other_publishers_still_cannot_read_someone_elses_inquiry(): void
    {
        $inquiry = $this->inquiry();

        foreach (['broker', 'owner'] as $role) {
            Sanctum::actingAs($this->makeUser($role));
            $this->getJson("/api/inquiries/{$inquiry->id}/messages")->assertForbidden();
            $this->postJson("/api/inquiries/{$inquiry->id}/messages", ['body' => 'Hi'])->assertForbidden();
        }
        $this->assertSame(1, $inquiry->messages()->count());
    }

    public function test_sent_inquiries_show_who_the_inquirer_is_talking_to(): void
    {
        $owner = $this->makeUser('owner', ['name' => 'Olivia Owner']);
        $broker = $this->makeUser('broker', ['name' => 'Bruno Broker']);
        $ownerListing = $this->makeListing($owner);
        $brokerListing = $this->makeListing($broker);
        $buyer = $this->makeUser('buyer');
        foreach ([$ownerListing, $brokerListing] as $listing) {
            Inquiry::create([
                'property_id' => $listing->id, 'buyer_id' => $buyer->id, 'name' => $buyer->name,
                'email' => $buyer->email, 'message' => 'Is this available?', 'status' => 'new', 'ai_priority' => 'unscored',
            ]);
        }
        Sanctum::actingAs($buyer);

        $rows = collect($this->getJson('/api/my/inquiries/sent')->assertOk()->json('data'))->keyBy('property_id');
        $this->assertSame('Olivia Owner', $rows[$ownerListing->id]['property']['owner']['name']);
        $this->assertNull($rows[$ownerListing->id]['property']['broker']);
        $this->assertSame('Bruno Broker', $rows[$brokerListing->id]['property']['broker']['name']);
        $this->assertArrayNotHasKey('email', $rows[$brokerListing->id]['property']['broker']);
    }
}
