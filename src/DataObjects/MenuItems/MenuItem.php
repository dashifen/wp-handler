<?php

namespace Dashifen\WP\Handlers\DataObjects\MenuItems;

use Dashifen\WP\Handlers\Handlers\HandlerInterface;

class MenuItem extends AbstractMenuItem
{
  protected const array WP_ARGS_ORDER = [
    "pageTitle",
    "menuTitle",
    "capability",
    "menuSlug",
    "callback",
    "iconUrl",
    "position",
  ];
  
  /**
   * MenuItem constructor.
   *
   * @param HandlerInterface $handler
   * @param string           $pageTitle
   * @param string           $menuTitle
   * @param string           $capability
   * @param string           $menuSlug
   * @param string           $method
   * @param string           $iconUrl
   */
  public function __construct(
    HandlerInterface $handler,
    string $pageTitle,
    string $capability,
    string $method,
    string $menuTitle = '',
    string $menuSlug = '',
    protected(set) string $iconUrl = 'dashicons-admin-post',
  ) {
    parent::__construct($handler, $pageTitle, $capability, $method, $menuTitle, $menuSlug);
  }
}
