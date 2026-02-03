<?php

declare(strict_types=1);

return [
    'default' => [
        'workflows' => [
            \App\RouterWorkflow\RouterWorkflow::class,

        ],
        'activities' => [
            \App\RouterWorkflow\RouterActivity::class,
        ],
    ],
];