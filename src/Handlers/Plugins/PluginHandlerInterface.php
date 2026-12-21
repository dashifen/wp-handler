<?php

namespace Dashifen\WP\Handlers\Handlers\Plugins;

use Dashifen\WP\Handlers\Handlers\Themes\ThemeHandlerInterface;

/**
 * PluginHandlerInterface
 *
 * Notice that this interface extends the ThemeHandlerInterface, not the more
 * general HandlerInterface.  That's because plugins might still need to know
 * about the location of the Theme's stylesheet, and we want the
 * AbstractThemeHandler's enqueue() method as well.
 */
interface PluginHandlerInterface extends ThemeHandlerInterface
{
  /**
   * Returns the WP-style `dir/file` plugin name.
   *
   * @param bool $withoutDir
   *
   * @return string
   */
  public function getPluginName(bool $withoutDir = false): string;
  
  /**
   * Returns the plugin's filename.
   *
   * @return string
   */
  public function getPluginFilename(): string;
  
  /**
   * Returns information about this plugin via get_plugin_data.
   *
   * @param string $datum
   * @param string $default
   *
   * @return string
   */
  public function getPluginData(string $datum, string $default = ''): string;
  
  /**
   * Attaches $method to WP Core's plugin activation process.
   *
   * @param string $method
   *
   * @return string
   */
  public function registerActivationHook(string $method): string;
  
  /**
   * Attaches $method to WP Core's plugin deactivation process.
   *
   * @param string $method
   *
   * @return string
   */
  public function registerDeactivationHook(string $method): string;
}
