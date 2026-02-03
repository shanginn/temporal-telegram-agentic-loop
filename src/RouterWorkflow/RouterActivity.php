<?php

declare(strict_types=1);

namespace App\RouterWorkflow;

use App\Telegram\Update;
use Carbon\CarbonInterval;
use Phenogram\Bindings\Types\Interfaces\UpdateInterface;
use Temporal\Activity\ActivityInterface;
use Temporal\Activity\ActivityMethod;
use Temporal\Activity\ActivityOptions;
use Temporal\Common\RetryOptions;
use Temporal\Internal\Workflow\ActivityProxy;
use Temporal\Workflow;

#[ActivityInterface(prefix: 'Router.')]
class RouterActivity
{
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

    #[ActivityMethod]
    public function say(
        string $string,
    ): string {
        echo $string;

        return $string;
    }

    public function processUpdate(Update $update): string
    {
        $updateString = var_export($update, true);

        echo $updateString;

        return $updateString;
    }
}