<?php

namespace Dashifen\WP\Handlers\Handlers\Themes;

use Dashifen\WP\Handlers\Handlers\HandlerInterface;
use Dashifen\WP\Handlers\DataObjects\MenuItems\MenuItem;
use Dashifen\WP\Handlers\DataObjects\MenuItems\SubmenuItem;

interface ThemeHandlerInterface extends HandlerInterface
{
  /**
   * Returns information about this theme using wp_get_theme.
   *
   * @param string $datum
   * @param string $default
   *
   * @return string|array|false
   */
  public function getThemeData(string $datum, string $default = ''): string|array|false;
  
  /**
   * Adds a top-level Dashboard menu item.
   *
   * @param MenuItem $menuItem
   *
   * @return string
   */
  public function addMenuPage(MenuItem $menuItem): string;
  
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
