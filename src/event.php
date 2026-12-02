<?php

declare(strict_types=1);

function make_event(): array
{
    $prizes = ['10% discount code', 'Free coffee', 'Free delivery'];
    $won = random_int(0, 1) === 1;

    return [
        'event_id' => 'evt_' . bin2hex(random_bytes(8)),
        'event_type' => 'game.completed',
        'occurred_at' => gmdate('Y-m-d\TH:i:s\Z'),
        'game' => [
            'id' => 'game_' . random_int(1, 100),
            'name' => 'Winter Spin the Wheel',
        ],
        'player' => [
            'id' => 'usr_' . bin2hex(random_bytes(4)),
            'opted_in' => random_int(0, 1) === 1,
        ],
        'result' => [
            'score' => random_int(1, 100),
            'won' => $won,
            'prize' => $won ? $prizes[array_rand($prizes)] : null,
        ],
    ];
}
