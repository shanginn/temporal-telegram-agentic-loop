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
                'timeout' => 10,
                'header'  => "User-Agent: Mozilla/5.0 (compatible; FetchUrlTool/1.0; +https://example.com/bot)\r\n",
                'follow_location' => true,
                'max_redirects' => 3,
            ]
        ]);

        $content = @file_get_contents($schema->url, false, $context);
        if ($content === false) {
            $error = error_get_last();
            error_log("FetchUrlToolActivity: Failed to fetch URL: {$schema->url}. Error: " . ($error['message'] ?? 'Unknown error'));
            return null;
        }

        // Limit content size to avoid memory issues (1MB max)
        $maxSize = 1024 * 1024;
        if (strlen($content) > $maxSize) {
            $content = substr($content, 0, $maxSize);
            error_log("FetchUrlToolActivity: Content truncated for URL: {$schema->url}");
        }

        return $content;
    }

}