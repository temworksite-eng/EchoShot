<?php
// Copy this file to config.local.php. Keep the copy on your laptop.
return [
    'url' => 'http://localhost/echoshot-booking-system',
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'echoshot_local',
    'db_user' => 'root',
    'db_password' => '',
    'google_client_id' => '',
    'google_client_secret' => '',
    'facebook_app_id' => '',
    'facebook_app_secret' => '',
    'facebook_graph_version' => 'v23.0',
    // Provisional booking policy carried forward from the prototype.
    // Confirm with the owner before publishing; buffers are minutes.
    'booking_open_minute' => 540,
    'booking_close_minute' => 1320,
    'booking_min_hours' => 1,
    'booking_max_hours' => 5,
    'booking_setup_buffer_minutes' => 0,
    'booking_teardown_buffer_minutes' => 0,
    'booking_blocking_statuses' => ['pending', 'confirmed'],
    'published_package_ids' => ['custom'],
    // Optional prototype prices in pesos, shown only on a loopback preview.
    'local_draft_event_prices' => [],
    // Local email/password access is independent of optional OAuth configuration.
    'local_auth_enabled' => true,
    'auth_rate_window_seconds' => 900,
    'auth_rate_ip_attempts' => 60,
    'auth_rate_email_attempts' => 20,
    'auth_rate_pair_attempts' => 10,
];
