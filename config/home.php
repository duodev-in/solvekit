<?php

/*
|--------------------------------------------------------------------------
| Landing page
|--------------------------------------------------------------------------
|
| Presentation for the home page. Counts, titles and URLs are never typed
| here: they come from the calculator configs through CalculatorCatalog.
|
*/

return [

    /*
    | One entry per calculator section (keys of CalculatorCatalog::SECTIONS):
    | a one-line description, a 24 × 24 outline icon path and the icon colour.
    | Colour classes are written out in full so Tailwind keeps them
    | (this file is listed as a source in resources/css/app.css).
    */
    'sections' => [
        'conversion' => ['description' => 'Length, weight, volume, pressure, data, time and number systems.', 'tint' => 'text-blue-600', 'icon' => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4'],
        'biology' => ['description' => 'Gardening, trees, laboratory, genetics, animal and livestock calculators.', 'tint' => 'text-lime-600', 'icon' => 'M5 21c.5-8.5 6-14.5 15-16-.5 9-6.5 14.5-15 16zm0 0l7-7'],
        'chemistry' => ['description' => 'Stoichiometry, solutions, reactions, thermodynamics and physical chemistry.', 'tint' => 'text-cyan-600', 'icon' => 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z'],
        'construction' => ['description' => 'Concrete, lumber, roofing, stairs, tanks, fasteners and electrical calculators.', 'tint' => 'text-orange-600', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
        'ecology' => ['description' => 'Carbon footprint, renewable energy and sustainable living calculators.', 'tint' => 'text-emerald-600', 'icon' => 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        'everyday' => ['description' => 'Dates and times, transport, clothing, the home, work, school and leisure.', 'tint' => 'text-amber-600', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'finance' => ['description' => 'Loans, mortgages, savings, investing, retirement, tax and business planning.', 'tint' => 'text-green-600', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        'food' => ['description' => 'Cups to grams, recipe and baking maths, drinks, party planning and food safety.', 'tint' => 'text-rose-600', 'icon' => 'M21 15.546c-.523 0-1.046.151-1.5.454a2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.704 2.704 0 01-3 0 2.704 2.704 0 00-3 0 2.704 2.704 0 01-3 0 2.701 2.701 0 00-1.5-.454M9 6v2m3-2v2m3-2v2M9 3h.01M12 3h.01M15 3h.01M21 21v-7a2 2 0 00-2-2H5a2 2 0 00-2 2v7h18zm-3-9v-2a2 2 0 00-2-2H8a2 2 0 00-2 2v2h12z'],
        'health' => ['description' => 'Body measurements, nutrition, pregnancy, sleep and published clinical scores.', 'tint' => 'text-red-600', 'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z'],
        'math' => ['description' => 'Percentages, fractions, algebra, geometry, trigonometry, matrices and more.', 'tint' => 'text-purple-600', 'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
        'physics' => ['description' => 'Motion, energy, waves, light, electricity, fluids, heat and quantum physics.', 'tint' => 'text-indigo-600', 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
        'sports' => ['description' => 'Cricket, baseball, running, cycling, swimming, strength and scoring.', 'tint' => 'text-sky-600', 'icon' => 'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9'],
        'statistics' => ['description' => 'Probability, distributions, hypothesis tests, p-values and regression.', 'tint' => 'text-violet-600', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        'technology' => ['description' => 'Encoders and hashes, electronics, networking, photography, video and music.', 'tint' => 'text-slate-600', 'icon' => 'M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z'],
        'other' => ['description' => 'Education, video games, logistics, holidays, earth and weather, and more.', 'tint' => 'text-teal-600', 'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
    ],

    /*
    | "Start here" tools, by route name. These are editorial picks of widely used calculators,
    | not a popularity ranking: the site has no usage statistics. Edit freely; route names that
    | are not registered are skipped, and a test checks every name listed here.
    */
    'featured' => [
        ['title' => 'Money', 'tools' => [
            'finance.mortgage-and-real-estate.mortgage-calculator',
            'finance.debt-management.loan-calculator',
            'finance.general-investment.compound-interest-calculator',
            'finance.indian-finance.emi-calculator-equated-monthly-installment',
        ]],
        ['title' => 'Health', 'tools' => [
            'health.bmi.bmi-calculator-body-mass-index',
            'health.dietary.calorie-calculator',
            'health.gynecology-and-pregnancy.due-date-calculator',
            'everyday.time-and-date.sleep-calculator',
        ]],
        ['title' => 'Math and statistics', 'tools' => [
            'math.percentages.percentage-calculator',
            'math.fractions.fraction-calculator',
            'math.arithmetic.average-calculator',
            'statistics.descriptive-statistics.standard-deviation-calculator',
        ]],
        ['title' => 'Everyday', 'tools' => [
            'everyday.time-and-date.age-calculator',
            'everyday.time-and-date.date-calculator',
            'finance.tax-and-salary.tip-calculator',
            'other.education.gpa-calculator',
        ]],
        ['title' => 'Conversions', 'tools' => [
            'conversion.length-and-area-conversions.length',
            'conversion.volume-and-weight-conversions.weight-converter',
            'conversion.utility-and-general-conversion-tools.temperature-conversion',
            'conversion.data-and-technical-conversion-tools.byte-conversion-calculator',
        ]],
        ['title' => 'Build and make', 'tools' => [
            'construction.cement-and-concrete.concrete-calculator',
            'construction.home-and-garden.paint-calculator',
            'construction.construction-converters.square-footage-calculator',
            'technology.internet-and-network.ip-subnet-calculator',
        ]],
    ],

    /*
    | Example searches shown as chips under the hero search box.
    */
    'search_examples' => ['BMI', 'mortgage', 'percentage', 'concrete', 'subnet', 'standard deviation'],

    /*
    | Quantities offered by the converter in the hero. Units and factors come from
    | config/units.php (`table`); `route` is the full tool the card links to.
    */
    'converter' => [
        ['table' => 'length', 'label' => 'Length', 'value' => 12, 'from' => 'ft', 'to' => 'm', 'route' => 'conversion.length-and-area-conversions.length'],
        ['table' => 'mass', 'label' => 'Weight', 'value' => 150, 'from' => 'lb', 'to' => 'kg', 'route' => 'conversion.volume-and-weight-conversions.weight-converter'],
        ['table' => 'temperature', 'label' => 'Temperature', 'value' => 72, 'from' => 'f', 'to' => 'c', 'route' => 'conversion.utility-and-general-conversion-tools.temperature-conversion'],
        ['table' => 'volume', 'label' => 'Volume', 'value' => 2, 'from' => 'cup_us', 'to' => 'ml', 'route' => 'conversion.volume-and-weight-conversions.volume'],
        ['table' => 'speed', 'label' => 'Speed', 'value' => 60, 'from' => 'mph', 'to' => 'kmh', 'route' => 'conversion.speed-and-motion-conversion-tools.speed-conversion'],
        ['table' => 'data', 'label' => 'Data', 'value' => 512, 'from' => 'mb', 'to' => 'gb', 'route' => 'conversion.data-and-technical-conversion-tools.byte-conversion-calculator'],
    ],

    /*
    | Legal pages hosted on legal.duodev.in. A link is shown in the footer only when its URL is set,
    | so nothing points at a page before it is published there.
    */
    'legal' => [
        'Privacy Policy' => env('LEGAL_PRIVACY_URL'),
        'Terms of Service' => env('LEGAL_TERMS_URL'),
        'Cookies Policy' => env('LEGAL_COOKIES_URL'),
        'Disclaimer' => env('LEGAL_DISCLAIMER_URL'),
    ],

];
