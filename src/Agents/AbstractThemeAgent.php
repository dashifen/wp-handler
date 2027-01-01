<?php

namespace Dashifen\WP\Framework\Agents;

use Dashifen\WP\Framework\Traits\Framework\ThemeInfoTrait;
use Dashifen\WP\Framework\Handlers\Themes\ThemeHandlerInterface;

/**
 * Theme agents are used by theme handlers to "off-load" sets of behaviors so
 * that each object can have a single responsibility.  For example, one agent
 * might handle asset registration and queuing while another might enable (or
 * disable) core features.
 */
abstract class AbstractThemeAgent extends AbstractAgent
{
  use ThemeInfoTrait;
  
  /**
   * This constructor provides more specificity for its parameter's type hint.
   * In our parent, the general HandlerInterface is used, but herein we know
   * that we want our theme agent to get a theme handler.
   *
   * @param ThemeHandlerInterface $handler
   */
  public function __construct(ThemeHandlerInterface $handler)
  {
    parent::__construct($handler);
  }
  
  /**
   * Returns the stylesheet directory URL that our handler has already
   * identified.
   *
   * @return string
   */
  protected function getStylesheetUrl(): string {
    return $this->handler->stylesheetUrl;
  }
  
  /**
   * Returns the path to the stylesheet directory that our handler has already
   * identified.
   *
   * @return string
   */
  protected function getStylesheetDir(): string {
    return $this->handler->stylesheetDir;
  }
}
