<?php

namespace Dashifen\WP\Handlers\DataObjects\MenuItems;

use Dashifen\WP\Handlers\Handlers\HandlerInterface;

class SubmenuItem extends AbstractMenuItem
{
  protected const array WP_ARGS_ORDER = [
    'parentSlug',
    'pageTitle',
    'menuTitle',
    'capability',
    'menuSlug',
    'callback',
  ];
  
  public function __construct(
    HandlerInterface $handler,
    
    // see https://developer.wordpress.org/reference/functions/add_submenu_page/#comment-1404
    // for information about the core parent slugs.  of course, you can also
    // use the menu slug for a custom menu item as needed.
    
    protected(set) string $parentSlug,
    string $pageTitle,
    string $capability,
    string $method,
    string $menuTitle = '',
    string $menuSlug = '',
    int $position = 1,
  ) {
    parent::__construct($handler, $pageTitle, $capability, $method, $menuTitle, $menuSlug, $position);
  }
}
