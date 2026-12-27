<?php

namespace Dashifen\WP\Framework\Traits\Framework;

use function Dashifen\WP\Framework\removeHttpProtocol;

trait PluginInfoTrait
{
  protected(set) string $pluginFilename;
  
  // like in our abstract theme handler, many of these properties we lazy-set.
  // when they're first requested, they're unset, so the ? side of the ternary
  // statement executes which sets them to the value we need and returns it by
  // side effect.  thereafter, the : side of the statement executes returning
  // that same value.
  
  protected array $pluginData {
    get => !isset($this->pluginData)
      ? ($this->pluginData = get_plugin_data(WP_PLUGIN_DIR . "/$this->pluginFilename"))
      : $this->pluginData;
  }
  
  // these three virtual properties all rely on the existence of the plugin
  // filename, promoted to a property in the constructor below.  because the
  // constructor requires the filename, and because the object must exist
  // before we can access any other properties, we know we'll have the
  // information we need here by the time anyone can ask for it.
  
  protected(set) string $pluginUrl {
    get {
      if (!isset($this->pluginUrl)) {
        $coreUrl = $this->getCorePluginUrl();
        $directory = array_first(explode('/', $this->pluginFilename));
        $this->pluginUrl = removeHttpProtocol("$coreUrl/$directory");
      }
      
      return $this->pluginUrl;
    }
  }
  
  protected(set) string $pluginDir {
    get {
      if (!isset($this->pluginDir)) {
        $coreDir = $this->getCorePluginDir();
        $directory = array_first(explode('/', $this->pluginFilename));
        $this->pluginDir = wp_normalize_path("$coreDir/$directory");
      }
      
      return $this->pluginDir;
    }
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
    return isset($this->pluginData[$datum]) && !empty($this->pluginData[$datum])
      ? $this->pluginData[$datum]
      : $default;
  }
  
  /**
   * Returns the WordPress core identified plugin URL.
   *
   * @return string
   */
  abstract protected function getCorePluginUrl(): string;
  
  /**
   * Returns the WordPress core identified plugin dir.
   *
   * @return string
   */
  abstract protected function getCorePluginDir(): string;
}
