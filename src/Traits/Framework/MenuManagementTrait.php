<?php

namespace Dashifen\WP\Framework\Traits\Framework;

use Closure;
use Dashifen\WP\Framework\Handlers\HandlerException;
use Dashifen\WP\Framework\DataObjects\MenuItems\MenuItem;
use Dashifen\WP\Framework\DataObjects\MenuItems\SubmenuItem;
use Dashifen\WP\Framework\DataObjects\MenuItems\AbstractMenuItem;

trait MenuManagementTrait
{
  /**
   * Adds a top-level Dashboard menu item.
   *
   * @param MenuItem $menuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addMenuPage(MenuItem $menuItem): string
  {
    // given a MenuItem, this attaches it to WP Code.  we have to call the
    // core add_menu_page first because whether or not the item is registered
    // changes the name of the action hook when executing its callback.  so,
    // we call it first, then hook up our menu item, and finally return the
    // results of the addition.
    
    // TODO test if we can just hook and return add_menu_page(...);
    
    $success = add_menu_page(...$menuItem->toArray());
    $this->hookMenuItem($menuItem);
    return $success;
  }
  
  /**
   * Given a menu or submenu item, hook it into the WordPress ecosystem so
   * that, when someone clicks it in the Dashboard, its content is loaded
   * correctly by this Handler.
   *
   * @param AbstractMenuItem $menuItem
   *
   * @return void
   * @throws HandlerException
   */
  private function hookMenuItem(AbstractMenuItem $menuItem): void
  {
    if (!$menuItem->isComplete()) {
      $menuItemData = AbstractMenuItem::TO_COMPLETE_ARRAY
          |> (fn($arrayFormat) => $menuItem->toArray($arrayFormat))
          |> (fn($array) => print_r($array, true));
      
      throw new HandlerException(
        "Attempt to use incomplete menu item:  $menuItemData",
        HandlerException::INCOMPLETE_MENU_ITEM
      );
    }
    
    // WordPress uses the get_plugin_page_hookname function to produce a unique
    // action hook that is executed when a person clicks each menu item.  it's
    // created based on the menu and parent slugs for the item.  we'll call
    // that same function here to produce the hook we need, then we can add it
    // and the menu item's method to this Handler's list of Hooks.
    
    $displayHook = get_plugin_page_hookname($menuItem->menuSlug, $menuItem->parentSlug);
    $this->addAction($displayHook, $menuItem->method);
  }
  
  /**
   * This is and must remain the same signature as the addAction method of the
   * HookingTrait.  Because the prior method relies on that method, we've made
   * it abstract here.  As long as your object uses that trait with this one,
   * or descends from an object that does, you'll be fine.
   *
   * @param string         $hook
   * @param string|Closure $callback
   * @param int            $priority
   * @param int            $arguments
   *
   * @return void
   */
  abstract protected function addAction(string $hook, string|Closure $callback, int $priority = 10, int $arguments = 1): void;
  
  /**
   * Adds a submenu item to a Dashboard menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addSubmenuPage(SubmenuItem $submenuItem): string
  {
    // like the addMenuPage method above, we call our core function first.
    // this time, we call add_submenu_page, but otherwise, we keep the order
    // of our calls similar to the ones in the other method for the same
    // reason.
    
    $success = add_submenu_page(...$submenuItem->toArray());
    $this->hookMenuItem($submenuItem);
    return $success;
  }
  
  /**
   * Adds a submenu item to the core Dashboard menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addDashboardPage(SubmenuItem $submenuItem): string
  {
    // the purpose of this and the subsequent submenu item adders is to
    // provide the core functions, like add_dashboard_page(), which add items
    // in our OOP style.
    
    return $this->addSubmenuPage($submenuItem->setParentSlug('index.php'));
  }
  
  /**
   * Adds a submenu item to the core Posts menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addPostsPage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('edit.php'));
  }
  
  /**
   * Adds a submenu item to the core Media Library menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addMediaPage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('upload.php'));
  }
  
  /**
   * Adds a submenu item to the core Comments menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addCommentsPage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('edit-comments.php'));
  }
  
  /**
   * Adds a submenu item to the core Appearance menu.  This matches core's
   * name for this behavior; the following method matches the on-screen name of
   * the menu item.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addThemePage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('themes.php'));
  }
  
  /**
   * Adds a submenu item to the core Appearance menu.  This matches the
   * on-screen name of the menu item; the prior method matches core's name for
   * this behavior.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addAppearancePage(SubmenuItem $submenuItem): string
  {
    return $this->addThemePage($submenuItem);
  }
  
  /**
   * Adds a submenu item to the core Plugins menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addPluginsPage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('plugins.php'));
  }
  
  /**
   * Adds a submenu item to the core Users menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addUsersPage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('users.php'));
  }
  
  /**
   * Adds a submenu item to the core Tools menu.  This method matches core's
   * name for this behavior; the next method matches the on-screen name of the
   * menu item.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addManagementPage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('tools.php'));
  }
  
  /**
   * Adds a submenu item to the core Tools menu.  This method matches the
   * on-screen name of the menu; the prior one matches core's name for this
   * behavior.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addToolsPage(SubmenuItem $submenuItem): string
  {
    return $this->addManagementPage($submenuItem);
  }
  
  /**
   * Adds a submenu item to the core Settings menu.  This method matches core's
   * name for this behavior; the next one matches the on-screen name of the
   * menu item.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addOptionsPage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('options-general.php'));
  }
  
  /**
   * Adds a submenu item to the core Settings menu.  This method matches the
   * on-screen name of the menu; the prior one matches core's name for this
   * behavior.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addSettingsPage(SubmenuItem $submenuItem): string
  {
    return $this->addOptionsPage($submenuItem);
  }
  
  /**
   * Adds a submenu item to the menu for the specified post type, both core
   * and custom.
   *
   * @param string      $postType
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addPostTypePage(string $postType, SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage(
      $submenuItem->setParentSlug("edit.php?post_type=$postType")
    );
  }
  
  /**
   * Adds a submenu item to the core Pages menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addPagesPage(SubmenuItem $submenuItem): string
  {
    return $this->addPostTypePage("page", $submenuItem);
  }
  
  /**
   * Adds a submenu item to the core Network Admin sites menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addNetworkSitesPage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('sites.php'));
  }
  
  /**
   * Adds a submenu item to the core Network Admin settings menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   * @throws HandlerException
   */
  final public function addNetworkSettingsPage(SubmenuItem $submenuItem): string
  {
    return $this->addSubmenuPage($submenuItem->setParentSlug('settings.php'));
  }
}
