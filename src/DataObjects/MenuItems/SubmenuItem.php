<?php

namespace Dashifen\WP\Framework\DataObjects\MenuItems;

use Dashifen\WP\Framework\Handlers\HandlerInterface;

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
  
  /**
   * SubmenuItem constructor.
   *
   * See the following link for a list of some core parent slugs:
   * @link https://developer.wordpress.org/reference/functions/add_submenu_page/#comment-1404
   *
   * @param HandlerInterface $handler
   * @param string           $pageTitle
   * @param string           $capability
   * @param string           $method
   * @param string           $parentSlug
   * @param string           $menuTitle
   * @param string           $menuSlug
   * @param int              $position
   */
  public function __construct(
    HandlerInterface $handler,
    string $pageTitle,
    string $capability,
    string $method,
    string $parentSlug = '',
    string $menuTitle = '',
    string $menuSlug = '',
    int $position = 1,
  ) {
    parent::__construct($handler, $pageTitle, $capability, $method,
      $parentSlug, $menuTitle, $menuSlug, $position);
  }
  
  /**
   * Sets the parent slug property after construction.  Useful when using the
   * AbstractThemeHandler's various methods to add submenu pages.  We return
   * this object to facilitate patterns like this:
   *
   *   $this->addSubmenuPage($item->setParentSlug('index.php'));
   *
   * @param string $parentSlug
   *
   * @return self
   */
  public function setParentSlug(string $parentSlug): self {
    $this->parentSlug = $parentSlug;
    return $this;
  }
}
