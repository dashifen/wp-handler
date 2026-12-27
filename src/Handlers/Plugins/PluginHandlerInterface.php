<?php

namespace Dashifen\WP\Framework\Handlers\Plugins;

use Dashifen\WP\Framework\Handlers\Themes\ThemeHandlerInterface;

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
  protected(set) string $pluginDir { get; }
  protected(set) string $pluginUrl { get; }
  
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
   * @return void
   */
  public function registerActivationHook(string $method): void;
  
  /**
   * Attaches $method to WP Core's plugin deactivation process.
   *
   * @param string $method
   *
   * @return void
   */
  public function registerDeactivationHook(string $method): void;
}
