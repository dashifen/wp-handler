<?php

namespace Dashifen\WP\Framework\Traits\Framework;

use Dashifen\WP\Framework\Handlers\HandlerException;

use function Dashifen\WP\Framework\removeHttpProtocol;

trait PluginInfoTrait
{
  protected array $pluginData;
  
  protected(set) string $pluginFilename {
    /**
     * Before setting the plugin filename property, this setter makes sure
     * that it's the name of a plugin.  If it does not exist, an exception is
     * thrown.
     *
     * @throws HandlerException
     */
    set => !$this->isPlugin($value)
      ? throw new HandlerException("$value is not a plugin", HandlerException::UNKNOWN_PLUGIN)
      : $value;
  }
  
  public string $pluginUrl {
    get => $this->getPluginUrl();
  }
  
  public string $pluginDir {
    get => $this->getPluginDir();
  }
  
  /**
   * Returns true if $filename references a plugin.
   *
   * @param string $filename
   *
   * @return bool
   */
  protected function isPlugin(string $filename): bool
  {
    // best way to identify a plugin is to see if the get_plugin_data function
    // can identify its name.  since this method is called when setting the
    // plugin filename property, we can't rely on getPluginData yet.
    
    $path = $this->getCorePluginDir() . "/$filename";
    return !empty(get_plugin_data($path, translate: false)['Name']);
  }
  
  /**
   * Returns the URL location of this plugin's root directory.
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
   * Returns the WordPress core identified plugin URL.  Isolated here so that
   * MU plugins can override it to return the MU plugin URL.
   *
   * @return string
   */
  protected function getCorePluginUrl(): string
  {
    return WP_PLUGIN_URL;
  }
  
  /**
   * Returns the root directory for this plugin.
   *
   * @return string
   */
  protected function getPluginDir(): string
  {
    $coreDir = $this->getCorePluginDir();
    $directory = array_first(explode('/', $this->pluginFilename));
    return wp_normalize_path("$coreDir/$directory");
  }
  
  /**
   * Returns the WordPress core identified plugin dir.  Isolated here so that
   * MU plugins can override it to return the MU plugin dir.
   *
   * @return string
   */
  protected function getCorePluginDir(): string
  {
    return WP_PLUGIN_DIR;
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
    return empty($this->pluginData[$header]) ? $default : $this->pluginData[$header];
  }
}
