<?php

declare(strict_types=1);

namespace App\RouterWorkflow;

class RouterWorkflowInput
{
    public function __construct(
        public int $chatId,
        public ?int $messageThreadId = null,
    ) {}
}
