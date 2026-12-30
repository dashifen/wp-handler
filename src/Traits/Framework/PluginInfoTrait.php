<?php

namespace Dashifen\WP\Framework\Traits\Framework;

use function Dashifen\WP\Framework\removeHttpProtocol;

trait PluginInfoTrait
{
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
   * @param string $datum
   * @param string $default
   *
   * @return string
   */
  public function getPluginData(string $datum, string $default = ''): string
  {
    // WP Core wants plugin data sent here capitalized, but Dash finds that a
    // little weird.  so, this method uses ucfirst() to allow both capitalized
    // and lower-case $datum values.  some of the values from get_plugin_data
    // have complicated letter cases (e.g. AuthorURI) but they all start with a
    // capital letter, so ucfirst() won't mess them up.
    
    $datum = ucfirst($datum);
    $coreDir = $this->getCorePluginDir();
    $pluginData = get_plugin_data("$coreDir/$this->pluginFilename");
    return !empty($pluginData[$datum]) ? $pluginData[$datum] : $default;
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
