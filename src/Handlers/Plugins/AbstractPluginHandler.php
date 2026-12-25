<?php

namespace Dashifen\WP\Handlers\Handlers\Plugins;

use Dashifen\Caching\CacheException;
use Dashifen\Caching\Caches\WordPressDatabaseCache;
use Dashifen\WP\Handlers\Handlers\HandlerException;
use Dashifen\WP\Handlers\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Handlers\Handlers\Themes\AbstractThemeHandler;
use Dashifen\WP\Handlers\Hooks\Collection\Factory\HookCollectionFactoryInterface;

abstract class AbstractPluginHandler extends AbstractThemeHandler implements PluginHandlerInterface
{
  // like in our abstract theme handler, many of these properties we lazy-set.
  // when they're first requested, they're unset, so the ? side of the ternary
  // statement executes which sets them to the value we need and returns it by
  // side effect.  thereafter, the : side of the statement executes returning
  // that same value.
  
  protected(set) string $pluginDir = "";
  protected(set) string $pluginUrl = "";
  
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
  
  /**
   * The abstract plugin handler constructor takes the same parameters as
   * our parent class but adds a caching mechanism.  Since this is the handler
   * for a WordPress plugin, we use a WordPressDatabaseCache object.
   *
   * @param string                              $pluginFilename
   * @param HookFactoryInterface|null           $hookFactory
   * @param HookCollectionFactoryInterface|null $hookCollectionFactory
   * @param WordPressDatabaseCache|null         $cache
   */
  public function __construct(
    protected(set) string $pluginFilename {
      /**
       * Before setting the plugin filename property, this setter makes sure
       * that it's the name of a plugin.
       *
       * @throws HandlerException
       */
      set {
        $plugins = array_keys(get_plugins());
        if (!in_array($value, $plugins)) {
          throw new HandlerException("$value is not a plugin.",
            HandlerException::UNKNOWN_AGENT);
        }
        
        $this->pluginFilename = $value;
      }
    },
    
    ?HookFactoryInterface $hookFactory = null,
    ?HookCollectionFactoryInterface $hookCollectionFactory = null
  ) {
    parent::__construct($hookFactory, $hookCollectionFactory);
  }
  
  
  private function findPluginFilename(): string
  {
    // finding the main plugin filename is an expensive process.  so, we want
    // to see if it's in our cache first.
    
    
    
    if ($this->cache->has("$this->pluginId-filename")) {
      return $this->cache->get("$this->pluginId-filename");
    }
    
    foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $trace) {
    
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
