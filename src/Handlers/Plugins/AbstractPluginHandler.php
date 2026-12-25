<?php

namespace Dashifen\WP\Framework\Handlers\Plugins;

use Dashifen\WP\Framework\Handlers\HandlerException;
use Dashifen\WP\Framework\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Framework\Handlers\Themes\AbstractThemeHandler;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactoryInterface;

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
   */
  public function __construct(
    protected(set) string $pluginFilename {
      /**
       * Before setting the plugin filename property, this setter makes sure
       * that it's the name of a plugin.  If it does not exist, an exception is
       * thrown.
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
    
    // now that most of our properties have been set, or will be lazy-set as
    // described above, we can use the plugin filename to set the last two.
    // remember: the plugin filename is in the dir/file.php format, so the next
    // line will return the dir part.
    
    $directory = array_first(explode('/', $this->pluginFilename));
    $this->pluginDir = wp_normalize_path(WP_PLUGIN_DIR . "/$directory");
    $this->pluginUrl = wp_normalize_path(WP_PLUGIN_URL . "/$directory");
    $this->pluginUrl = preg_replace('/^https?:/', '', $this->pluginUrl);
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
   * Attaches $method to WP Core's plugin activation process.
   *
   * @param string $method
   *
   * @return void
   * @throws HandlerException
   */
  public function registerActivationHook(string $method): void
  {
    $this->addAction("activate_$this->pluginFilename", $method);
  }
  
  /**
   * Attaches $method to WP Core's plugin deactivation process.
   *
   * @param string $method
   *
   * @return void
   * @throws HandlerException
   */
  public function registerDeactivationHook(string $method): void
  {
    $this->addAction("deactivate_$this->pluginFilename", $method);
  }
  
  /**
   * Overrides our parent's enqueue function to ensure that the URL and dir
   * parameters are this plugin's URL and directory.
   *
   * @param string           $file
   * @param array            $dependencies
   * @param bool|string|null $finalArg
   * @param string           $url
   * @param string           $dir
   * @param bool             $register
   *
   * @return string
   */
  protected function enqueue(string $file, array $dependencies = [], bool|string|null $finalArg = null, string $url = "", string $dir = "", bool $register = false): string
  {
    if (empty($url)) {
      $url = $this->pluginUrl;
    }
    
    if (empty($dir)) {
      $dir = $this->pluginDir;
    }
    
    return parent::enqueue($file, $dependencies, $finalArg, $url, $dir, $register);
  }
}
