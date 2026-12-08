{{--
|--------------------------------------------------------------------------
| Jpingo's Flame Grill Nottingham - SEO Head
|--------------------------------------------------------------------------
| Save as: resources/views/storefront/partials/seo-head.blade.php
| Include in <head>:
| @include('storefront.partials.seo-head')
|
| Per-page overrides:
| @section('meta_title', 'Menu | Jpingo\'s Flame Grill Nottingham')
| @section('meta_description', 'Explore our steaks, grills and burgers in Nottingham.')
|--------------------------------------------------------------------------
--}}

@php
    $s = \App\Models\Setting::current();

    $brand = "Jpingo's Flame Grill";
    $city = 'Nottingham';
    $homeUrl = url('/');
    $canonical = url()->current();

    $menuUrl = \Illuminate\Support\Facades\Route::has('storefront.menu.index')
        ? route('storefront.menu.index')
        : $homeUrl;

    $bookingUrl = \Illuminate\Support\Facades\Route::has('storefront.booking')
        ? route('storefront.booking')
        : null;

    /*
    |--------------------------------------------------------------------------
    | Delivery areas
    |--------------------------------------------------------------------------
    | IMPORTANT: Keep only areas where you genuinely provide delivery.
    | (Carried over from the previous site: check and edit these.)
    */

    $deliveryAreas = [
        'Nottingham City Centre',
        'Lace Market',
        'Hockley',
        'Sneinton',
        'Lenton',
        'Radford',
        'The Park',
        'Meadows',
        'West Bridgford',
        'Beeston',
        'Arnold',
        'Carlton',
        'Sherwood',
        'Mapperley',
        'Wollaton',
        'Bulwell',
    ];

    $deliveryPostcodes = [
        'NG1',
        'NG2',
        'NG3',
        'NG4',
        'NG5',
        'NG6',
        'NG7',
        'NG8',
        'NG9',
    ];

    /*
    |--------------------------------------------------------------------------
    | Default SEO metadata
    |--------------------------------------------------------------------------
    */

    $defaultTitle = "Jpingo's Flame Grill Nottingham | Steakhouse, Grill & Gourmet Burgers";

    $defaultDesc = "Flame-grilled steaks, gourmet burgers, desi grills and Italian dishes at Jpingo's Flame Grill, Nottingham. Book a table or order online for delivery or collection.";

    $metaTitle = trim($__env->yieldContent('meta_title')) ?: $defaultTitle;

    $metaDesc = trim($__env->yieldContent('meta_description')) ?: $defaultDesc;

    /*
    |--------------------------------------------------------------------------
    | Images
    |--------------------------------------------------------------------------
    */

    $logoUrl = !empty($s->logo)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($s->logo)
        : asset('storefront/assets/images/logo/logo.png');

    $ogImage = !empty($s->banner_one)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($s->banner_one)
        : $logoUrl;

    /*
    |--------------------------------------------------------------------------
    | Cuisine and SEO keywords
    |--------------------------------------------------------------------------
    | Only keep food and services your menu really offers: delete any line
    | for a dish you don't sell.
    */

    $servesCuisine = [
        'Steakhouse',
        'Grill',
        'Burgers',
        'Desi',
        'Italian',
    ];

    $seoKeywords = [

        // Brand and Nottingham
        "Jpingo's Flame Grill",
        "Jpingo's Flame Grill Nottingham",
        'Jpingos Flame Grill',
        'Jpingos Nottingham',
        'steakhouse Nottingham',
        'steak restaurant Nottingham',
        'grill restaurant Nottingham',
        'flame grill Nottingham',
        'charcoal grill Nottingham',
        'best steak Nottingham',
        'restaurant Nottingham city centre',
        'restaurant NG1',
        'restaurant Poplar Street Nottingham',

        // Booking and ordering
        'book a table Nottingham',
        'table booking Nottingham restaurant',
        'restaurant reservations Nottingham',
        'dinner reservations Nottingham',
        'group booking restaurant Nottingham',
        'order food online Nottingham',
        'food delivery Nottingham',
        'takeaway Nottingham',
        'food collection Nottingham',
        'grill takeaway Nottingham',
        'steak delivery Nottingham',
        'burger delivery Nottingham',

        // Steaks
        'steak Nottingham',
        'ribeye steak Nottingham',
        'sirloin steak Nottingham',
        'T-bone steak Nottingham',
        'fillet steak Nottingham',
        'steak and chips Nottingham',
        'steak dinner Nottingham',
        'halal steak Nottingham',
        'halal steakhouse Nottingham',

        // Grills and desi
        'mixed grill Nottingham',
        'halal grill Nottingham',
        'halal restaurant Nottingham',
        'halal food Nottingham',
        'grilled chicken Nottingham',
        'peri peri chicken Nottingham',
        'lamb chops Nottingham',
        'chicken wings Nottingham',
        'seekh kebab Nottingham',
        'chicken tikka Nottingham',
        'BBQ Nottingham',
        'desi food Nottingham',
        'desi restaurant Nottingham',
        'Pakistani food Nottingham',
        'karahi Nottingham',

        // Burgers
        'gourmet burgers Nottingham',
        'burger restaurant Nottingham',
        'best burgers Nottingham',
        'halal burgers Nottingham',
        'chicken burger Nottingham',
        'beef burger Nottingham',
        'smash burger Nottingham',
        'burger and fries Nottingham',

        // Italian
        'Italian food Nottingham',
        'pasta Nottingham',
        'pizza Nottingham',
        'lasagne Nottingham',
        'creamy pasta Nottingham',

        // Desserts
        'desserts Nottingham',
        'dessert restaurant Nottingham',
        'cheesecake Nottingham',
        'waffles Nottingham',
        'milkshakes Nottingham',

        // Occasions and catering
        'family restaurant Nottingham',
        'birthday dinner Nottingham',
        'date night restaurant Nottingham',
        'catering Nottingham',
        'party catering Nottingham',
        'event catering Nottingham',
        'office catering Nottingham',

        // Local search
        'restaurant Lace Market Nottingham',
        'restaurant Hockley Nottingham',
        'restaurant Sneinton',
        'restaurant Lenton',
        'restaurant West Bridgford',
        'restaurant Beeston',
        'takeaway NG1',
        'takeaway NG2',
        'takeaway NG3',
        'takeaway NG5',
        'takeaway NG7',
    ];

    /*
    |--------------------------------------------------------------------------
    | Social media hashtags
    |--------------------------------------------------------------------------
    | For social media captions, not Google ranking metadata.
    */

    $hashtags = [
        '#JpingosFlameGrill',
        '#FlameGrill',
        '#NottinghamFood',
        '#NottinghamFoodies',
        '#NottinghamRestaurant',
        '#NottinghamSteakhouse',
        '#SteakLovers',
        '#SteakNight',
        '#GrillMaster',
        '#CharcoalGrill',
        '#MixedGrill',
        '#GourmetBurger',
        '#BurgerLovers',
        '#HalalFoodNottingham',
        '#DesiFood',
        '#ItalianFood',
        '#PastaLovers',
        '#DessertLovers',
        '#BookATable',
        '#NottinghamTakeaway',
        '#NottinghamDelivery',
        '#EatLocalNottingham',
    ];

    /*
    |--------------------------------------------------------------------------
    | Opening hours (from Settings > opening_hours)
    |--------------------------------------------------------------------------
    */

    $hours = [];

    foreach (($s->opening_hours ?? []) as $day => $h) {

        if (
            empty($h['closed']) &&
            !empty($h['open']) &&
            !empty($h['close'])
        ) {
            $hours[] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => 'https://schema.org/' . ucfirst(strtolower($day)),
                'opens' => $h['open'],
                'closes' => $h['close'],
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Social profiles
    |--------------------------------------------------------------------------
    */

    $sameAs = array_values(array_filter([
        $s->instagram ?? null,
        $s->facebook ?? null,
    ]));

    /*
    |--------------------------------------------------------------------------
    | Actions: order online + book a table
    |--------------------------------------------------------------------------
    */

    $actions = [[
        '@type' => 'OrderAction',
        'target' => [
            '@type' => 'EntryPoint',
            'urlTemplate' => $menuUrl,
            'actionPlatform' => [
                'https://schema.org/DesktopWebPlatform',
                'https://schema.org/MobileWebPlatform',
            ],
        ],
        'deliveryMethod' => [
            'http://purl.org/goodrelations/v1#DeliveryModePickUp',
            'http://purl.org/goodrelations/v1#DeliveryModeOwnFleet',
        ],
    ]];

    if ($bookingUrl) {
        $actions[] = [
            '@type' => 'ReserveAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => $bookingUrl,
                'inLanguage' => 'en-GB',
                'actionPlatform' => [
                    'https://schema.org/DesktopWebPlatform',
                    'https://schema.org/MobileWebPlatform',
                ],
            ],
            'result' => [
                '@type' => 'FoodEstablishmentReservation',
                'name' => 'Book a table at ' . $brand,
            ],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Restaurant structured data
    |--------------------------------------------------------------------------
    */

    $schema = array_filter([

        '@context' => 'https://schema.org',

        '@type' => 'Restaurant',

        '@id' => $homeUrl . '#restaurant',

        'name' => $brand,

        'alternateName' => ['Jpingos Flame Grill', 'Jpingos'],

        'description' => $defaultDesc,

        'url' => $homeUrl,

        'image' => [$ogImage],

        'logo' => $logoUrl,

        'telephone' => $s->phone ?? '0115 933 8412',

        'email' => $s->email ?? null,

        'servesCuisine' => $servesCuisine,

        'keywords' => implode(', ', $seoKeywords),

        'priceRange' => '££',

        'hasMenu' => $menuUrl,

        'acceptsReservations' => $bookingUrl ?: false,

        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $s->address ?? '5 Poplar Street',
            'addressLocality' => $city,
            'addressRegion' => 'Nottinghamshire',
            'postalCode' => 'NG1 1GP',
            'addressCountry' => 'GB',
        ],

        'areaServed' => array_map(
            fn ($area) => [
                '@type' => 'Place',
                'name' => $area . ', Nottingham',
            ],
            array_merge([$city], $deliveryAreas)
        ),

        'openingHoursSpecification' => $hours ?: null,

        'sameAs' => $sameAs ?: null,

        'potentialAction' => $actions,

    ], fn ($value) => $value !== null && $value !== '');

    /*
    |--------------------------------------------------------------------------
    | FAQ structured data
    |--------------------------------------------------------------------------
    | Make sure these FAQs and answers are also visible on the actual page.
    */

    $faqs = [

        [
            'q' => "Where is Jpingo's Flame Grill in Nottingham?",
            'a' => "Jpingo's Flame Grill is at 5 Poplar Street, Nottingham NG1 1GP. You can find our opening hours and contact details on our website.",
        ],

        [
            'q' => "What food does Jpingo's Flame Grill serve?",
            'a' => "We are a steakhouse and grill serving flame-grilled steaks and grills, gourmet burgers, desi dishes, Italian dishes and desserts. See our online menu for everything currently available.",
        ],

        [
            'q' => "Can I book a table at Jpingo's Flame Grill?",
            'a' => "Yes. You can book a table online in a few steps by choosing your party size, date and time. You will receive a confirmation email with a booking reference.",
        ],

        [
            'q' => 'Can I change or cancel my table booking?',
            'a' => 'Yes. Use the track link in your confirmation email, or enter your booking reference and email on our Track Reservation page, to change or cancel your booking online. Changes close shortly before your booking time, so please call us if it is very close.',
        ],

        [
            'q' => 'Can I order food online in Nottingham?',
            'a' => "Yes. Visit the Jpingo's Flame Grill online menu to order for delivery or collection.",
        ],

        [
            'q' => "Does Jpingo's Flame Grill offer food delivery?",
            'a' => 'Check your postcode during online checkout to see whether delivery is available in your area.',
        ],

        [
            'q' => "Does Jpingo's Flame Grill offer takeaway and collection?",
            'a' => 'Please check the online menu or contact us for current takeaway and collection availability.',
        ],

        [
            'q' => "Does Jpingo's Flame Grill do catering?",
            'a' => 'Yes, we offer catering. Please contact us with your date, number of guests and requirements.',
        ],

    ];

    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',

        'mainEntity' => array_map(
            fn ($f) => [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $f['a'],
                ],
            ],
            $faqs
        ),
    ];

@endphp

{{-- ============================================================
     BASIC SEO
============================================================ --}}

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1">

<title>{{ $metaTitle }}</title>

<meta name="description" content="{{ $metaDesc }}">

<meta name="keywords" content="{{ implode(', ', $seoKeywords) }}">

<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">

<link rel="canonical" href="{{ $canonical }}">

<link rel="alternate" hreflang="en-gb" href="{{ $canonical }}">

<link rel="alternate" hreflang="x-default" href="{{ $canonical }}">

<meta name="theme-color" content="#A78360">

{{-- ============================================================
     LOCAL SEO
============================================================ --}}

<meta name="geo.region" content="GB-NGM">

<meta name="geo.placename" content="Nottingham">

{{-- ============================================================
     OPEN GRAPH
============================================================ --}}

<meta property="og:type" content="website">

<meta property="og:site_name" content="{{ $brand }}">

<meta property="og:locale" content="en_GB">

<meta property="og:title" content="{{ $metaTitle }}">

<meta property="og:description" content="{{ $metaDesc }}">

<meta property="og:url" content="{{ $canonical }}">

<meta property="og:image" content="{{ $ogImage }}">

<meta property="og:image:alt" content="{{ $brand }} - steakhouse and grill in {{ $city }}">

{{-- ============================================================
     TWITTER / X
============================================================ --}}

<meta name="twitter:card" content="summary_large_image">

<meta name="twitter:title" content="{{ $metaTitle }}">

<meta name="twitter:description" content="{{ $metaDesc }}">

<meta name="twitter:image" content="{{ $ogImage }}">

{{-- ============================================================
     RESTAURANT SCHEMA
============================================================ --}}

<script type="application/ld+json">
{!! json_encode(
    $schema,
    JSON_UNESCAPED_SLASHES |
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_PRETTY_PRINT
) !!}
</script>

{{-- ============================================================
     FAQ SCHEMA
============================================================ --}}

<script type="application/ld+json">
{!! json_encode(
    $faqSchema,
    JSON_UNESCAPED_SLASHES |
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_PRETTY_PRINT
) !!}
</script>