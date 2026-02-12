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
            error_log("SaveImageToolActivity: Failed to get file info for file_id: {$schema->fileId}");
            return null;
        }

        // file_path is only available for files up to 20MB and may be null
        if ($file->filePath === null) {
            error_log("SaveImageToolActivity: file_path is null for file_id: {$schema->fileId}. File may be too large (>20MB) or not ready.");
            return null;
        }

        $localFilePath = sys_get_temp_dir() . '/' . basename($file->filePath);
        $fileUrl = "https://api.telegram.org/file/bot" . $this->bot->getToken() . "/" . $file->filePath;

        $fileContent = @file_get_contents($fileUrl);
        if ($fileContent === false) {
            error_log("SaveImageToolActivity: Failed to download file from URL: {$fileUrl}");
            return null;
        }

        $result = file_put_contents($localFilePath, $fileContent);
        if ($result === false) {
            error_log("SaveImageToolActivity: Failed to save file to: {$localFilePath}");
            return null;
        }

        return $localFilePath;
    }
}