<?php

namespace Dashifen\WP\Handlers\Handlers\Themes;

use Dashifen\WP\Handlers\Handlers\HandlerInterface;
use Dashifen\WP\Handlers\DataTransferObjects\MenuItems\MenuItem;
use Dashifen\WP\Handlers\DataTransferObjects\MenuItems\SubmenuItem;

/**
 * Interface HandlerInterface
 *
 * @package Dashifen\WP\Handlers\Handlers\Themes
 */
interface ThemeHandlerInterface extends HandlerInterface
{
  /**
   * getUrl
   *
   * Returns the URL that corresponds to the folder in which this Handler
   * is located.
   *
   * @return string
   */
  public function getStylesheetUrl(): string;
  
  /**
   * getDir
   *
   * Returns the filesystem path to the folder in which this Handler
   * is located.
   *
   * @return string
   */
  public function getStylesheetDir(): string;
  
  /**
   * getThemeData
   *
   * Returns information about this theme as per the information retrievable
   * by the wp_get_theme stuff.
   *
   * @param string $datum
   * @param string $default
   *
   * @return string
   */
  public function getThemeData(string $datum, string $default = ''): string;
  
  /**
   * addMenuPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param MenuItem $menuItem
   *
   * @return string
   */
  public function addMenuPage(MenuItem $menuItem): string;
  
  /**
   * wpAddMenuPage
   *
   * This function calls the prior one by constructing a MenuItem object
   * first and then calling the other one.  The purpose of this is to provide
   * a method with the same arguments as the core add_menu_page() function for
   * those that don't want to manage their own MenuItem objects.
   *
   * @param string   $pageTitle
   * @param string   $menuTitle
   * @param string   $capability
   * @param string   $menuSlug
   * @param string   $method
   * @param string   $iconUrl
   * @param int|null $position
   *
   * @return mixed
   */
  public function wpAddMenuPage(string $pageTitle, string $menuTitle, string $capability, string $menuSlug, string $method, string $iconUrl = "", ?int $position = null);
  
  /**
   * addSubmenuPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addSubmenuPage(SubmenuItem $submenuItem): string;
  
  /**
   * wpAddSubmenuPage
   *
   * Like the wpAddMenuPage, this method provides the means to add a submenu
   * item with arguments that match the WordPress world for those who don't
   * want to manage their own SubmenuItem objects.
   *
   * @param string $parentSlug
   * @param string $pageTitle
   * @param string $menuTitle
   * @param string $capability
   * @param string $menuSlug
   * @param string $method
   *
   * @return string
   */
  public function wpAddSubmenuPage(string $parentSlug, string $pageTitle, string $menuTitle, string $capability, string $menuSlug, string $method): string;
  
  /**
   * addDashboardPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addDashboardPage(SubmenuItem $submenuItem): string;
  
  /**
   * addPostsPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addPostsPage(SubmenuItem $submenuItem): string;
  
  /**
   * addMediaPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addMediaPage(SubmenuItem $submenuItem): string;
  
  /**
   * addCommentsPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addCommentsPage(SubmenuItem $submenuItem): string;
  
  /**
   * addThemePage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addThemePage(SubmenuItem $submenuItem): string;
  
  /**
   * addAppearancePage
   *
   * A wrapper for the addThemePage function because the name of the WP
   * Dashboard menu item is "appearance" and not "theme."
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addAppearancePage(SubmenuItem $submenuItem): string;
  
  /**
   * addPluginsPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addPluginsPage(SubmenuItem $submenuItem): string;
  
  /**
   * addUsersPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addUsersPage(SubmenuItem $submenuItem): string;
  
  /**
   * addManagementPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addManagementPage(SubmenuItem $submenuItem): string;
  
  /**
   * addToolsPage
   *
   * A wrapper for the addManagementPage method because this one includes the
   * name of the menu item in the Dashboard to which this submenu item would be
   * added.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addToolsPage(SubmenuItem $submenuItem): string;
  
  /**
   * addOptionsPage
   *
   * A wrapper for the WordPress core function of similar name that registers
   * the callback function as a Hook.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addOptionsPage(SubmenuItem $submenuItem): string;
  
  /**
   * addSettingsPage
   *
   * A wrapper for the addOptionsPage method because this one includes the
   * name of the menu item in the Dashboard to which this submenu item would be
   * added.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addSettingsPage(SubmenuItem $submenuItem): string;
  
  /**
   * addPostTypePage
   *
   * A convenience function that allows for easier registration of submenu
   * pages within the menu for a custom post type.
   *
   * @param string      $postType
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addPostTypePage(string $postType, SubmenuItem $submenuItem): string;
  
  /**
   * addPagesPage
   *
   * A wrapper for the addPostTypePage that specifically adds a submenu item
   * to the Pages menu since that's a standard CPT within WordPress.
   *
   * @param SubmenuItem $submenuItem
   *
   * @return string
   */
  public function addPagesPage(SubmenuItem $submenuItem): string;
}
