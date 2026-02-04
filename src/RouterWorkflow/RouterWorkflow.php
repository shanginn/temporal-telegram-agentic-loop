<?php

declare(strict_types=1);

namespace App\RouterWorkflow;

use App\Activity\LlmActivity;
use Carbon\CarbonInterval;
use Generator;
use Phenogram\Bindings\Types\Interfaces\UpdateInterface;
use Shanginn\Openai\ChatCompletion\Message\UserMessage;
use Temporal\Activity\ActivityOptions;
use Temporal\DataConverter\Type;
use Temporal\Internal\Workflow\ActivityProxy;
use Temporal\Workflow;
use Temporal\Workflow\ReturnType;
use Temporal\Workflow\WorkflowInterface;
use Temporal\Workflow\WorkflowMethod;

#[WorkflowInterface]
class RouterWorkflow
{
    /**
     * @var RouterActivity
     */
    private $service;

    private array $updatesQueue = [];
    private ActivityProxy|LlmActivity $llmService;

    public function __construct()
    {
        $this->service = RouterActivity::getDefinition();
        $this->llmService = LlmActivity::getDefinition();
    }

    #[WorkflowMethod]
    #[ReturnType(Type::TYPE_STRING)]
    public function create(RouterWorkflowInput $input): Generator
    {
        do {
            yield Workflow::await(fn () => count($this->updatesQueue) > 0);

            $update = array_shift($this->updatesQueue);
//            assert($update instanceof UpdateInterface);

//            $this->service->processUpdate($update);
            $res = yield $this->llmService->completion(
                [
                    new UserMessage('привет как дела?'),
                ],
                system: 'васап',
            );

            dump($res);
        } while (true);
    }

    #[Workflow\SignalMethod]
    public function addUpdate($update): void
    {
        $this->updatesQueue[] = $update;
    }

    #[Workflow\QueryMethod]
    public function getUpdatesQueue(): array
    {
        return $this->updatesQueue;
    }
}