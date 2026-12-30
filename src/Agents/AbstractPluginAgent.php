<?php

namespace Dashifen\WP\Framework\Agents;

use Dashifen\WP\Framework\Traits\Framework\PluginInfoTrait;
use Dashifen\WP\Framework\Handlers\Plugins\PluginHandlerInterface;

/**
 * Plugin agents are used by plugin handlers to "off-load" sets of behaviors
 * so that each object can have a single responsibility.  For example, a plugin
 * that creates a site's directory might have an agent that handles custom post
 * type registration while another handles the collection of directory data.
 * By default, the methods below return information about this agent's handler.
 * That's because much of these data require knowledge of the plugin's filename
 * which the handler has but an agent, at this time, does not.
 */
abstract class AbstractPluginAgent extends AbstractAgent
{
  use PluginInfoTrait;
  
  /**
   * The AbstractPluginAgent receives a plugin Handler as a parameter and
   * promotes it to a property.  It then uses that Handler's hook and hook
   * collection factories to initialize some of its other properties because
   * Agents use the same type of hook objects that their Handler does.
   *
   * @param PluginHandlerInterface $handler
   */
  public function __construct(PluginHandlerInterface $handler)
  {
    parent::__construct($handler);
  }
  
  /**
   * Returns the array of data produced by the core get_plugin_data function.
   *
   * @return array
   */
  protected function getCorePluginData(): array {
    return $this->handler->pluginData;
  }
  
  /**
   * Returns this plugin's URL based on the filename provided to the handler's
   * constructor.  Note:  agents will simply return their handler's URL.
   *
   * @return string
   */
  protected function getPluginUrl(): string {
    return $this->handler->pluginUrl;
  }
  
  /**
   * Returns this plugin's filesystem path based on the filename provided to
   * the handler's constructor.  Note:  agents will simply return their
   * handler's dir.
   *
   * @return string
   */
  protected function getPluginDir(): string {
    return $this->handler->pluginDir;
  }
  
  /**
   * Returns the default URL path for a given object's assets.
   *
   * @return string
   */
  protected function getAssetUrl(): string
  {
    return $this->pluginUrl;
  }
  
  /**
   * Returns the default directory path for a given object's assets.
   *
   * @return string
   */
  protected function getAssetDir(): string
  {
    return $this->pluginDir;
  }
  
  /**
   * Returns the WordPress core identified plugin URL.
   *
   * @return string
   */
  public function getCorePluginUrl(): string
  {
    return $this->handler->getCorePluginUrl();
  }
  
  /**
   * Returns the WordPress core identified plugin dir.
   *
   * @return string
   */
  public function getCorePluginDir(): string
  {
    return $this->handler->getCorePluginDir();
  }
  
  
}
