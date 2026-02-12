<?php

declare(strict_types=1);

namespace App\Llm\Tools\Activities;

use Temporal\Activity\ActivityInterface;

#[ActivityInterface(prefix: 'FetchUrlToolActivity.')]
class FetchUrlToolActivity
{
    public function execute(FetchUrlSchema $schema): ?string
    {
        $context = stream_context_create([
            'http' => [
                'timeout' => 5,
                'header'  => "User-Agent: Mozilla/5.0 (compatible; FetchUrlTool/1.0; +https://example.com/bot)\r\n"
            ]
        ]);

        $content = @file_get_contents($schema->url, false, $context);
        if ($content === false) {
            return null;
        }

        return $content;
    }

}