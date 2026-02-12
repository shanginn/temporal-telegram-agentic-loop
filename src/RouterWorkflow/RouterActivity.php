<?php

declare(strict_types=1);

namespace App\RouterWorkflow;

use App\Telegram\Update;
use Carbon\CarbonInterval;
use Phenogram\Bindings\Types\Interfaces\UpdateInterface;
use Shanginn\Openai\ChatCompletion\CompletionResponse;
use Shanginn\Openai\ChatCompletion\ErrorResponse;
use Temporal\Activity\ActivityInterface;
use Temporal\Activity\ActivityMethod;
use Temporal\Activity\ActivityOptions;
use Temporal\Common\RetryOptions;
use Temporal\Internal\Workflow\ActivityProxy;
use Temporal\Workflow;

#[ActivityInterface(prefix: 'Router.')]
class RouterActivity
{
    public function __construct(
        private RouterAgent $routerAgent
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

    #[ActivityMethod]
    public function say(
        string $string,
    ): string {
        echo $string;

        return $string;
    }

    /**
     * @param array<Update> $updates
     * @param array $history
     * @return ErrorResponse|CompletionResponse
     */
    #[ActivityMethod]
    public function processUpdate(array $updates, array $history): ErrorResponse|CompletionResponse
    {
        $res = $this->routerAgent->processUpdates($updates, $history);
        dump($res);

        return $res;
    }
}