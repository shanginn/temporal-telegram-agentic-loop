<?php

declare(strict_types=1);

namespace App\Temporal;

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


    public function __construct(
        private ?OpenaiSerializerInterface $openaiSerializer = new OpenaiSerializer()
    )
    {
    }

    public function getEncodingType(): string
    {
        return self::ENCODING_TYPE;
    }

    public function toPayload($value): ?Payload
    {
        if (!is_object($value)) {
            return null;
        }

        $className = $value::class;
        
        // Check if it's an OpenAI type
        if (!str_starts_with($className, 'Shanginn\\Openai\\')) {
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

        return $this->openaiSerializer->deserialize($data, $targetType);
    }
}
