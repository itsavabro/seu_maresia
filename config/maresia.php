<?php

return [
    'admin_name' => env('ADMIN_NAME', 'Equipe Seu Maresia'),
    'admin_email' => env('ADMIN_EMAIL', 'equipe@seumaresia.com.br'),
    'admin_password' => env('ADMIN_PASSWORD', 'maresia123'),
    'shift_cutoff_hour' => (int) env('SHIFT_CUTOFF_HOUR', 6),
    'pdf_retention_limit' => (int) env('PDF_RETENTION_LIMIT', 30),
    'schedule_secret' => env('CRON_SECRET', env('APP_KEY')),
];
