<?php

namespace Dashifen\WP\Framework\DataObjects\MenuItems;

use Dashifen\WP\Framework\Handlers\HandlerInterface;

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
   * @param string           $capability
   * @param string           $method
   * @param string           $menuTitle
   * @param string           $menuSlug
   * @param int              $position
   * @param string           $iconUrl
   */
  public function __construct(
    HandlerInterface $handler,
    string $pageTitle,
    string $capability,
    string $method,
    string $menuTitle = '',
    string $menuSlug = '',
    int $position = 26,
    protected(set) string $iconUrl = 'dashicons-admin-post',
  ) {
    
    // in our parent's constructor, the "placeholder" for the submenu item's
    // parent slug comes after the method parameter.  therefore, we use named
    // arguments herein to skip that one and still provide the menu title and
    // slug.
    
    parent::__construct($handler, $pageTitle, $capability, $method,
      menuTitle: $menuTitle, menuSlug: $menuSlug, position: $position);
  }
}
