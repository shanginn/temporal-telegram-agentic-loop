<?php

declare(strict_types=1);

namespace App\RouterWorkflow;

use Carbon\CarbonInterval;
use Generator;
use Temporal\Activity\ActivityOptions;
use Temporal\DataConverter\Type;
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

    public function __construct()
    {
        $this->service = RouterActivity::getDefinition();
    }

    #[WorkflowMethod]
    #[ReturnType(Type::TYPE_STRING)]
    public function create(RouterWorkflowInput $input): Generator
    {
        return yield $this->service->say($input->chatId . ' you from RouterWorkflow!');
    }
}