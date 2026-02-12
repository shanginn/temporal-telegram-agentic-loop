<?php

declare(strict_types=1);

namespace App\Temporal;

use Shanginn\Openai\ChatCompletion\CompletionRequest\ToolInterface;
use Shanginn\Openai\Openai\OpenaiSerializer;
use Shanginn\Openai\Openai\OpenaiSerializerInterface;
use Temporal\Api\Common\V1\Payload;
use Temporal\DataConverter\EncodingKeys;
use Temporal\DataConverter\PayloadConverterInterface;
use Temporal\DataConverter\Type;

class OpenaiDataConverter implements PayloadConverterInterface
{
    private const string INPUT_TYPE = 'openai.type';
    private const string ENCODING_TYPE = 'openai/json';
    private const string IS_ARRAY = 'openai.is_array';

    /**
     * @var array<class-string<ToolInterface>>
     */
    private array $knownTools = [];

    public function __construct(
        private ?OpenaiSerializerInterface $openaiSerializer = new OpenaiSerializer()
    ) {
    }

    /**
     * Register multiple tool classes at once.
     *
     * @param class-string<ToolInterface> $toolClasses
     */
    public function registerTools(string ...$toolClasses): void
    {
        foreach ($toolClasses as $toolClass) {
            assert(is_subclass_of($toolClass, ToolInterface::class), sprintf(
                'Tool class %s must implement ToolInterface',
                $toolClass
            ));

            $this->knownTools[] = $toolClass;
        }
    }

    /**
     * Get all registered tool classes.
     *
     * @return array<class-string<ToolInterface>>
     */
    public function getRegisteredTools(): array
    {
        return $this->knownTools;
    }

    public function getEncodingType(): string
    {
        return self::ENCODING_TYPE;
    }

    public function toPayload($value): ?Payload
    {
        // Handle arrays of OpenAI types
        if (is_array($value)) {
            if (empty($value)) {
                return null;
            }

            // Check if all elements are OpenAI types
            $firstElement = reset($value);
            if (!is_object($firstElement)) {
                return null;
            }

            $className = $firstElement::class;
            if (!str_starts_with($className, "Shanginn\\Openai\\")) {
                return null;
            }

            // Verify all elements are of the same OpenAI type
            foreach ($value as $item) {
                if (!is_object($item)) {
                    return null;
                }
                $itemClass = $item::class;
                if (!str_starts_with($itemClass, "Shanginn\\Openai\\")) {
                    return null;
                }
            }

            $metadata = [
                EncodingKeys::METADATA_ENCODING_KEY => $this->getEncodingType(),
                self::INPUT_TYPE => $className,
                self::IS_ARRAY => 'true',
            ];

            // Serialize array to JSON
            $jsonString = $this->openaiSerializer->serialize($value);

            return new Payload()
                ->setMetadata($metadata)
                ->setData($jsonString);
        }

        if (!is_object($value)) {
            return null;
        }

        $className = $value::class;

        // Check if it's an OpenAI type
        if (!str_starts_with($className, "Shanginn\\Openai\\")) {
            return null;
        }

        $metadata = [
            EncodingKeys::METADATA_ENCODING_KEY => $this->getEncodingType(),
            self::INPUT_TYPE => $className,
        ];

        // Serialize to JSON string
        $jsonString = $this->openaiSerializer->serialize($value);

        return new Payload()
            ->setMetadata($metadata)
            ->setData($jsonString);
    }

    public function fromPayload(Payload $payload, Type $type): mixed
    {
        $data = $payload->getData();

        if ($data === 'null' && $type->allowsNull()) {
            return null;
        }

        $metadata = $payload->getMetadata();
        $targetType = $metadata[self::INPUT_TYPE] ?? $type->getName();
        $isArray = ($metadata[self::IS_ARRAY] ?? 'false') === 'true';

        // If this was an array, return it directly (it's already deserialized as array by the serializer)
        if ($isArray) {
            // The serializer returns the array with proper object types
            return $this->openaiSerializer->deserialize($data, 'array', $this->knownTools);
        }

        // Pass known tools to the serializer for proper tool call deserialization
        return $this->openaiSerializer->deserialize($data, $targetType, $this->knownTools);
    }
}
