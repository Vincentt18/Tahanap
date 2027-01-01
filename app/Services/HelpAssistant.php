<?php

namespace App\Services;

use App\Models\ReferencePoint;
use App\Models\User;
use Illuminate\Support\Arr;

class HelpAssistant
{
    /**
     * Highest monthly rents offered as a quick choice. People can also type their own amount.
     */
    private const array BUDGETS = [3000, 4000, 5000, 8000];

    /**
     * English and Filipino words that lead to each answer. A phrase counts more than a single word,
     * and a word of four letters or more also matches longer words that start with it.
     */
    private const array KEYWORDS = [
        'visit' => ['visit', 'bisita', 'bumisita', 'bibisita', 'pagbisita', 'bisitahin', 'tour', 'viewing', 'schedule', 'request a visit', 'see the room', 'makita ang kwarto', 'makita ang kuwarto', 'tingnan ang kwarto', 'tingnan ang kuwarto'],
        'change-visit' => ['cancel', 'reschedule', 'resched', 'kansela', 'kanselahin', 'ikansela', 'magkansela', 'cancel visit', 'cancel my visit', 'change my visit', 'move my visit', 'ilipat ang bisita', 'ibang oras', 'baguhin ang oras', 'baguhin ang bisita', 'baguhin ang oras ng bisita', 'magkansela ng bisita', 'kanselahin ang bisita', 'palitan ang oras'],
        'ask' => ['inquiry', 'inquire', 'inquiries', 'mensahe', 'message', 'magtanong', 'itanong', 'chat', 'reply', 'contact the landlord', 'contact landlord', 'message the landlord', 'talk to the landlord', 'kausapin ang landlord', 'kontakin ang landlord', 'tanungin ang landlord'],
        'safety' => ['scam', 'scammer', 'fake', 'peke', 'niloko', 'manloloko', 'lokohin', 'maloko', 'legit', 'safe', 'ligtas', 'deposit', 'deposito', 'downpayment', 'reservation', 'gcash', 'down payment', 'pay first', 'before visiting', 'bago bumisita', 'bago ang pagbisita', 'pay before', 'bayad muna', 'magbayad muna'],
        'cost' => ['free', 'libre', 'fee', 'fees', 'charge', 'charges', 'komisyon', 'commission', 'booking fee', 'may bayad', 'magkano ang tahanap', 'how much is tahanap', 'pay tahanap'],
        'address' => ['address', 'tirahan', 'exact address', 'exact location', 'eksaktong address', 'saan ang eksaktong', 'phone number', 'contact number', 'number ng landlord'],
        'report' => ['report', 'ireport', 'isumbong', 'sumbong', 'reklamo', 'complain', 'complaint', 'wrong information', 'maling impormasyon'],
        'alerts' => ['alert', 'alerto', 'alerts', 'notify', 'abisuhan', 'saved search', 'save search', 'save this search', 'new rooms', 'bagong kwarto', 'bagong kuwarto'],
        'verification-email' => ['verification', 'verify', 'iverify', 'maverify', 'spam', 'verification email', 'verify my email', 'verify email', 'verification link', 'no email', 'did not get the email', 'didnt get the email', 'walang email', 'walang dumating', 'hindi dumating', 'di dumating', 'hindi ko natanggap', 'wala akong natanggap'],
        'password' => ['password', 'forgot', 'nakalimutan', 'login', 'sign in', 'log in', 'cant log in', 'makapasok', 'hindi makapasok', 'hindi makalogin', 'forgot password', 'forgot my password', 'nakalimutan ang password', 'nakalimutan ko ang password', 'change password', 'palitan ang password'],
        'delete-account' => ['delete account', 'delete my account', 'burahin ang account', 'tanggalin ang account', 'close my account', 'download my data', 'my data', 'privacy'],
        'post' => ['landlord account', 'post a listing', 'post my', 'post listing', 'add a listing', 'add listing', 'create a listing', 'list my', 'list a place', 'rent out', 'magpaupa', 'nagpapaupa', 'paupahan', 'ipaupa', 'maglista', 'magpost', 'mag post', 'magdagdag ng listing', 'maglagay ng listing', 'become a landlord', 'maging landlord'],
        'approval' => ['approve', 'approval', 'approved', 'aprubado', 'aprubahan', 'naaprubahan', 'pending', 'rejected', 'tinanggihan', 'listing not showing', 'not public', 'listing is waiting', 'waiting for approval', 'hindi makita ang listing', 'hindi lumalabas', 'hindi pa nakalathala', 'hindi pa naaprubahan', 'bakit naghihintay'],
        'availability' => ['full', 'puno', 'napuno', 'occupied', 'vacant', 'bakante', 'availability', 'mark as full', 'room is full', 'puno na', 'hide my listing', 'hide listing', 'itago ang listing'],
        'visiting-hours' => ['visiting hours', 'visit hours', 'oras ng pagbisita', 'oras ng bisita', 'set my hours', 'when tenants can visit'],
        'badge' => ['badge', 'verified badge', 'verified landlord', 'verify my landlord', 'get verified', 'permit', 'valid id', 'maging verified', 'send my id', 'magpadala ng id'],
        'find' => ['find', 'hanap', 'maghanap', 'hanapan', 'naghahanap', 'paghahanap', 'search', 'looking for', 'find a room', 'maghanap ng kwarto', 'maghanap ng kuwarto', 'bedspace', 'bed space', 'dorm', 'boarding house', 'room near', 'rooms near', 'malapit sa'],
        'person' => ['person', 'human', 'admin', 'staff', 'support', 'tao', 'makausap', 'talk to a person', 'talk to someone', 'real person', 'contact us', 'contact you', 'totoong tao', 'kausapin ang admin'],
    ];

    /**
     * Everything the help window needs: the room finder, the ready-made answers, and its own words.
     *
     * @return array{steps: list<array<string, mixed>>, questions: list<array<string, mixed>>, text: array<string, string>, keywords: array{find: list<string>, person: list<string>}, urls: array{search: string, contact: string}}
     */
    public function for(?User $user): array
    {
        return [
            'steps' => $user?->role === 'landlord' ? [] : $this->steps(),
            'questions' => $this->questions($user),
            'keywords' => Arr::only(self::KEYWORDS, ['find', 'person']),
            'urls' => ['search' => route('listings.search'), 'contact' => route('contact')],
            'text' => [
                'greeting' => __('Hi! I’m an automatic helper with ready-made answers. What do you need?'),
                'find' => __('Find me a room'),
                'ask' => __('Ask a question'),
                'person' => __('Talk to a person'),
                'questions' => __('Which question is closest to yours?'),
                'another' => __('Ask something else'),
                'closest' => __('I found more than one answer. Which one do you mean?'),
                'unknown' => __('Sorry, I don’t have an answer for that. Try other words, choose a question below, or contact us.'),
                'tap' => __('Sorry, I didn’t understand that. Please tap one of the choices.'),
                'amount' => __('Please type an amount from ₱500 to ₱200,000.'),
                'upTo' => __('Up to ₱:amount'),
                'done' => __('Your search is ready: :filters.'),
                'doneAll' => __('Your search is ready. It shows every room that is available now.'),
                'show' => __('Show rooms'),
                'skip' => __('No must-haves'),
                'next' => __('Continue'),
                'contact' => __('Contact us'),
                'contactAnswer' => __('Our contact page shows how to reach our team. For questions about one room, open its listing and ask the landlord there.'),
            ],
        ];
    }

    /**
     * The room finder. Each choice carries the search filters it adds.
     *
     * @return list<array<string, mixed>>
     */
    private function steps(): array
    {
        $places = ReferencePoint::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $steps = [
            [
                'question' => __('What monthly rent can you pay? Choose one or type an amount.'),
                'acceptsAmount' => true,
                'options' => [
                    ...array_map(fn (int $budget): array => [
                        'label' => __('Up to ₱:amount', ['amount' => number_format($budget)]),
                        'query' => ['max_rent' => $budget],
                    ], self::BUDGETS),
                    ['label' => __('Any budget'), 'query' => []],
                ],
            ],
            [
                'question' => __('What kind of room?'),
                'options' => [
                    ['label' => __('Private room'), 'query' => ['room_type' => 'private']],
                    ['label' => __('Shared room'), 'query' => ['room_type' => 'shared']],
                    ['label' => __('Studio'), 'query' => ['room_type' => 'studio']],
                    ['label' => __('Any type'), 'query' => []],
                ],
            ],
            [
                'question' => __('Anything you must have? Choose as many as you like.'),
                'isMultiple' => true,
                'options' => [
                    ...array_map(fn (string $slug): array => [
                        'label' => __([...ListingSearch::UTILITIES, ...ListingSearch::AMENITIES][$slug]),
                        'query' => ['utilities' => [$slug]],
                    ], ['wi-fi', 'own-bathroom', 'air-conditioning']),
                    ['label' => __('No curfew'), 'query' => ['curfew' => 'none']],
                    ['label' => __('Visitors allowed'), 'query' => ['visitors_allowed' => '1']],
                    ['label' => __('Pets allowed'), 'query' => ['pets_allowed' => '1']],
                    ['label' => __('Women only'), 'query' => ['gender_policy' => 'women_only']],
                    ['label' => __('Men only'), 'query' => ['gender_policy' => 'men_only']],
                ],
            ],
        ];

        if ($places->isEmpty()) {
            return $steps;
        }

        return [
            [
                'question' => __('Which school or workplace should it be near?'),
                'options' => [
                    ...$places->map(fn (ReferencePoint $place): array => [
                        'label' => $place->name,
                        'query' => ['reference_point_id' => $place->getKey(), 'sort' => 'distance'],
                    ])->all(),
                    ['label' => __('Anywhere'), 'query' => []],
                ],
            ],
            ...$steps,
        ];
    }

    /**
     * Questions that do not fit the person's role are not listed, but typing can still find them.
     *
     * @return list<array{label: string, answer: string, link: array{label: string, url: string}|null, keywords: list<string>, isListed: bool}>
     */
    private function questions(?User $user): array
    {
        $isLandlord = $user?->role === 'landlord';
        $needsVerification = $user !== null && ! $user->hasVerifiedEmail();
        $tenantQuestions = [
            'visit' => [
                __('How do I visit a room?'),
                __('Open the listing and choose “Request a visit”. Pick a time and send it. The landlord confirms the time, and we email you. You need a tenant account with a verified email.'),
                [__('Search rooms'), route('listings.search')],
            ],
            'change-visit' => [
                __('How do I change or cancel a visit?'),
                __('Open your dashboard and find the visit under “Your visit requests”. You can pick a new time or cancel there. The landlord is told right away.'),
                $isLandlord ? null : [__('Open my dashboard'), route('tenant.dashboard')],
            ],
            'ask' => [
                __('How do I ask the landlord a question?'),
                __('Open the listing, write your question under “Ask the landlord”, and send it. The answer appears in your messages, and we email you too.'),
                $isLandlord ? [__('Inquiries'), route('landlord.inquiries.index')] : [__('Messages'), route('tenant.inquiries.index')],
            ],
            'safety' => [
                __('How do I avoid scams?'),
                __('Visit the room and meet the landlord before you pay anything. Ask for a receipt for every payment. Be careful if someone hurries you or asks for money before a visit. If something feels wrong, do not pay, and report the listing.'),
                null,
            ],
            'cost' => [
                __('Does Tahanap charge a fee?'),
                __('No. There are no booking fees, and Tahanap does not collect rent or deposits. You pay the landlord directly, so visit the room first.'),
                [__('Terms of Use'), route('terms')],
            ],
            'address' => [
                __('Why can’t I see the exact address?'),
                __('To protect landlords, the exact address and contact details are shown only to people who are signed in and have a verified email.'),
                match (true) {
                    $user === null => [__('Log in'), route('login')],
                    $needsVerification => [__('Verify your email'), route('verification.notice')],
                    default => null,
                },
            ],
            'report' => [
                __('How do I report a listing?'),
                __('Sign in with a verified email, open the listing, and choose “Report this listing”. Only admins can see who sent the report.'),
                null,
            ],
            'alerts' => [
                __('Can I get an email about new rooms?'),
                __('Yes. Sign in as a tenant, search with the filters you want, and choose “Save this search”. We email you when a new place matches.'),
                [__('Search rooms'), route('listings.search')],
            ],
        ];
        $landlordQuestions = [
            'post' => [
                __('How do I post a listing?'),
                $user?->role === 'tenant'
                    ? __('You need a landlord account to post a listing. Contact us from the email address of your account and ask us to change it.')
                    : __('With a landlord account, choose “Add a listing”. Fill in the details, map pin, and photos, save, and then add at least one room. An admin checks the listing before it becomes public.'),
                match ($user?->role) {
                    null => [__('Create a landlord account'), route('register', ['role' => 'landlord'])],
                    'tenant' => [__('Contact us'), route('contact')],
                    default => [__('Add a listing'), route('landlord.listings.create')],
                },
            ],
            'approval' => [
                __('Why is my listing not public yet?'),
                __('An admin checks every new or changed listing first. It also needs at least one room. We email you when it is approved. If it is not, the reason is shown in your listings so you can fix it and save again.'),
                $isLandlord ? [__('Your listings'), route('landlord.listings.index')] : null,
            ],
            'availability' => [
                __('How do I show that a room is full?'),
                __('Open your listing, edit the room, and change “Beds already taken” or “Availability”. To hide the whole listing for a while, open its “…” menu and choose “Hide from tenants”.'),
                $isLandlord ? [__('Your listings'), route('landlord.listings.index')] : null,
            ],
            'visiting-hours' => [
                __('How do I set when tenants can visit?'),
                __('In your listings, open the “…” menu of a listing and choose “Visiting hours”. Tenants can then pick only the times you set.'),
                $isLandlord ? [__('Your listings'), route('landlord.listings.index')] : null,
            ],
            'badge' => [
                __('How do landlords get a verified badge?'),
                __('Landlords can send an ID or permit on the “Verification” page. An admin compares it with the account before adding the badge. The badge does not guarantee the landlord or the place.'),
                $isLandlord ? [__('Verification'), route('landlord.verification.show')] : null,
            ],
        ];
        $accountQuestions = [
            'verification-email' => [
                __('I didn’t get the verification email'),
                __('Wait a few minutes and check your spam folder. If it is not there, sign in to send it again, and check that your email address is spelled correctly.'),
                match (true) {
                    $user === null => [__('Log in'), route('login')],
                    $needsVerification => [__('Send the email again'), route('verification.notice')],
                    default => null,
                },
            ],
            'password' => [
                __('I forgot my password, or want to change it'),
                $user === null
                    ? __('Choose “Forgot your password?” and enter the email address of your account. We will email you a link to set a new one.')
                    : __('Open your profile and choose “Security” to set a new password.'),
                $user === null ? [__('Forgot your password?'), route('password.request')] : [__('Profile'), route('profile.edit')],
            ],
            'delete-account' => [
                __('How do I delete my account or download my data?'),
                __('Sign in and open your profile. You can download a copy of your data or delete your account there.'),
                [__('Profile'), route('profile.edit')],
            ],
        ];

        $listed = array_keys([
            ...($isLandlord ? [] : $tenantQuestions),
            ...($user?->role === 'tenant' ? [] : ($isLandlord ? $landlordQuestions : Arr::only($landlordQuestions, 'post'))),
            ...$accountQuestions,
        ]);

        return collect([...$tenantQuestions, ...$landlordQuestions, ...$accountQuestions])
            ->map(fn (array $question, string $key): array => [
                'label' => $question[0],
                'answer' => $question[1],
                'link' => $question[2] === null ? null : ['label' => $question[2][0], 'url' => $question[2][1]],
                'keywords' => self::KEYWORDS[$key],
                'isListed' => in_array($key, $listed, true),
            ])
            ->values()
            ->all();
    }
}
