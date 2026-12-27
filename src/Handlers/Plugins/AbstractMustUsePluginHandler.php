<?php

namespace Dashifen\WP\Framework\Handlers\Plugins;

abstract class AbstractMustUsePluginHandler extends AbstractPluginHandler
{
  /**
   * Returns the WordPress core identified plugin URL.
   *
   * @return string
   */
  protected function getCorePluginUrl(): string
  {
    return WPMU_PLUGIN_URL;
  }
  
  /**
   * Returns the WordPress core identified plugin dir.
   *
   * @return string
   */
  protected function getCorePluginDir(): string
  {
    return WPMU_PLUGIN_DIR;
  }
  
}
