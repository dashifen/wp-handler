<?php

namespace Dashifen\WP\Framework\Handlers\Plugins;

use Dashifen\WP\Framework\Handlers\AbstractHandler;
use Dashifen\WP\Framework\Handlers\HandlerException;
use Dashifen\WP\Framework\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Framework\Traits\Framework\PluginInfoTrait;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactoryInterface;

abstract class AbstractPluginHandler extends AbstractHandler implements PluginHandlerInterface
{
  use PluginInfoTrait;
  
  /**
   * The abstract plugin handler's constructor adds the plugin filename to its
   * parameters.  this satisfies the need for it within the PluginInfoTrait and
   * ensures that any of its agents can also access it should they need to.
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
      set => !$this->isPlugin($value)
        ? throw new HandlerException("$value is not a plugin.", HandlerException::UNKNOWN_AGENT)
        : $value;
    },
    
    ?HookFactoryInterface $hookFactory = null,
    ?HookCollectionFactoryInterface $hookCollectionFactory = null
  ) {
    parent::__construct($hookFactory, $hookCollectionFactory);
  }
  
  /**
   * Returns true if our parameter references a plugin.
   *
   * @param string $plugin
   *
   * @return bool
   */
  protected function isPlugin(string $plugin): bool
  {
    // best way to identify a plugin is to see if the get_plugin_data function
    // can identify its name.  since this method is called when verifying that
    // the provided plugin's filename is valid, we can't rely on the trait's
    // getPluginData method yet.
    
    $path = $this->getCorePluginDir() . "/$plugin";
    return !empty(get_plugin_data($path, translate: false)['Name']);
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
   * Returns the WordPress core identified plugin URL.
   *
   * @return string
   */
  protected function getCorePluginUrl(): string
  {
    return WP_PLUGIN_URL;
  }
  
  /**
   * Returns the WordPress core identified plugin dir.
   *
   * @return string
   */
  protected function getCorePluginDir(): string
  {
    return WP_PLUGIN_DIR;
  }
  
  /**
   * Returns the default URL path for this plugin's assets.
   *
   * @return string
   */
  protected function getAssetUrl(): string
  {
    return $this->pluginUrl;
  }
  
  /**
   * Returns the default directory path for this plugin's assets.
   *
   * @return string
   */
  protected function getAssetDir(): string
  {
    return $this->pluginDir;
  }
}
