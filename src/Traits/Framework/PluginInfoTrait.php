<?php

namespace Dashifen\WP\Framework\Traits\Framework;

use function Dashifen\WP\Framework\removeHttpProtocol;

trait PluginInfoTrait
{
  protected array $pluginData;
  
  // at the moment, there's no way to resolve property hooks between traits and
  // the objects that use them if those objects want to override the hooks.
  // since plugin handlers receive the plugin's filename as a constructor arg
  // and plugin agents don't, the values for these properties is calculated
  // differently between them.  because of the hook restriction outlined above,
  // we call methods within these getters which can then be overridden in our
  // agents.  they're public because agents need to access their handler's
  // data, and without setters, they're readonly anyway.
  
  public string $pluginUrl {
    get => $this->getPluginUrl();
  }
  
  public string $pluginDir {
    get => $this->getPluginDir();
  }
  
  /**
   * Returns information about this plugin via get_plugin_data.
   *
   * @param string $header
   * @param string $default
   *
   * @return string
   */
  public function getPluginData(string $header, string $default = ''): string
  {
    if (!isset($this->pluginData)) {
      
      // in the theme info trait, setting the WP theme property was simple
      // since core can find the theme for us.  but, here we need to tell it
      // which plugin we want data about.  therefore, we set our plugin data
      // property in this block.  this avoids us having to read the plugin
      // header over and over again if we need to retrieve more than one
      // header from it.
      
      $coreDir = $this->getCorePluginDir();
      $this->pluginData = get_plugin_data("$coreDir/$this->pluginFilename");
    }
    
    // the primary purpose of this method is to return a default value when
    // the plugin doesn't define a given header.  but, we'll also run header
    // through ucfirst(), so that both core's preference (capitalized) and
    // Dash's (lower-case) are met.  remember:  the plugin data array will
    // contain all headers, but the ones the plugin doesn't define are empty.
    // finding an empty header is when we want to return default.
    
    $header = ucfirst($header);
    return empty($pluginData[$header]) ? $default : $pluginData[$header];
  }
  
  /**
   * Returns the WordPress core identified plugin URL.
   *
   * @return string
   */
  abstract public function getCorePluginUrl(): string;
  
  /**
   * Returns the WordPress core identified plugin dir.
   *
   * @return string
   */
  abstract public function getCorePluginDir(): string;
  
  /**
   * Returns this plugin's URL based on the filename provided to the handler's
   * constructor.  Note:  agents will simply return their handler's URL.
   *
   * @return string
   */
  protected function getPluginUrl(): string
  {
    $coreUrl = $this->getCorePluginUrl();
    $directory = array_first(explode('/', $this->pluginFilename));
    return removeHttpProtocol("$coreUrl/$directory");
  }
  
  /**
   * Returns this plugin's filesystem path based on the filename provided to
   * the handler's constructor.  Note:  agents will simply return their
   * handler's dir.
   *
   * @return string
   */
  protected function getPluginDir(): string
  {
    $coreDir = $this->getCorePluginDir();
    $directory = array_first(explode('/', $this->pluginFilename));
    return wp_normalize_path("$coreDir/$directory");
  }
}
