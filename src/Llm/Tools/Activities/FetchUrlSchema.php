<?php

declare(strict_types=1);

namespace App\Llm\Tools\Activities;

use Shanginn\Openai\ChatCompletion\CompletionRequest\JsonSchema\AbstractJsonSchema;
use Shanginn\Openai\ChatCompletion\CompletionRequest\JsonSchema\OpenaiSchema;
use Shanginn\Openai\ChatCompletion\Tool\AbstractTool;
use Shanginn\Openai\ChatCompletion\Tool\OpenaiToolSchema;
use Spiral\JsonSchemaGenerator\Attribute\Field;

#[OpenaiToolSchema(
    name: 'fetch_url',
    description: 'Fetch the content from a given URL and return it as html',
)]
class FetchUrlSchema extends AbstractTool
{
    public function __construct(
        #[Field(
            title: 'url',
            description: 'The URL to fetch the content from'
        )]
        public string $url,
    ) {}

}