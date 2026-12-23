<?php

declare(strict_types=1);

namespace Initbiz\InitDry\EventHandlers;

use Throwable;
use System\Models\File as SystemFile;

/**
 * file.getWidth() and file.getHeight(): the image's size, null when the file is missing
 * or broken. The core's file.width and file.height throw then, which breaks the whole page
 */
class SystemFileHandler
{
    public function subscribe($event)
    {
        SystemFile::extend(function ($file) {
            $size = null;
            $imageSize = function () use ($file, &$size) {
                if ($size === null) {
                    try {
                        $size = $file->isImage() ? getimagesize($file->getLocalPath()) : false;
                    } catch (Throwable) {
                        $size = false;
                    }
                }

                return $size ?: null;
            };

            $file->addDynamicMethod('getWidth', fn () => $imageSize()[0] ?? null);
            $file->addDynamicMethod('getHeight', fn () => $imageSize()[1] ?? null);
        });
    }
}
