<?php

namespace Dashifen\WP\Framework\Handlers\Plugins;

use Dashifen\WP\Framework\Handlers\HandlerInterface;

interface PluginHandlerInterface extends HandlerInterface
{
  protected(set) string $pluginUrl { get; }
  protected(set) string $pluginDir { get; }
  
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
