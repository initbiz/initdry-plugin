<?php

declare(strict_types=1);

namespace Initbiz\InitDry\Tests\Unit\EventHandlers;

use PluginTestCase;
use System\Models\File as SystemFile;

class SystemFileHandlerTest extends PluginTestCase
{
    public function testSizeOfAnImage(): void
    {
        $file = (new SystemFile())->fromData($this->png(3, 2), 'photo.png');
        $file->save();

        $this->assertSame(3, $file->getWidth());
        $this->assertSame(2, $file->getHeight());
    }

    public function testSizeOfAMissingFileIsNull(): void
    {
        $file = (new SystemFile())->fromData($this->png(3, 2), 'photo.png');
        $file->save();
        $file->getDisk()->delete($file->getDiskPath());

        $this->assertNull($file->getWidth());
        $this->assertNull($file->getHeight());
    }

    protected function png(int $width, int $height): string
    {
        ob_start();
        imagepng(imagecreatetruecolor($width, $height));

        return ob_get_clean();
    }
}
