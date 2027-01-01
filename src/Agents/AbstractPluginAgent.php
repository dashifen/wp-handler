<?php

namespace Dashifen\WP\Framework\Agents;

use Dashifen\WP\Framework\Traits\Framework\PluginInfoTrait;
use Dashifen\WP\Framework\Handlers\Plugins\PluginHandlerInterface;

use function Dashifen\WP\Framework\removeHttpProtocol;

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
   * This constructor provides more specificity for its parameter's type hint.
   * In our parent, the general HandlerInterface is used, but herein we know
   * that we want our plugin agent to get a plugin handler.
   *
   * @param PluginHandlerInterface $handler
   */
  public function __construct(PluginHandlerInterface $handler)
  {
    parent::__construct($handler);
  }
  
  /**
   * Returns the URL location of this plugin's root directory as identified
   * by our handler.
   *
   * @return string
   */
  protected function getPluginUrl(): string {
    return $this->handler->pluginUrl;
  }
  
  /**
   * Returns the root directory for this plugin as identified by our handler.
   *
   * @return string
   */
  protected function getPluginDir(): string {
    return $this->handler->pluginDir;
  }
}
