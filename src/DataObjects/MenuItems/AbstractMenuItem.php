<?php

namespace Dashifen\WP\Framework\DataObjects\MenuItems;

use Dashifen\DTO\Traits\DataTransferTrait;
use Dashifen\WP\Framework\Handlers\HandlerInterface;

/**
 * AbstractMenuItem
 *
 * This abstract class defines the common set of features for both WP main
 * menu items and submenu items.  Defining them here means that the extensions
 * of this object can describe their differences, e.g. the WP argument order
 * constant, and not have to worry about all of this.
 */
class AbstractMenuItem implements MenuItemInterface
{
  use DataTransferTrait {
    toArray as traitToArray;
  }
  
  public const string TO_COMPLETE_ARRAY = 'produce-complete-array';
  protected const array OPTIONAL_ARGS = ['callable', 'iconUrl', 'position'];
  protected const array WP_ARGS_ORDER = [];
  
  /**
   * This defines a callable structure defining a method of our handler object
   * that will be used as the callback which displays a menu (or submenu) item.
   *
   * @var array
   */
  public array $callback {
    get => [$this->handler, $this->method];
  }
  
  /**
   * This object's properties match most of what the WP menu item functions
   * need to add information to the admin dashboard menu.  The extensions of
   * this object might add more (e.g. position).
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
    protected(set) HandlerInterface $handler,
    protected(set) string $pageTitle {
      set {
        $this->pageTitle = $value;
        
        // parameter order means we always get here first.  because the menu
        // title and slug are optional, we'll set reasonable defaults for them
        // here.  if one or both are provided below, these defaults will get
        // overridden.  sanitize title leaves underscores alone, but they're
        // weird in WP slugs, so we'll replace them with dashes.
        
        $this->menuTitle = $value;
        $this->menuSlug = str_replace('_', '-', sanitize_title($value));
      }
    },
    protected(set) string $capability,
    protected(set) string $method,
    protected(set) string $parentSlug = '',
    protected(set) string $menuTitle = '' {
      set {
        
        // for both the menu title and menu slug, if we don't guard against
        // assigning the default empty string to them, the work we did in the
        // page title setter above to give them reasonable defaults would be
        // undone.  instead, we detect the use of the default parameter and
        // avoid doing any work herein.  only when the calling scope sends a
        // menu title or slug will the assignment below change these property
        // values.
        
        if ($value !== '') {
          $this->menuTitle = $value;
        }
      }
    },
    
    protected(set) string $menuSlug = '' {
      set {
        if($value !== '') {
          $this->menuSlug = $value;
        }
      }
    },
    
    protected(set) int $position = 26 {
      /**
       * This setter ensures that our position is a positive number.  We use
       * 26 by default because it adds menu items underneath the Comments item.
       * You can see the other options for $position at the link specified
       * below.
       *
       * @link https://developer.wordpress.org/reference/functions/add_menu_page/#menu-structure
       * @return int
       */
      set => $value > 0 ? $value : 26;
    },
  ) {}
  
  /**
   * Produces an array of menu item data in the order prescribed by WordPress
   * core functions.
   *
   * @param string $format
   *
   * @return array
   */
  public function toArray(string $format = ARRAY_N): array
  {
    if ($format === self::TO_COMPLETE_ARRAY) {
      
      // if the format requested matches our TO_COMPLETE_ARRAY constant, we
      // just call the DataTransferTrait's toArray method (which we renamed
      // when using the trait above).  this returns an array of all initialized
      // properties rather than just the one's that are in the WP_ARGS_ORDER
      // constant.
      
      return $this->traitToArray();
    }
    
    // if we're here, then we want to return an array of the properties listed
    // in the WP_ARGS_ORDER array in the same order as they are in it.  this
    // allows us to use the splat operator elsewhere to send property values
    // stored here as arguments to WP Core's menu and submenu page adders.
    
    $properties = [];
    foreach (static::WP_ARGS_ORDER as $property) {
      $properties[$property] = $this->{$property};
    }
    
    return $format !== ARRAY_A ? array_values($properties) : $properties;
  }
  
  /**
   * Returns true if this menu item is ready to be used by WP Core.
   *
   * @return bool
   */
  public function isComplete(): bool
  {
    // the requirements for a menu item are all of the properties listed in
    // the WP_ARGS_ORDER constant that are not in the OPTIONAL_ARGS one.  as
    // long as all requirements are not empty, we're complete.
    
    $requirements = array_diff(static::WP_ARGS_ORDER, static::OPTIONAL_ARGS);
    return array_all($requirements, fn($req) => !empty($this->$req));
  }
}
