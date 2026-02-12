<?php

declare(strict_types=1);

namespace App\Llm\Tools\Activities;

use Shanginn\Openai\ChatCompletion\CompletionRequest\JsonSchema\JsonSchemaInterface;

interface ActivityToolInterface
{
    public function execute(JsonSchemaInterface $input): ?string;
}