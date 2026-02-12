<?php

declare(strict_types=1);

namespace App\Llm\Tools\Activities;

use Phenogram\Framework\TelegramBot;
use Temporal\Activity\ActivityInterface;
use Temporal\Activity\LocalActivityInterface;

#[ActivityInterface(prefix: 'SaveImageToolActivity.')]
class SaveImageToolActivity
{
    public function __construct(
        private TelegramBot $bot,
    )
    {
    }

    public function execute(SaveImageSchema $schema): ?string
    {
        $file = $this->bot->api->getFile($schema->fileId);
        if ($file === null) {
            return null;
        }

        $filePath = sys_get_temp_dir() . '/' . basename($file->file_path);
        $fileUrl = "https://api.telegram.org/file/bot" . $this->bot->getToken() . "/" . $file->file_path;

        $fileContent = file_get_contents($fileUrl);
        if ($fileContent === false) {
            return null;
        }

        file_put_contents($filePath, $fileContent);

        return $filePath;
    }
}