<?php

namespace App\Support;

/**
 * How-to answers for the ButuanSpaces help assistant ("Charles").
 *
 * The same topics give the AI its knowledge of the site, answer questions
 * when the AI is unavailable, and supply the page links shown under a reply,
 * so links always point to real pages chosen by the system, not the AI.
 */
class HelpTopics
{
    /**
     * @return list<array{id: string, title: string, keywords: list<string>, answer: string, links: list<array{label: string, path: string}>}>
     */
    public static function all(): array
    {
        return [
            [
                'id' => 'search',
                'title' => 'Finding a property',
                'keywords' => ['find', 'search', 'browse', 'filter', 'look for', 'hanap', 'pangita', 'office', 'warehouse', 'retail', 'lot', 'price', 'barangay', 'sqm'],
                'answer' => 'Open Properties to browse every published listing. Use the filters for property type, listing type (rent, lease or sale), availability, barangay, price and features, and sort the results. You can also describe what you need in plain words in the AI search box, for example "200 sqm warehouse under 80,000 a month".',
                'links' => [['label' => 'Browse properties', 'path' => '/properties']],
            ],
            [
                'id' => 'map',
                'title' => 'Map view',
                'keywords' => ['map', 'location', 'where', 'pin', 'near', 'mapa'],
                'answer' => 'On the Properties page, switch from Grid to Map to see the current results as pins. Pin colours show availability: green available, amber reserved, red rented or leased, grey sold. Each property page also shows its own map pin.',
                'links' => [['label' => 'Open the map', 'path' => '/properties']],
            ],
            [
                'id' => 'availability',
                'title' => 'Availability labels',
                'keywords' => ['available', 'reserved', 'rented', 'leased', 'sold', 'taken', 'status', 'colour', 'color'],
                'answer' => 'Every listing shows a colour and a label: Available, Reserved (an offer is being negotiated, you can still inquire), Rented or Leased, or Sold. Rented and sold listings stay visible for 30 days so you know the space was taken, but they no longer accept inquiries.',
                'links' => [['label' => 'Browse properties', 'path' => '/properties']],
            ],
            [
                'id' => 'save',
                'title' => 'Saving properties and searches',
                'keywords' => ['save', 'saved', 'heart', 'favorite', 'favourite', 'bookmark', 'alert', 'notify', 'notification', 'later', 'i-save'],
                'answer' => 'Tap the heart on a listing card, or Save Property on its page, to keep it in Saved Properties; tap again to remove it. If you are not signed in you will be asked to sign in first and the listing is saved for you. On the Properties page you can also save your current filters as a search, and we email you when a new matching listing is approved (up to 10 saved searches).',
                'links' => [['label' => 'Saved properties', 'path' => '/buyer/saved-properties']],
            ],
            [
                'id' => 'inquire',
                'title' => 'Contacting a publisher',
                'keywords' => ['contact', 'inquire', 'inquiry', 'message', 'call', 'messenger', 'viber', 'email', 'reply', 'visit', 'viewing', 'tawag'],
                'answer' => 'Open the property and press Send an inquiry, then write your message. You need a free account so the conversation stays in My Inquiries, where you can read replies and keep messaging. Owners and brokers who inquire about another listing find the conversation under Inquiries I Sent in their workspace. Some publishers also show a phone number, Messenger, Viber or email on the Listed by card.',
                'links' => [['label' => 'My inquiries', 'path' => '/buyer/inquiries']],
            ],
            [
                'id' => 'verified',
                'title' => 'Verified brokers and trust',
                'keywords' => ['verified', 'legit', 'licensed', 'license', 'prc', 'dhsud', 'trust', 'real broker', 'fake', 'badge', 'credential', 'is this broker', 'is the broker'],
                'answer' => 'A Verified broker badge means an administrator checked the broker\'s PRC license and DHSUD registration and both are still valid; the Listed by card shows the numbers, validity dates and firm. If a credential lapses, the badge changes to Registration being renewed. Owner listings say they were listed directly by the owner. Every listing is reviewed by an administrator before it is published.',
                'links' => [['label' => 'Browse properties', 'path' => '/properties']],
            ],
            [
                'id' => 'safety',
                'title' => 'Staying safe',
                'keywords' => ['scam', 'safe', 'safety', 'deposit', 'pay', 'payment', 'gcash', 'reservation fee', 'money', 'suspicious', 'fraud', 'bayad'],
                'answer' => 'ButuanSpaces never handles payments. Do not send a deposit or reservation fee before you have seen the property in person and checked the owner\'s documents or the broker\'s license. If a message asks you for money early, a yellow safety warning appears under it on your screen (the person who sent it does not see the warning). If something looks wrong, use Report this listing on the property page.',
                'links' => [['label' => 'Report an issue', 'path' => '/report-issue']],
            ],
            [
                'id' => 'report',
                'title' => 'Reporting a listing or a problem',
                'keywords' => ['report', 'wrong', 'incorrect', 'problem', 'bug', 'error', 'broken', 'not working', 'issue', 'complain'],
                'answer' => 'To report a listing, open it and press Report this listing at the bottom; you do not need to sign in. For a problem with the website itself, use Report an Issue. An administrator reviews every report.',
                'links' => [['label' => 'Report an issue', 'path' => '/report-issue']],
            ],
            [
                'id' => 'account',
                'title' => 'Creating an account and signing in',
                'keywords' => ['register', 'sign up', 'signup', 'create account', 'login', 'log in', 'sign in', 'google', 'confirm', 'verify email', 'confirmation'],
                'answer' => 'Press Sign Up to create a free buyer account with your email (or continue with Google). We send a confirmation link to your email; open it to confirm your address. Then sign in with Log In.',
                'links' => [['label' => 'Sign up', 'path' => '/register'], ['label' => 'Log in', 'path' => '/login']],
            ],
            [
                'id' => 'password',
                'title' => 'Forgotten password',
                'keywords' => ['password', 'forgot', 'reset', 'cannot log in', "can't log in", 'locked'],
                'answer' => 'On the Log In page press Forgot password, enter your email, and open the reset link we send you to choose a new password. If you are signed in, you can change it in Account settings.',
                'links' => [['label' => 'Reset password', 'path' => '/forgot-password']],
            ],
            [
                'id' => 'settings',
                'title' => 'Account settings',
                'keywords' => ['account', 'settings', 'profile', 'name', 'phone', 'change email', 'delete account', 'remove account'],
                'answer' => 'Open Account to update your name and phone number, change your sign-in email (we send a confirmation link to the new address), change your password, or delete your account.',
                'links' => [['label' => 'Account settings', 'path' => '/account']],
            ],
            [
                'id' => 'list',
                'title' => 'Listing a property',
                'keywords' => ['list', 'post', 'publish', 'sell', 'rent out', 'lease out', 'advertise', 'become a publisher', 'owner', 'my property', 'ibaligya', 'paabangan'],
                'answer' => 'Sign in, then use Become a Publisher to request owner access (as the owner or their authorized representative) or broker access. After an administrator approves you, open your workspace and choose Add Property (owners) or Add Listing (brokers). Fill in the details, photos and map pin, then submit it for review; it goes public once an administrator approves it.',
                'links' => [['label' => 'Become a publisher', 'path' => '/publisher/apply']],
            ],
            [
                'id' => 'broker',
                'title' => 'Becoming a verified broker',
                'keywords' => ['become a broker', 'as a broker', 'broker access', 'i am a broker', "i'm a broker", 'my license', 'my prc', 'my dhsud', 'renew', 'renewal', 'apply as broker'],
                'answer' => 'Apply for broker access with your PRC license number, DHSUD registration number, their validity dates, your firm details and affiliations. An administrator verifies them before you can list. When a credential is about to expire, renew it from your Profile & Contact page so your badge stays verified.',
                'links' => [['label' => 'Become a publisher', 'path' => '/publisher/apply']],
            ],
            [
                'id' => 'manage',
                'title' => 'Managing listings',
                'keywords' => ['edit', 'update', 'draft', 'pending', 'rejected', 'review', 'photo', 'photos', 'image', 'mark as rented', 'mark as sold', 'availability', 'my listings', 'my properties'],
                'answer' => 'In your workspace open My Properties (owners) or My Listings (brokers). You can save a draft, submit for review, edit a listing, add photos, and update its availability to reserved, rented or sold. Rejected listings show the administrator\'s note so you can fix and resubmit. The AI can help write the description, suggest titles and add tags.',
                'links' => [],
            ],
            [
                'id' => 'publisher-inquiries',
                'title' => 'Answering inquiries as a publisher',
                'keywords' => ['inquiries', 'answer', 'respond', 'buyer message', 'unanswered', 'suggested reply', 'priority'],
                'answer' => 'Open Inquiries in your workspace. Each inquiry shows a short AI summary and priority, and you can use a suggested reply as a starting point and edit it before sending. The sidebar badge counts inquiries still waiting for a reply.',
                'links' => [],
            ],
            [
                'id' => 'dashboard',
                'title' => 'Dashboard',
                'keywords' => ['dashboard', 'views', 'statistics', 'stats', 'insight', 'market', 'chart'],
                'answer' => 'Your dashboard shows your listings, inquiries and page views for the selected period, with short AI insights written from those figures, and a market section with average prices per square meter across Butuan.',
                'links' => [],
            ],
            [
                'id' => 'about',
                'title' => 'About ButuanSpaces',
                'keywords' => ['about', 'butuanspaces', 'free', 'cost', 'fee', 'commission'],
                'answer' => 'ButuanSpaces is a free directory of commercial property in Butuan City: offices, retail spaces, warehouses and commercial lots, posted by property owners and licensed brokers and reviewed by administrators. It organizes listings and conversations; it does not handle payments, contracts, land titles or appraisals.',
                'links' => [['label' => 'About & FAQ', 'path' => '/about']],
            ],
        ];
    }

    /** Workspace pages for links that depend on the signed-in role. */
    public static function workspaceLinks(string $topicId, ?string $role): array
    {
        $base = match ($role) {
            'owner' => ['/owner', 'My properties', '/owner/properties', '/owner/profile'],
            'broker' => ['/broker', 'My listings', '/broker/listings', '/broker/profile'],
            default => null,
        };
        if ($base === null) {
            return [];
        }
        [$prefix, $listingsLabel, $listingsPath, $profilePath] = $base;

        return match ($topicId) {
            'list' => [['label' => 'Add a property', 'path' => $role === 'broker' ? '/broker/listings/create' : '/owner/properties/create']],
            'manage' => [['label' => $listingsLabel, 'path' => $listingsPath]],
            'publisher-inquiries' => [['label' => 'Inquiries', 'path' => $prefix.'/inquiries']],
            'dashboard' => [['label' => 'Dashboard', 'path' => $prefix.'/dashboard']],
            'broker' => $role === 'broker' ? [['label' => 'Profile & credentials', 'path' => $profilePath]] : [],
            default => [],
        };
    }

    /**
     * Topics whose keywords appear in the text, best match first.
     *
     * @return list<array{id: string, title: string, keywords: list<string>, answer: string, links: list<array{label: string, path: string}>}>
     */
    public static function match(string $text, int $limit = 2): array
    {
        $text = ' '.mb_strtolower($text).' ';
        $scored = [];
        foreach (self::all() as $index => $topic) {
            $score = 0;
            foreach ($topic['keywords'] as $keyword) {
                if (preg_match('/(?<![\pL\pN])'.preg_quote($keyword, '/').'/u', $text)) {
                    $score += str_contains($keyword, ' ') ? 2 : 1;
                }
            }
            if ($score > 0) {
                $scored[] = [$score, $index, $topic];
            }
        }
        usort($scored, fn (array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);

        return array_map(fn (array $row): array => $row[2], array_slice($scored, 0, $limit));
    }

    /** Short reference given to the AI so it answers from how the site really works. */
    public static function knowledge(): string
    {
        return implode("\n", array_map(
            fn (array $topic): string => '- '.$topic['title'].': '.$topic['answer'],
            self::all(),
        ));
    }
}
