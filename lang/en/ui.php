<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

/*
 * Teks antarmuka berbahasa Inggris.
 *
 * Susunan kuncinya mengikuti lang/id/ui.php. Kunci yang belum ada di sini
 * TIDAK menjadi galat: UiTranslations menimpakan berkas ini di atas
 * berkas Indonesia, sehingga yang tertinggal tampil dalam bahasa
 * Indonesia — bukan sebagai nama kuncinya.
 */

return [

    'format' => [
        'price_on_request' => 'Contact us',
        'seats_full' => 'Fully booked',
        'seats_left' => ':count seats left',
        'seats_available' => ':left of :total seats available',
    ],

    'calendar' => [
        'previous_month' => 'Previous month',
        'next_month' => 'Next month',
        'empty' => 'No schedule in :month.',
    ],

    'common' => [
        'detail' => 'View Details',
        'register' => 'Register',
        'from_price' => 'Starting from',
        'days' => ':count days',
        'online' => 'Online',
        'date' => 'Date',
        'location' => 'Location',
        'certification_body' => 'Certification body',
        'duration' => 'Duration',
        'open_batches' => ':count batches open',
        'scheme_illustration' => 'Illustration of the :name programme',
        'pagination' => 'Pagination',
        'reading_minutes' => ':count min read',
    ],

    'home' => [
        'badge' => 'Competency Test Centre & Training Provider',
        'headline' => 'Advance Your OHS Competency with',
        'headline_accent' => 'KITA',
        'lead' => 'A professional training provider and OHS competency test centre. Practice-based curriculum, taught by field practitioners, ending in a nationally certified competency assessment.',
        'cta_programs' => 'Browse Programmes',
        'cta_schedule' => 'View Schedule',
        'stat_schemes' => 'Certification schemes',
        'stat_fields' => 'Core fields',
        'stat_open_batches' => 'Open batches',
        'card_schemes_value' => ':count Schemes',
        'card_schemes_label' => 'Competency certification',
        'card_audience_label' => 'Individuals and companies',
        'card_recognised_label' => 'Nationally recognised certificate',
        'fields_title' => 'Explore Our',
        'fields_accent' => 'Core Training Fields',
        'fields_subtitle' => 'Three areas of expertise that KITA focuses on, each with nationally recognised certification schemes.',
        'field_caption' => ':count training schemes',
        'why_title' => 'Why Learn with',
        'why_accent' => 'KITA?',
        'why_card_practice_value' => '70% Practice',
        'why_card_practice_label' => 'Based on real field work',
        'why_card_mentor_value' => 'Practitioners',
        'why_card_mentor_label' => 'Experienced instructors',
        'why_card_tuk_value' => 'Official TUK',
        'why_card_tuk_label' => 'Competency test centre',
        'why_card_partner_value' => 'LSP Partner',
        'why_card_partner_label' => 'MoU with certification bodies',
        'advantage_1' => 'Curriculum that is 70% real field practice',
        'advantage_2' => 'Taught directly by experienced practitioners',
        'advantage_3' => 'Official BNSP, Kemnaker, and Migas certification',
        'advantage_4' => 'A fully equipped Competency Test Centre (TUK)',
        'advantage_5' => 'Serving both individuals and in-house corporate clients',
        'cta_corporate' => 'Corporate Training',
        'featured_title' => 'Featured',
        'featured_accent' => 'Programmes',
        'featured_subtitle' => 'The training schemes most participants choose.',
        'featured_all' => 'See All Programmes →',
        'batches_title' => 'Upcoming',
        'batches_accent' => 'Schedule',
        'batches_subtitle' => 'Seats are limited. Registration closes a few days before the start date.',
        'batches_all' => 'All Schedules →',
        'batches_empty_title' => 'No open batches yet',
        'batches_empty_description' => 'Upcoming batch schedules will be announced on this page.',
        'testimonials_title' => 'Alumni',
        'testimonials_accent' => 'Voices',
        'posts_title' => 'Latest',
        'posts_accent' => 'Articles',
        'posts_all' => 'All Articles →',
        'cta_title' => 'Start Building Your Competency Today',
        'cta_lead' => 'Create a free account, pick a schedule, and complete your registration documents online.',
        'cta_register' => 'Create a Free Account →',
    ],

    'faq' => [
        'heading' => 'Frequently Asked Questions',
        'empty_title' => 'No questions listed yet',
        'empty_description' => 'Contact the KITA team with any question about training and certification.',
        'groups' => [
            'umum' => 'General',
            'pendaftaran' => 'Registration',
            'pembayaran' => 'Payment',
            'pelatihan' => 'Running the Training',
            'sertifikat' => 'Certificates',
        ],
    ],

    'page' => [
        'updated_at' => 'Last updated :date',
    ],

    'verify' => [
        'heading' => 'Verify a Certificate',
        'lead' => 'Check the authenticity and validity of a certificate issued by :company.',
        'number_label' => 'Certificate number',
        'submit' => 'Check Certificate',
        'qr_hint' => 'Every KITA certificate carries a QR code. Scanning it opens the verification result directly, with no number to type.',
    ],

    'mentors' => [
        'heading' => 'Instructors & Assessors',
        'lead' => 'Training is taught directly by practitioners with years of experience in the field, including licensed competency assessors.',
        'assessor' => 'Assessor',
        'assessor_title' => 'Licensed competency assessor',
        'empty_title' => 'Instructor profiles are being prepared',
        'empty_description' => 'The list of instructors and assessors will appear on this page shortly.',
    ],

    'search' => [
        'heading' => 'Search',
        'head_title' => 'Search: :keyword',
        'input_label' => 'Search keyword',
        'placeholder' => 'Search training, schedules, classes, seminars, or articles',
        'submit' => 'Search',
        'prompt' => 'Type a keyword to start searching.',
        'empty_title' => 'No results for ":keyword"',
        'empty_description' => 'Try a broader keyword, such as a training field name or a scheme code.',
        'total' => ':count results for',
        'group_schemes' => 'Training Schemes',
        'group_batches' => 'Batch Schedules',
        'group_courses' => 'Online Classes',
        'group_events' => 'Seminars & Events',
        'group_posts' => 'Articles',
    ],

    'about' => [
        'heading' => 'About KITA',
        'lead' => ':company is a professional training provider dedicated to building outstanding talent in Indonesia. We exist to close the gap between education and what industry actually needs. With an adaptive, practice-based curriculum, KITA helps individuals and organisations reach the highest competency standards in their field.',
        'values_title' => 'Core Values',
        'legality_title' => 'Profile & Legal Standing',
        'legality_description' => 'All KITA training and competency assessment is carried out under a formally registered legal entity.',
        'legality' => [
            'name' => 'Institution name',
            'legal_name' => 'Legal entity',
            'operational_status' => 'Operational status',
            'ahu' => 'AHU decree',
            'nib' => 'Business Identification Number (NIB)',
            'npwp' => 'Company tax number (NPWP)',
            'address' => 'Test facility & office address',
        ],
        'personnel_title' => 'Personnel',
        'personnel_description' => 'The management and verification team responsible for running the training and carrying out competency assessment.',
        'core_values' => [
            'kompeten' => 'Putting quality and deep expertise first.',
            'inovatif' => 'Renewing our methods as technology moves.',
            'terpercaya' => 'Keeping every part of the learning process honest.',
            'adaptif' => 'Adapting to what the job market actually needs.',
        ],
        'core_value_titles' => [
            'kompeten' => 'Competent',
            'inovatif' => 'Innovative',
            'terpercaya' => 'Trustworthy',
            'adaptif' => 'Adaptive',
        ],
    ],

    'partners' => [
        'heading' => 'Partners & Collaboration',
        'lead' => 'KITA builds formal partnerships through Memoranda of Understanding with trusted certification and training bodies.',
        'scope_title' => 'Scope of Cooperation',
        'list_title' => 'Our Partners',
        'logo_alt' => ':name logo',
        'mou_since' => 'MoU since :date',
        'empty_title' => 'The partner list is being prepared',
        'empty_description' => 'Information on our LSP and LPK partners will appear on this page shortly.',
        'types' => [
            'lsp' => 'Professional Certification Body',
            'lpk' => 'Vocational Training Institution',
            'corporate' => 'Corporate Partner',
            'instansi' => 'Government Agency',
        ],
        'scopes' => [
            'tuk' => 'Designation of official on-demand and workplace test centres',
            'assessor' => 'Provision of BNSP-licensed competency assessors',
            'quality' => 'Assessment quality control and recommendation for issuing Competency Certificates',
            'facility' => 'Shared use of heavy-equipment practice facilities, OHS simulators, and technical laboratories',
            'preassessment' => 'Running pre-assessment for training participants',
            'equipment' => 'Supply, verification, and maintenance of competency test equipment',
            'remote' => 'Remote Certification (SJJ) / Paperless Assessment System',
        ],
    ],

    'courses' => [
        'heading' => 'Online',
        'heading_accent' => 'Classes',
        'subtitle' => 'OHS material you can study at any time. Lessons marked as preview can be tried without registering.',
        'search_placeholder' => 'Search classes',
        'empty_title' => 'No online classes yet',
        'empty_description' => 'KITA online classes are being prepared. In the meantime, browse our in-person training catalogue.',
        'thumbnail_fallback' => 'Online Class',
        'modules' => ':count modules',
        'minutes' => '±:count minutes',
    ],

    'enums' => [
        /*
         * BNSP, Kemnaker, dan Kementerian ESDM adalah nama lembaga negara
         * Indonesia. Keterangannya ditambahkan, namanya tidak diterjemahkan —
         * itulah nama yang tercetak di sertifikatnya.
         */
        'certification_body' => [
            'bnsp' => 'BNSP (National Certification Agency)',
            'kemnaker' => 'Kemnaker RI (Ministry of Manpower)',
            'migas' => 'Ministry of Energy (Oil & Gas)',
            'internal' => 'KITA Certificate',
        ],
        'delivery_mode' => [
            'offline' => 'In Person',
            'online' => 'Online',
            'hybrid' => 'Hybrid',
        ],
        'batch_status' => [
            'draft' => 'Draft',
            'open' => 'Registration Open',
            'closed' => 'Registration Closed',
            'running' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ],
        'course_level' => [
            'dasar' => 'Beginner',
            'menengah' => 'Intermediate',
            'lanjut' => 'Advanced',
        ],
        'course_access_type' => [
            'enrolled_only' => 'Batch Participants',
            'purchasable' => 'Available to Buy',
            'free' => 'Free',
        ],
        'lesson_type' => [
            'video' => 'Video',
            'text' => 'Text',
            'pdf' => 'PDF',
            'link' => 'Link',
            'live' => 'Live Session',
        ],
        'event_type' => [
            'seminar' => 'Seminar',
            'workshop' => 'Workshop',
            'webinar' => 'Webinar',
            'gathering' => 'Gathering',
        ],
        'event_status' => [
            'draft' => 'Draft',
            'published' => 'Published',
            'closed' => 'Registration Closed',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ],
        'event_registration_status' => [
            'registered' => 'Registered',
            'confirmed' => 'Confirmed',
            'attended' => 'Attended',
            'cancelled' => 'Cancelled',
        ],
        'certificate_type' => [
            'pelatihan' => 'Training Certificate',
            'kompetensi' => 'Competency Certificate',
        ],
        'certificate_status' => [
            'draft' => 'Draft',
            'issued' => 'Issued',
            'revoked' => 'Revoked',
            'expired' => 'Expired',
        ],
        'certificate_issuer' => [
            'kita' => 'KITA',
            'lsp' => 'Partner LSP',
            'kemnaker' => 'Kemnaker RI (Ministry of Manpower)',
            'migas' => 'Ministry of Energy (Oil & Gas)',
        ],
    ],

    'nav' => [
        'home' => 'Home',
        'schemes' => 'Training',
        'batches' => 'Schedule',
        'courses' => 'Online Classes',
        'mentors' => 'Instructors',
        'partners' => 'Partners',
        'blog' => 'Blog',
        'about' => 'About',
        'contact' => 'Contact',
        'corporate' => 'Corporate Training',
        'search' => 'Search the KITA site',
        'dashboard' => 'Dashboard',
        'login' => 'Sign In',
        'register' => 'Register Now',
        'open_menu' => 'Open menu',
        'close_menu' => 'Close menu',
        'follow_us' => 'Follow us:',
        'language' => 'Choose language',
        'faq' => 'FAQ',
        'search_label' => 'Search',
    ],

    'seo' => [
        'schemes' => [
            'title' => 'Training & Certification Programmes',
            'description' => 'Catalogue of certified OHS training and competency assessment schemes, grouped by field.',
        ],
        'batches' => [
            'title' => 'Training Schedule',
            'description' => 'Upcoming OHS training and competency assessment batches, with location, fee, and remaining seats.',
        ],
        'courses' => [
            'title' => 'Online Classes',
            'description' => 'Self-paced OHS online classes, including preview lessons you can try without registering.',
            'preview_suffix' => ':lesson — Preview',
        ],
        'blog' => [
            'title' => 'OHS Blog & Articles',
            'description' => 'Articles, regulations, and practical guides on occupational safety and health.',
        ],
        'faq' => [
            'title' => 'Frequently Asked Questions',
            'description' => 'Answers about registration, payment, how training runs, and certificates.',
        ],
        'about' => [
            'title' => 'About Us',
            'description' => 'Profile, legal standing, and track record of :company as a training provider and OHS competency test centre.',
        ],
        'contact' => [
            'title' => 'Contact',
            'description' => 'Address, phone, WhatsApp, and email of :company.',
        ],
        'partners' => [
            'title' => 'Partners & Collaboration',
            'description' => 'Certification bodies, companies, and institutions working with :company.',
        ],
        'mentors' => [
            'title' => 'Instructors & Assessors',
            'description' => 'Practitioners and competency assessors who teach at :company.',
            'profile_description' => 'Profile of instructor :name at :company.',
        ],
        'corporate' => [
            'title' => 'In-House Corporate Training',
            'description' => 'OHS training at your own site, with schedule and material tailored to your operations.',
        ],
        'search' => [
            'title' => 'Search',
            'title_with_keyword' => 'Search results: :keyword',
            'description' => 'Search KITA training schemes, batch schedules, online classes, seminars, and articles.',
        ],
        'events' => [
            'title' => 'Seminars & Events',
            'archive_title' => 'Seminar & Event Archive',
            'description' => 'OHS seminars, workshops, webinars, and gatherings held by :company.',
        ],
        'ticket' => [
            'title' => 'E-ticket :event',
            'description' => 'E-ticket for :event.',
        ],
    ],

    'footer' => [
        'quick_links' => 'Quick Links',
        'information' => 'Information',
        'about_us' => 'About Us',
        'events' => 'Seminars & Events',
        'mentors' => 'Instructors & Assessors',
        'partners' => 'Partners & Collaboration',
        'verify' => 'Verify Certificate',
        'faq' => 'Frequently Asked Questions',
        'contact_us' => 'Contact Us',
        'contact_blurb' => 'Free consultation on training programmes and competency assessment.',
        'whatsapp' => 'Chat on WhatsApp',
        'whatsapp_aria' => 'Contact us on WhatsApp',
        'rights' => 'All rights reserved.',
        'privacy' => 'Privacy Policy',
        'terms' => 'Terms & Conditions',
        'developed_by' => 'Developed by Jowtech',
    ],

];
