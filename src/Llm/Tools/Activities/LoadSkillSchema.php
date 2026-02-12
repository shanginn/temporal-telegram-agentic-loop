<?php

declare(strict_types=1);

namespace App\Llm\Tools\Activities;

use Shanginn\Openai\ChatCompletion\CompletionRequest\JsonSchema\AbstractJsonSchema;
use Shanginn\Openai\ChatCompletion\CompletionRequest\JsonSchema\OpenaiSchema;
use Shanginn\Openai\ChatCompletion\Tool\AbstractTool;
use Shanginn\Openai\ChatCompletion\Tool\OpenaiToolSchema;
use Spiral\JsonSchemaGenerator\Attribute\Field;

#[OpenaiToolSchema(
    name: 'load_skill',
    description: 'Load the skill into working memory',
)]
class LoadSkillSchema extends AbstractTool
{
    public function __construct(
        #[Field(
            title: 'skill_name',
            description: 'The name of the skill to load'
        )]
        public string $skillName
    ) {}
}