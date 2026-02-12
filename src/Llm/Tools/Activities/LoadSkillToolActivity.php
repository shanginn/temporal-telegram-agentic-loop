<?php

declare(strict_types=1);

namespace App\Llm\Tools\Activities;

use Carbon\CarbonInterval;
use Temporal\Activity\ActivityInterface;
use Temporal\Activity\ActivityOptions;
use Temporal\Activity\LocalActivityInterface;
use Temporal\Common\RetryOptions;
use Temporal\Internal\Workflow\ActivityProxy;
use Temporal\Workflow;

#[LocalActivityInterface(prefix: 'LoadSkillToolActivity.')]
class LoadSkillToolActivity
{
    public function __construct(
        public array $skills = []
    )
    {
    }

    public static function getDefinition(): ActivityProxy|self
    {
        return Workflow::newActivityStub(
            self::class,
            ActivityOptions::new()
                ->withStartToCloseTimeout(CarbonInterval::minute())
                ->withRetryOptions(
                    RetryOptions::new()->withNonRetryableExceptions([])
                )
        );
    }

    public function execute(LoadSkillSchema $schema): ?string
    {
        return $this->skills[$schema->skillName] ?? null;
    }
}