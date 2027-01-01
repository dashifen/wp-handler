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
    string $pluginFilename,
    ?HookFactoryInterface $hookFactory = null,
    ?HookCollectionFactoryInterface $hookCollectionFactory = null
  ) {
    parent::__construct($hookFactory, $hookCollectionFactory);
    $this->pluginFilename = $pluginFilename;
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
}
