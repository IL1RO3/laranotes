<?php

return [
    'secret' => env('JWT_SECRET'),
    'ttl' => (int) env('JWT_TTL', 60),
    'vault_ttl' => (int) env('VAULT_TTL', 15),
];
