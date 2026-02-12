<?php

declare(strict_types=1);

namespace App\Llm\Tools\Activities;

use Phenogram\Bindings\Types\Interfaces\UpdateInterface;
use Shanginn\Openai\ChatCompletion\CompletionRequest\JsonSchema\AbstractJsonSchema;
use Shanginn\Openai\ChatCompletion\CompletionRequest\JsonSchema\OpenaiSchema;
use Shanginn\Openai\ChatCompletion\Tool\AbstractTool;
use Shanginn\Openai\ChatCompletion\Tool\OpenaiToolSchema;
use Spiral\JsonSchemaGenerator\Attribute\Field;

#[OpenaiToolSchema(
    name: 'save_image',
    description: 'Save an image to the image repository and provide the image URL',
)]
class SaveImageSchema extends AbstractTool
{
    public function __construct(
        #[Field(
            title: 'file_id',
            description: 'The Telegram file ID of the image to be saved'
        )]
        public readonly string $fileId,
    )
    {
    }

}