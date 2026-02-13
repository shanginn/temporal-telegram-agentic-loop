<?php

declare(strict_types=1);

namespace App\RouterWorkflow;

use App\Activity\LlmActivity;
use App\Activity\TelegramActivity;
use App\Llm\Tools\Activities\FetchUrlSchema;
use App\Llm\Tools\Activities\FetchUrlToolActivity;
use App\Llm\Tools\Activities\LoadSkillSchema;
use App\Llm\Tools\Activities\LoadSkillToolActivity;
use App\Llm\Tools\Activities\SaveImageSchema;
use App\Llm\Tools\Activities\SaveImageToolActivity;
use App\Telegram\Update;
use Carbon\CarbonInterval;
use Generator;
use Phenogram\Bindings\Serializer;
use Phenogram\Bindings\Types\Interfaces\UpdateInterface;
use Shanginn\Openai\ChatCompletion\CompletionResponse;
use Shanginn\Openai\ChatCompletion\ErrorResponse;
use Shanginn\Openai\ChatCompletion\Message\Assistant\KnownFunctionCall;
use Shanginn\Openai\ChatCompletion\Message\Assistant\UnknownFunctionCall;
use Shanginn\Openai\ChatCompletion\Message\ToolMessage;
use Shanginn\Openai\ChatCompletion\Message\UserMessage;
use Temporal\Activity\ActivityOptions;
use Temporal\Activity\ActivityOptionsInterface;
use Temporal\Common\RetryOptions;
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

    private MessageQueue $updatesQueue;
    private ActivityProxy|LlmActivity $llmService;
    /**
     * @var \class-string[]
     */
    private array $tools;

    private array $history = [];
    private Serializer $telegramSerializer;
    private ActivityProxy|TelegramActivity $botActivity;
    private RouterWorkflowInput $input;

    public function __construct()
    {
        $this->service = RouterActivity::getDefinition();
        $this->llmService = LlmActivity::getDefinition();
        $this->tools = [
            LoadSkillSchema::class => LoadSkillToolActivity::class,
            FetchUrlSchema::class => FetchUrlToolActivity::class,
            SaveImageSchema::class => SaveImageToolActivity::class,
        ];

        $this->telegramSerializer = new Serializer();
        $this->botActivity = TelegramActivity::getDefinition();
        $this->updatesQueue = new MessageQueue();
    }

    #[WorkflowMethod]
    #[ReturnType(Type::TYPE_STRING)]
    public function create(RouterWorkflowInput $input): Generator
    {
        $this->input = $input;

        do {
            yield Workflow::await(fn () => $this->updatesQueue->has());

            $updates = [];
            while ($update = $updates[] = $this->updatesQueue->shift()) {
                assert($update instanceof Update);
            }

            /** @var ErrorResponse|CompletionResponse $res */
            $res = yield $this->service->processUpdate($updates, $this->history);

            if ($res instanceof ErrorResponse) {
                $errorMessage = $res->message ?? 'Неизвестная ошибка.';
                yield $this->sendMessage(
                    "Произошла ошибка при обработке вашего запроса: " . $errorMessage,
                );
                continue;
            }

            dump($res);

            $this->history[] = new UserMessage(content: json_encode($this->telegramSerializer->serialize([$update])[0]));
            if (count($res->choices) === 0) {
                continue;
            }

            $choice = array_shift($res->choices);
            if ($choice === null) {
                continue;
            }

            $message = $choice->message;
            $this->history[] = $message;

            if ($message->content !== null && trim($message->content) !== '') {
                yield $this->sendMessage($message->content);
            }

            $toolCalls = $message->toolCalls;
            dump($toolCalls);

            foreach ($toolCalls ?? [] as $toolCall) {
                if (!is_a($toolCall, KnownFunctionCall::class, true)) {
                    yield $this->sendMessage(
                        "Я не могу выполнить запрошенное действие, так как не знаю такую функцию: " . (is_string($toolCall) ? $toolCall : var_export($toolCall, true))
                    );
                    continue;
                }

                $toolName = $toolCall->tool;
                $arguments = $toolCall->arguments;

                $toolExecutor = $this->tools[$toolName] ?? null;

                dump($toolName, $toolExecutor, $arguments);
                if ($toolExecutor === null) {
                    continue;
                }

                Workflow::async(function () use ($toolName, $toolExecutor, $arguments, $toolCall) {
                    yield $this->sendMessage("Выполняю действие: " . $toolName);

                    // Get short class name (basename) for activity lookup
                    $shortClassName = substr($toolExecutor, strrpos($toolExecutor, '\\') + 1);

                    $toolExecutionResult = yield $this->executeTool(
                        toolName: $shortClassName,
                        arguments: $arguments,
                    );

                    $resultString = is_string($toolExecutionResult) ? $toolExecutionResult : (is_null($toolExecutionResult) ? 'null' : var_export($toolExecutionResult, true));
                    yield $this->sendMessage("Действие выполнено. Результат: " . $resultString);

                    $this->history[] = new ToolMessage(
                        content: $resultString,
                        toolCallId: $toolCall->id,
                    );
                });
            }
        } while (true);
    }

    public function executeTool(string $toolName, object $arguments): Generator
    {
        return yield Workflow::executeActivity(
            $toolName . '.execute',
            [$arguments],
            options: ActivityOptions::new()
                ->withStartToCloseTimeout(CarbonInterval::minute())
                ->withRetryOptions(
                    RetryOptions::new()->withNonRetryableExceptions([])
                )
        );
    }

    public function sendMessage(string $message): Generator
    {
        return yield $this->botActivity->sendMessage(
            chatId: $this->input->chatId,
            text: $message,
            messageThreadId: $this->input->messageThreadId,
        );
    }

    #[Workflow\SignalMethod]
    public function addUpdate($update): void
    {
        $this->updatesQueue->push($update);
    }

    #[Workflow\QueryMethod]
    public function getUpdatesQueue(): array
    {
        return $this->updatesQueue->all();
    }
}