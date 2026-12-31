<?php

namespace Dashifen\WP\Framework\Agents;

use Dashifen\WP\Framework\Handlers\AbstractThemeHandler;
use Dashifen\WP\Framework\Traits\Framework\ThemeInfoTrait;
use Dashifen\WP\Framework\Handlers\Themes\ThemeHandlerInterface;

/**
 * Theme agents are used by theme handlers to "off-load" sets of behaviors so
 * that each object can have a single responsibility.  For example, one agent
 * might handle asset registration and queuing while another might enable (or
 * disable) core features.
 */
abstract class AbstractThemeAgent extends AbstractThemeHandler implements AgentInterface
{
  use ThemeInfoTrait;
  
  public string $stylesheetDir {
    get => $this->handler->stylesheetDir;
  }
  
  public string $stylesheetUrl {
    get => $this->handler->stylesheetUrl;
  }
  
  /**
   * The AbstractThemeAgent receives a theme Handler as a parameter and
   * promotes it to a property.  It then uses that Handler's hook and hook
   * collection factories to initialize some of its other properties because
   * Agents use the same type of hook objects that their Handler does.
   *
   * @param ThemeHandlerInterface $handler
   */
  public function __construct(protected ThemeHandlerInterface $handler)
  {
    parent::__construct($handler->hookFactory, $handler->hookCollectionFactory);
  }
}
