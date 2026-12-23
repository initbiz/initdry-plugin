<?php

declare(strict_types=1);

namespace Initbiz\InitDry;

use File;
use Cache;
use Event;
use Config;
use Cms\Classes\Theme;
use System\Classes\PluginBase;
use System\Classes\CombineAssets;
use System\Classes\PluginManager;
use Initbiz\InitDry\Models\PublicAssetSetting;

/**
 * InitDry Plugin Information File
 */
class Plugin extends PluginBase
{
    public static $rebootCssCacheKey = 'reboot-css.last-modified';

    public function register()
    {
        $this->registerConsoleCommand('initdry.droptables', \Initbiz\InitDry\Console\DropTables::class);
        $this->registerConsoleCommand('initdry.maintenance', \Initbiz\InitDry\Console\Maintenance::class);
        $this->registerConsoleCommand('init.create.plugin', \Initbiz\InitDry\Console\InitCreatePlugin::class);
        $this->registerConsoleCommand('initdry.cleannotificationrules', \Initbiz\InitDry\Console\CleanNotificationRules::class);

        if (class_exists('\NunoMaduro\Collision\Adapters\Laravel\CollisionServiceProvider')) {
            // Restore default October's exception handler after installing Nunomaduro/collision
            $this->app->singleton(
                \Illuminate\Contracts\Debug\ExceptionHandler::class,
                \October\Rain\Foundation\Exception\Handler::class
            );
        }
    }

    public function boot()
    {
        Event::subscribe(\Initbiz\InitDry\EventHandlers\RainlabUser2CompatibilityHandler::class);
        Event::subscribe(\Initbiz\InitDry\EventHandlers\SystemFileHandler::class);

        $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
            ->pushMiddleware(\Initbiz\InitDry\Classes\DropGuestSessionCookie::class);
    }

    public function registerMarkupTags()
    {
        return [
            'functions' => [
                'hasPlugin' => [$this, 'hasPlugin'],
                'rebootingStyles' => [$this, 'rebootingStyles'],
                'publicLogoUrl' => [PublicAssetSetting::class, 'getPublicLogoUrl'],
                'publicIconUrl' => [PublicAssetSetting::class, 'getPublicIconUrl'],
            ]
        ];
    }

    public function hasPlugin($pluginCode)
    {
        if (empty($pluginCode)) {
            return false;
        }

        $pluginManager = PluginManager::instance();

        return $pluginManager->hasPlugin($pluginCode) && !$pluginManager->isDisabled($pluginCode);
    }

    public function rebootingStyles()
    {
        $src = Config::get('initbiz.initdry::rebootScssPath');
        $destination = Config::get('initbiz.initdry::rebootCssPath');

        $fileExists = File::exists($destination);
        if ($fileExists) {
            $theme = Theme::getActiveTheme();
            $path = $theme->getPath() . $src;
            $lastMod = File::lastModified($path);
            if ($lastMod !== Cache::get(self::$rebootCssCacheKey)) {
                $this->compileRebootCss();
                $lastMod = File::lastModified($path);
                Cache::forever(self::$rebootCssCacheKey, $lastMod);
            }
        } else {
            $this->compileRebootCss();
        }

        return File::get($destination);
    }

    protected function compileRebootCss()
    {
        $combiner = CombineAssets::instance();
        $destination = Config::get('initbiz.initdry::rebootCssPath');
        $src = Config::get('initbiz.initdry::rebootScssPath');

        $theme = Theme::getActiveTheme();
        $path = $theme->getPath() . $src;
        $combiner->combineToFile([$path], $destination);
    }
}
