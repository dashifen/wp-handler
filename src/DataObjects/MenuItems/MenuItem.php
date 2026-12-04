<?php

namespace Dashifen\WP\Handlers\DataObjects\MenuItems;

use Dashifen\DTO\DataTransferTrait;
use Dashifen\WP\Handlers\Handlers\HandlerInterface;

class MenuItem implements MenuItemInterface
{
  use DataTransferTrait;
  
  protected const array OPTIONAL_ARGS = [
    "callable",
    "iconUrl",
    "position",
  ];
  
  // this item and it's extension, SubmenuItem, need to be converted to an
  // array with a very particular order of indices.  that order is as follows
  // based on the argument order to the WP core add_(sub)menu_item function.
  
  protected const array WP_ARG_ORDER = [
    "pageTitle",
    "menuTitle",
    "capability",
    "menuSlug",
    "callable",
    "iconUrl",
    "position",
  ];
  
  /**
   * @var callable
   */
  public $callable {
    get => [$this->handler, $this->method];
  }
  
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
   * @param int              $position
   */
  public function __construct(
    protected(set) HandlerInterface $handler,
    protected(set) string $pageTitle {
      set {
        $this->pageTitle = $value;
        
        // parameter order means we always get here first, but someone using
        // the fromArray method might send a menu title or slug before the
        // page title.  therefore, it's still useful to test if those are
        // empty before we mess with them.  if they are empty, we set the menu
        // title to match the page's title.  for the slug, we remove non-word
        // characters, whitespace, and underscores and replace them with a
        // hyphen.  then, we remove a trailing hyphen just in case.
        
        empty($this->menuTitle) && $this->menuTitle = $value;
        empty($this->menuSlug) && $this->menuSlug = $value
            |> trim(...)
            |> strtolower(...)
            |> (fn($slug) => preg_replace('/[\s\W_]+/', '-', $slug))
      }
    },
    protected(set) string $capability,
    protected(set) string $method,
    protected(set) string $menuTitle = '',
    protected(set) string $menuSlug = '',
    protected(set) string $iconUrl = 'dashicons-admin-post',
    protected(set) int $position = 26 {
      
      // if we don't get a positive number, then we'll stick to our default
      // value of 26 which puts this item after the Comments item in the upper
      // portion of the Dashboard menu.
      
      set => $value > 0 ? $value : 26;
    },
  ) {}
  
  
  /**
   * To absolutely guarantee that we return our properties in the order
   * in which they're declared above, we're going to override the default
   * toArray() method of our parent class and institute this one instead.
   *
   * @param string $format
   *
   * @return array
   */
  public function toArray(string $format = ARRAY_N): array
  {
    // we want to use the WP_ARGUMENT_ORDER constant to be sure that we
    // return our properties in that order.  this is to ensure
    // compatibility with the WP core add_menu_item and add_submenu_item
    // functions.
    
    $properties = [];
    foreach (static::WP_ARG_ORDER as $property) {
      $properties[$property] = $this->{$property};
    }
    
    return $format !== ARRAY_A
      ? array_values($properties)
      : $properties;
  }
  
  /**
   * isComplete
   *
   * Returns true if this item is complete and ready to be used within the
   * WordPress ecosystem.
   *
   * @return bool
   */
  public function isComplete(): bool
  {
    // a property is a requirement if it's needed by WP and not listed in our
    // optional args constant.  array_diff gives us items from the first array
    // not in the subsequent one; those are our requirements.  then, we can use
    // PHP 8.4's array_all function which'll return true as long as all items
    // in that array pass the callback test.
    
    $requirements = array_diff(static::WP_ARG_ORDER, static::OPTIONAL_ARGS);
    return array_all($requirements, fn($req) => !empty($this->$req));
  }
}
