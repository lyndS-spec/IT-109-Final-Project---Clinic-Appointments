<?php

return [
    // Shown in the Calendar event location and in emails. Edit freely.
    'name' => env('CLINIC_NAME', 'Clinic Appointments'),
    'address' => env('CLINIC_ADDRESS', ''),

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        // Must match EXACTLY what you register in Google Cloud.
        'redirect_uri' => env('GOOGLE_REDIRECT_URI', 'http://127.0.0.1:8000/admin/google/callback'),
        'calendar_id' => env('GOOGLE_CALENDAR_ID', 'primary'),
    ],
];
