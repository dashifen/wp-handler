<?php

namespace Dashifen\WP\Framework\Agents;

use Dashifen\WP\Framework\Traits\Framework\PluginInfoTrait;
use Dashifen\WP\Framework\Handlers\Plugins\PluginHandlerInterface;

/**
 * Plugin agents are used by plugin handlers to "off-load" sets of behaviors
 * so that each object can have a single responsibility.  For example, a plugin
 * that creates a site's directory might have an agent that handles custom post
 * type registration while another handles the collection of directory data.
 */
abstract class AbstractPluginAgent extends AbstractAgent
{
  use PluginInfoTrait;
  
  public string $pluginDir { get => $this->handler->pluginDir; }
  public string $pluginUrl { get => $this->handler->pluginUrl; }
  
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
}
