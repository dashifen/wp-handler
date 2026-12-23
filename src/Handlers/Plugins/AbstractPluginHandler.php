<?php

namespace Dashifen\WP\Handlers\Handlers\Plugins;

use Dashifen\WP\Handlers\Handlers\Themes\AbstractThemeHandler;

abstract class AbstractPluginHandler extends AbstractThemeHandler implements PluginHandlerInterface
{
  // like in our abstract theme handler, many of these properties we lazy-set.
  // when they're first requested, they're unset, so the ? side of the ternary
  // statement executes which sets them to the value we need and returns it by
  // side effect.  thereafter, the : side of the statement executes returning
  // that same value.
  
  protected(set) string $pluginDir = "";
  protected(set) string $pluginUrl = "";
  
  protected(set) string $pluginFilename {
    get => !isset($this->pluginFilename)
      ? ($this->pluginFilename = $this->findPluginFilename())
      : $this->pluginFilename;
  }
  
  protected(set) array $pluginData {
    get => !isset($this->pluginData)
      ? ($this->pluginData = get_plugin_data(WP_PLUGIN_DIR . "/$this->pluginFilename"))
      : $this->pluginData;
  }
  
  private string $pluginId {
    get => !isset($this->pluginId)
      
      // these turn the static::class name into a kebab-case format.  e.g. a
      // class like Foo\Bar\Baz becomes foo-bar-baz.
    
      ? ($this->pluginId = strtolower(str_replace('\\', '-', static::class)))
      : $this->pluginId;
  }
  
  private function findPluginFilename(): string
  {
    // to find the main plugin file for this Handler, we use debug_backtrace()
    // and search for it.  because it includes the initialization process for
    // our plugin, it must be in that backtrace.  we even suspect it won't be
    // that far away, but because we don't want to mess with this too often, we
    // also cache what we find.
    
    if ($this->isCached('plugin-filename')) {
      return $this->cacheGet('plugin-filename');
    }
    
    foreach(debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $trace) {
    
    }
  }
  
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
