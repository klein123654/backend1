<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BrokerVerification;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\PublisherApplication;
use App\Models\User;
use App\Notifications\Account\AccountRemovedByAdmin;
use App\Notifications\BrokerVerificationReviewed;
use App\Notifications\ListingRemoved;
use App\Notifications\ListingReviewed;
use App\Notifications\PublisherApplicationReviewed;
use App\Services\AccountDeletion;
use App\Services\PropertyImageStorage;
use App\Services\SavedSearchAlerts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class AdminController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        return response()->json(['data' => [
            'users' => User::count(),
            'listings' => Property::count(),
            'pending_listings' => Property::where('status', 'pending')->count(),
            'open_inquiries' => Inquiry::whereIn('status', ['new', 'in_progress'])->count(),
            'open_reports' => PropertyReport::where('status', 'open')->count(),
            'pending_verifications' => BrokerVerification::where('status', 'pending')->count()
                + PublisherApplication::where('status', 'pending')->count(),
        ]]);
    }

    public function listings(Request $request): JsonResponse
    {
        return $this->paged($request, Property::with(['owner:id,name,email', 'broker:id,name,email', 'images'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()->orderByDesc('id'));
    }

    public function decideListing(Request $request, Property $property): JsonResponse
    {
        $admin = $request->user();
        abort_unless($property->status === 'pending', 409, 'Only pending listings can be reviewed.');
        $data = $request->validate([
            'status' => ['required', 'in:published,rejected,draft'],
            'review_notes' => ['nullable', 'required_if:status,rejected', 'string', 'max:5000'],
        ]);
        $property->status = $data['status'];
        $property->published_at = $data['status'] === 'published' ? now() : null;
        if ($data['status'] === 'published') {
            $property->markAvailabilityConfirmed();
        }
        $property->reviewed_by = $admin->id;
        $property->reviewed_at = now();
        $property->review_notes = $data['review_notes'] ?? null;
        $property->save();

        if ($property->owner) {
            $this->notifySafely($property->owner, new ListingReviewed($property));
        }

        // Alert saved-search subscribers the first time a listing goes live
        // (re-approvals after an edit don't email them again).
        if ($data['status'] === 'published' && Cache::add('saved-search-alerted:'.$property->id, true, now()->addDays(90))) {
            try {
                app(SavedSearchAlerts::class)->notifyFor($property);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return response()->json(['data' => $property->fresh()->load(['owner:id,name,email', 'broker:id,name,email', 'images'])]);
    }

    public function unpublishListing(Request $request, Property $property): JsonResponse
    {
        $admin = $request->user();
        abort_unless($property->status === 'published', 409, 'Only published listings can be unpublished.');

        $data = $request->validate([
            'review_notes' => ['required', 'string', 'max:5000'],
        ]);

        $property->update([
            'status' => 'draft',
            'published_at' => null,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'review_notes' => $data['review_notes'],
        ]);

        if ($property->owner) {
            $this->notifySafely($property->owner, new ListingReviewed($property, wasUnpublished: true));
        }

        return response()->json(['data' => $property->fresh()->load(['owner:id,name,email', 'broker:id,name,email', 'images'])]);
    }

    /**
     * Permanently delete any listing, e.g. spam or test data. The owner is emailed.
     */
    public function deleteListing(Request $request, Property $property, PropertyImageStorage $imageStorage): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:5000'],
        ]);

        $owner = $property->owner;
        $title = $property->title;

        $imageStorage->deleteListing($property);

        if ($owner) {
            $this->notifySafely($owner, new ListingRemoved($title, $data['reason'] ?? null));
        }

        return response()->json(['message' => 'Listing deleted.']);
    }

    public function users(Request $request): JsonResponse
    {
        return $this->paged($request, User::query()->select('id', 'name', 'email', 'phone', 'role', 'account_status', 'created_at')
            ->latest()->orderByDesc('id'));
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        abort_if($user->role === 'admin', 403, 'Administrator accounts cannot be changed here.');
        $data = $request->validate(['account_status' => ['required', 'in:active,suspended']]);
        $user->update($data);
        if ($data['account_status'] === 'suspended') {
            // End every signed-in session so the suspension takes effect immediately.
            $user->tokens()->delete();
        }

        return response()->json(['data' => $user->only(['id', 'name', 'email', 'phone', 'role', 'account_status', 'created_at'])]);
    }

    /**
     * Permanently delete a non-admin account (e.g. test or spam accounts).
     * The admin re-enters their own password; the person can be emailed.
     */
    public function deleteUser(Request $request, User $user, AccountDeletion $deletion): JsonResponse
    {
        $admin = $request->user();
        abort_if($user->role === 'admin', 403, 'Administrator accounts cannot be deleted.');

        $data = $request->validate([
            'password' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'notify_user' => ['sometimes', 'boolean'],
        ]);

        if (! Hash::check($data['password'], $admin->password)) {
            return response()->json([
                'message' => 'That password is incorrect.',
                'type' => 'validation_error',
                'errors' => ['password' => ['That password is incorrect.']],
            ], 422);
        }

        $email = $user->email;
        $name = $user->name;
        $deletion->delete($user);

        Log::info('Admin deleted account', [
            'admin_id' => $admin->id,
            'deleted_user_id' => $user->id,
            'deleted_role' => $user->role,
            'reason' => $data['reason'] ?? null,
        ]);

        if ($data['notify_user'] ?? false) {
            try {
                Notification::route('mail', $email)->notify(new AccountRemovedByAdmin($name, $data['reason'] ?? null));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return response()->json(['message' => "The account for {$name} was deleted."]);
    }

    public function verifications(Request $request): JsonResponse
    {
        return $this->paged($request, BrokerVerification::with('broker:id,name,email,phone')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('updated_at')->orderByDesc('id'));
    }

    /**
     * Record the result of the yearly check that a verified broker's DHSUD
     * registration is still active. An inactive registration removes the
     * broker's verification until they submit renewed credentials.
     */
    public function recordDhsudCheck(Request $request, BrokerVerification $verification): JsonResponse
    {
        abort_unless($verification->status === 'verified', 409, 'Only verified brokers can be re-checked.');

        $data = $request->validate([
            'result' => ['required', 'in:active,inactive'],
            'review_notes' => ['nullable', 'required_if:result,inactive', 'string', 'max:5000'],
        ], [
            'review_notes.required_if' => 'Explain what was found so the broker knows what to renew.',
        ]);

        if ($data['result'] === 'active') {
            $verification->update(['dhsud_checked_at' => now()]);
        } else {
            $verification->update([
                'status' => 'rejected',
                'review_notes' => $data['review_notes'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'dhsud_checked_at' => now(),
            ]);

            if ($verification->broker) {
                $this->notifySafely($verification->broker, new BrokerVerificationReviewed($verification));
            }
        }

        return response()->json(['data' => $verification->fresh()->load('broker:id,name,email,phone')]);
    }

    public function decideVerification(Request $request, BrokerVerification $verification): JsonResponse
    {
        $admin = $request->user();
        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
            'review_notes' => ['nullable', 'required_if:status,rejected', 'string', 'max:5000'],
        ]);
        $verification->update([
            ...$data,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            // Approving includes checking the DHSUD registration.
            ...($data['status'] === 'verified' ? ['dhsud_checked_at' => now(), 'expiry_reminder_sent_at' => null] : []),
        ]);

        if ($verification->broker) {
            $this->notifySafely($verification->broker, new BrokerVerificationReviewed($verification));
        }

        return response()->json(['data' => $verification->fresh()->load('broker:id,name,email,phone')]);
    }

    public function publisherApplications(Request $request): JsonResponse
    {
        return $this->paged($request, PublisherApplication::with('applicant:id,name,email,phone,role')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()->orderByDesc('id'));
    }

    public function decidePublisherApplication(Request $request, PublisherApplication $application): JsonResponse
    {
        $admin = $request->user();
        abort_unless($application->status === 'pending', 409, 'Only pending applications can be reviewed.');

        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'required_if:status,rejected', 'string', 'max:5000'],
        ]);

        $application->update([
            ...$data,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        if ($data['status'] === 'approved') {
            $application->applicant()->update(['role' => $application->requested_role]);

            if ($application->requested_role === 'broker') {
                BrokerVerification::updateOrCreate(
                    ['broker_id' => $application->user_id],
                    [
                        ...$application->only(BrokerVerification::CREDENTIAL_FIELDS),
                        'status' => 'verified',
                        'reviewed_by' => $admin->id,
                        'reviewed_at' => now(),
                        'dhsud_checked_at' => now(),
                        'expiry_reminder_sent_at' => null,
                        'review_notes' => $application->review_notes,
                    ],
                );
            }
        }

        if ($application->applicant) {
            $this->notifySafely($application->applicant, new PublisherApplicationReviewed($application));
        }

        return response()->json([
            'data' => $application->fresh()->load('applicant:id,name,email,phone,role'),
        ]);
    }

    public function reports(Request $request): JsonResponse
    {
        return $this->paged($request, PropertyReport::with(['property:id,title', 'reporter:id,name,email'])
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'in_progress' THEN 1 ELSE 2 END")
            ->latest()->orderByDesc('id'));
    }

    public function updateReport(Request $request, PropertyReport $report): JsonResponse
    {
        $admin = $request->user();
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved'],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $report->update([...$data, 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);

        return response()->json(['data' => $report->fresh()->load(['property:id,title', 'reporter:id,name,email'])]);
    }

    /**
     * One page of an admin list, with items needing review first, plus the
     * paging details the admin screens use to load the remaining pages.
     *
     * @param  Builder<Model>  $query
     */
    private function paged(Request $request, Builder $query): JsonResponse
    {
        $filters = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $page = $query->paginate((int) ($filters['per_page'] ?? 50));

        return response()->json([
            'data' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }
}
