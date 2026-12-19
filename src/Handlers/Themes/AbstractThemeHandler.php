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
   * Registers either a script or a style for later use.
   *
   * @param string           $file
   * @param array            $dependencies
   * @param string|bool|null $finalArg
   * @param string           $url
   * @param string           $dir
   *
   * @return string
   */
  protected function register(
    string $file,
    array $dependencies = [],
    string|bool|null $finalArg = null,
    string $url = "",
    string $dir = ""
  ): string {
    
    // the work of registering an asset is the same as enqueuing one except for
    // the function we call at the end.  so we just pass all of our parameters
    // over to it, but we set the register flag so it knows what we want it to
    // do.
    
    return $this->enqueue(...func_get_args(), register: true);
  }
  
  /**
   * Adds a script or style to the DOM and returns the name by which
   * the file is now known to WordPress.
   *
   * @param string           $file
   * @param array            $dependencies
   * @param string|bool|null $finalArg
   * @param string           $url
   * @param string           $dir
   * @param bool             $register
   *
   * @return string
   */
  protected function enqueue(
    string $file,
    array $dependencies = [],
    string|bool|null $finalArg = null,
    string $url = "",
    string $dir = "",
    bool $register = false
  ): string {
    
    // before we do any other work, we might get here with a previously
    // registered asset.  in that case we can just call an enqueue function
    // with $file as its argument and return early.
    
    foreach (['script', 'style'] as $type) {
      
      // the following statement assigns core function names, like wp_script_is
      // and wp_enqueue_script, to the $is and $enqueue function.  then we can
      // call those functions to see if $file is registered and enqueue it if
      // so.
      
      [$is, $enqueue] = ['wp_' . $type . '_is', 'wp_enqueue_' . $type];
      
      if ($is($file, 'registered')) {
        $enqueue($file);
        return $file;
      }
    }
    
    // if we didn't return in the foreach loop above, then this asset has not
    // yet been registered.  that means we do a bit more work here to get
    // things ready.  first, remote assets (e.g. Google fonts) may begin with
    // an HTTP protocol string.  we'll remove that to force browsers to load
    // remote assets using the same protocol as the rest of the page.  then,
    // if the $file begins the // we assume it's a remote asset and shift
    // control to the next method.
    
    $file = preg_replace('/^https?:/', '', $file);
    
    if (str_starts_with($file, '//')) {
      return $this->enqueueRemote($file, $dependencies, $finalArg);
    }
    
    // if either (or both) of our url or dir parameters is empty, we set it to
    // the stylesheets url or dir as appropriate.  we also make sure that these
    // end in a slash.
    
    $url = trailingslashit(empty($url) ? $this->getStylesheetUrl() : $url);
    $dir = trailingslashit(empty($dir) ? $this->stylesheetDir : $dir);
    
    // the final argument for our $function is either a Boolean or a string
    // for scripts and styles respectively.  if it's null at the moment,
    // we'll default it to the following, but both for that defaulting and
    // below, we need to try and finally differentiate between script and
    // style assets.
    
    $isScript = $this->isScript($file);
    $finalArg ??= $isScript ? true : "all";
    
    // and, now we can enqueue.  we build our function to either register or
    // enqueue a script or a style, and then we call it.  note that we specify
    // the FQDN for the local asset by prefixing the filename with the URL.  we
    // also use the last modified timestamp of the file as our "version" which
    // should force browser to clear their cache of these assets when the file
    // changes.
    
    $function = vsprintf('wp_%s_%s', [
      $register ? 'register' : 'enqueue',
      $isScript ? 'script' : 'style',
    ]);
    
    $asset = pathinfo($file, PATHINFO_FILENAME);
    $function($asset, ($url . $file), $dependencies, filemtime($dir . $file), $finalArg);
    return $asset;
  }
  
  /**
   * Returns true if this file appears to be JavaScript or JS-like.
   *
   * @param string $file
   *
   * @return bool
   */
  private function isScript(string $file): bool
  {
    return preg_match('/\.[cm]?[jt]s$/', $file);
  }
  
  /**
   * Enqueues a remote asset, e.g. a Google font.
   *
   * @param string           $file
   * @param array            $dependencies
   * @param string|bool|null $finalArg
   *
   * @return string
   */
  private function enqueueRemote(string $file, array $dependencies, string|bool|null $finalArg = null): string
  {
    // enqueuing a remote asset is a little easier than the local stuff we
    // handled above.  because it can be hard to impossible to accurately
    // identify the filename of a remote asset with pathinfo(), we'll just hash
    // $file and use that as our asset's name.  then, the rest of what we do
    // here is similar to lines in the prior method, so look there if you're
    // confused.
    
    $asset = md5($file);
    $isScript = $this->isScript($file);
    $function = $isScript ? "wp_enqueue_script" : "wp_enqueue_style";
    $finalArg ??= $isScript ? true : "all";
    
    // and that's it.  we can call our function passing it the values we've
    // identified.  for local assets we use the last modified timestamp of the
    // file as a "version" but here we just use the year and month so that
    // browsers will update their caches periodically but not too often.
    
    $function($asset, $file, $dependencies, date('Ym'), $finalArg);
    return $asset;
  }
  
  /**
   * Enqueues an asset from within a parent theme's folder.  Throws an
   * exception if this is not a child theme.
   *
   * @param string           $file
   * @param array            $dependencies
   * @param string|bool|null $finalArg
   * @param bool             $register
   *
   * @return string
   * @throws HandlerException
   */
  protected function enqueueParent(string $file, array $dependencies = [], string|bool|null $finalArg = null, bool $register = false): string
  {
    if (!is_child_theme()) {
      $themeName = $this->getReflectionMethod('name');
      throw new HandlerException("$themeName is not a child theme.",
        HandlerException::NOT_A_CHILD);
    }
    
    // now that we've confirmed this is a child theme, all we need to do is
    // call the enqueue method above and specify the URI and folder for its
    // parent, the template, so that we override the defaults in that method.
    
    return $this->enqueue($file, $dependencies, $finalArg,
      get_template_directory_uri(), get_template_directory(), $register);
  }/**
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
