<?php

namespace Dashifen\WP\Handlers\Handlers\Themes;

use WP_Theme;
use Dashifen\WP\Handlers\Handlers\AbstractHandler;
use Dashifen\WP\Handlers\Handlers\HandlerException;
use Dashifen\WP\Handlers\DataObjects\MenuItems\MenuItem;
use Dashifen\WP\Handlers\DataObjects\MenuItems\SubmenuItem;
use Dashifen\WP\Handlers\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Handlers\DataObjects\MenuItems\AbstractMenuItem;
use Dashifen\WP\Handlers\Hooks\Collection\Factory\HookCollectionFactoryInterface;

abstract class AbstractThemeHandler extends AbstractHandler implements ThemeHandlerInterface
{
  // for all three of these properties, we "lazy-set" them.  the first time
  // something requests them, they'll be unset.  so, the ? side of the ternary
  // statement will execute both setting the property and returning the value
  // of that assignment by side effect.  thereafter, it's set, so it's simply
  // returns.
  
  protected(set) string $stylesheetUrl {
    get => !isset($this->stylesheetUrl)
      ? ($this->stylesheetUrl = get_stylesheet_directory_uri())
      : $this->stylesheetUrl;
  }
  
  // notice that we rtrim the stylesheet directory.  that's the way that core
  // does it, too.  but just in case that changes -- and because it makes it
  // clear herein what's happening without having to look at the core files --
  // we've made it explicit here.
  
  protected(set) string $stylesheetDir {
    get => !isset($this->stylesheetDir)
      ? ($this->stylesheetDir = rtrim(get_stylesheet_directory(), '/'))
      : $this->stylesheetDir;
  }
  
  protected WP_Theme $themeData {
    get => !isset($this->themeData)
      ? ($this->themeData = wp_get_theme())
      : $this->themeData;
  }
  
  /**
   * AbstractHandler constructor.
   *
   * @param HookFactoryInterface|null           $hookFactory
   * @param HookCollectionFactoryInterface|null $hookCollectionFactory
   */
  public function __construct(
    ?HookFactoryInterface $hookFactory = null,
    ?HookCollectionFactoryInterface $hookCollectionFactory = null
  ) {
    parent::__construct($hookFactory, $hookCollectionFactory);
  }
  
  /**
   * Returns information about this theme using wp_get_theme.
   *
   * @param string $datum
   * @param string $default
   *
   * @return string|array|false
   */
  public function getThemeData(string $datum, string $default = ''): string|array|false
  {
    // the purpose of this method is to allow the calling scope to use either
    // capitalized or lower-case $datum strings.  core wants capitalized ones,
    // but frankly, Dash thinks that's weird.  this method also allows for a
    // default value which could be useful in some circumstances.  the WP_Theme
    // get method returns false if it couldn't find $datum; that's when we use
    // $default.
    
    $value = $this->themeData->get(ucfirst($datum));
    return $value === false ? $default : $value;
  }
  
  /**
   * Adds a top-level Dashboard menu item.
   *
   * @param MenuItem $menuItem
   *
   * @return string
   * @throws HandlerException
   */
  public function addMenuPage(MenuItem $menuItem): string
  {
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
   * Adds a submenu item to a Dashboard menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addSubmenuPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Dashboard menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addDashboardPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Posts menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addPostsPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Media Library menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addMediaPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Comments menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addCommentsPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Appearance menu.  This matches core's
   * name for this behavior; the following method matches the on-screen name of
   * the menu item.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addThemePage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Appearance menu.  This matches the
   * on-screen name of the menu item; the prior method matches core's name for
   * this behavior.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addAppearancePage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Plugins menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addPluginsPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Users menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addUsersPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Tools menu.  This method matches core's
   * name for this behavior; the next method matches the on-screen name of the
   * menu item.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addManagementPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Tools menu.  This method matches the
   * on-screen name of the menu; the prior one matches core's name for this
   * behavior.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addToolsPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Settings menu.  This method matches core's
   * name for this behavior; the next one matches the on-screen name of the
   * menu item.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addOptionsPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Settings menu.  This method matches the
   * on-screen name of the menu; the prior one matches core's name for this
   * behavior.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addSettingsPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the menu for the specified post type, both core
   * and custom.
   *
   * @param string      $postType
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addPostTypePage(string $postType, SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Pages menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addPagesPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Network Admin sites menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addNetworkSitesPage(SubmenuItem $submenuItem): string;
  
  /**
   * Adds a submenu item to the core Network Admin settings menu.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addNetworkSettingsPage(SubmenuItem $submenuItem): string;
}
