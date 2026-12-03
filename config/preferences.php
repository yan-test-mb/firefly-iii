<?php

// Copyright (c) 2026 Cass
declare(strict_types=1);




return [
    'slack_webhook_url' => [
        'rules'     => ['nullable', 'max:255', 'is_valid_slack_or_discord_url'],
        'encrypted' => true,
    ],
];
