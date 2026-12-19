<?php

namespace Dashifen\WP\Handlers\Handlers\Plugins;

use Dashifen\Repository\RepositoryException;
use Dashifen\WP\Handlers\Handlers\HandlerException;
use Dashifen\WP\Handlers\DataTransferObjects\MenuItems\MenuItem;
use Dashifen\WP\Handlers\DataTransferObjects\MenuItems\SubmenuItem;
use Dashifen\WP\Handlers\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Handlers\Handlers\Themes\AbstractThemeHandler;
use Dashifen\WP\Handlers\DataTransferObjects\MenuItems\MenuItemException;
use Dashifen\WP\Handlers\Hooks\Collection\Factory\HookCollectionFactoryInterface;

/**
 * Class AbstractPluginHandler
 *
 * Note that this object extends the AbstractThemeHandler and not the more
 * general AbstractHandler.  This is because plugins may still need to know
 * about the theme's directory and URL and because we can extend the theme's
 * enqueue() method to work with our plugin assets with this extension as
 * well.
 *
 * @package Dashifen\WP\Handlers\Handlers\Plugins
 */
abstract class AbstractPluginHandler extends AbstractThemeHandler implements PluginHandlerInterface
{
  protected array $pluginData;
  protected string $pluginDir = "";
  protected string $pluginUrl = "";
  protected ?string $pluginFilename = "";
  private string $pluginId = "";
  
  /**
   * AbstractPluginHandler constructor.
   *
   * @param HookFactoryInterface|null           $hookFactory
   * @param HookCollectionFactoryInterface|null $hookCollectionFactory
   *
   * @throws HandlerException
   */
  public function __construct(
    ?HookFactoryInterface $hookFactory = null,
    ?HookCollectionFactoryInterface $hookCollectionFactory = null
  ) {
    parent::__construct($hookFactory, $hookCollectionFactory);
    
    if (!property_exists($this, 'handler')) {
      
      // both plugin handlers and agents extend this object, but the
      // latter are linked to their handler via the handler property.
      // since agents are a part of a plugin while a handler is the core
      // of one, we only want to do the following three setup steps for
      // handlers.  thus, if we're in here, there wasn't a handler
      // property which means we're not an agent and, therefore, we're
      // a handler!
      
      $this->setPluginId();
      $this->setPluginFilename();
      $this->setPluginDirectories();
    }
  }
  
  /**
   * setPluginId
   *
   * Sets the plugin ID property.
   *
   * @return void
   */
  protected function setPluginId(): void
  {
    // by default, the plugin ID is just the sha1 hash of its name.  this
    // should be good enough for our purposes.  in the unlikely event of a
    // collision, things might begin to break down pretty quickly, though,
    // so a programmer can override this method if they need to.
    
    $this->pluginId = sha1(static::class);
  }
  
  /**
   * setPluginFilename
   *
   * Given a backtrace of the call stack that lead us here, identify the
   * plugin definition file within that stack.  Note:  it may reside in a
   * different folder from the one we identify using getCurrentDirectory.
   *
   * @param array|null $backtrace
   *
   * @return void
   * @throws HandlerException
   */
  protected function setPluginFilename(?array $backtrace = null): void
  {
    // because looping over the backtrace and opening files to check for
    // the WP plugin header is an expensive prospect, we may have cached
    // the filename that we previously identified in the database.  we'll
    // try to rely on that and only do the more expensive search when we
    // absolutely have to.
    
    $this->pluginFilename = $this->maybeGetPluginFilename();
    
    if (is_null($this->pluginFilename)) {
      if (is_null($backtrace)) {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
      }
      
      $this->pluginFilename = $this->findPluginFilename($backtrace);
      $this->cachePluginFilename();
      
      // typically, a plugin should not remove options when deactivating,
      // but because we will have cached a few options related to this
      // plugin we'll want to clean them up when we deactivate.  they'll
      // be recreated if it's reactivated so it's not such a big deal
      // this time.
      
      $this->registerDeactivationHook('uncachePluginFilename');
    }
  }
  
  /**
   * maybeGetPluginFilename
   *
   * Returns a previously cached plugin filename or null if it's too old to
   * use or doesn't exist.
   *
   * @return string|null
   */
  private function maybeGetPluginFilename(): ?string
  {
    // if the last time that we stored our plugin filename is before the
    // last time that our plugin class file was modified, then we're going
    // to force this system to re-identify the plugin filename in case the
    // larger structure of the plugin changed, too.  otherwise, we just
    // return our cache or null if the cache is empty.
    
    $lastFileMod = filemtime($this->handlerReflection->getFileName());
    $timestamp = get_option($this->pluginId . '-pluginFilenameTimestamp', 0);
    
    return $timestamp > $lastFileMod
      ? get_option($this->pluginId . '-pluginFilename', null)
      : null;
  }
  
  /**
   * findPluginFilename
   *
   * Searches through a call stack backtrace looking for the file that
   * defines our plugin using the WP plugin header.
   *
   * @param array $backtrace
   *
   * @return string
   * @throws HandlerException
   */
  private function findPluginFilename(array $backtrace): string
  {
    // we assume that backtrace is the output of the debug_backtrace
    // function.  if it's anything else, this probably won't work.  the
    // backtrace lists the files through which the PHP interpreter moved
    // to get us to this point.  the file with the WP plugin header must be
    // in there somewhere.  we loop over our backtrace and analyze files
    // until we find it.
    
    foreach ($backtrace as $trace) {
      $file = $trace['file'] ?? false;
      if ($file && $this->isPluginFile($file)) {
        
        // if we're all the way in here, we've found our plugin
        // definition file.  WordPress wants our plugin's filename to
        // the directory in which it can be found followed by the
        // actual filename.  to build a string that is <dir>/<filename>
        // we break up $file by the directory separator, slice off the
        // last two items, and then join them with an forward slash.
        // we do all this and return it to our calling scope.
        
        $pathParts = explode(DIRECTORY_SEPARATOR, $file);
        $filenameParts = array_slice($pathParts, -2);
        return join('/', $filenameParts);
      }
    }
    
    // if we make it here, then we somehow traveled all the way through our
    // backtrace and did not find our plugin filename.  this shouldn't
    // happen, but if it does, we'll throw an Exception and hope the
    // programmer can fix it.
    
    throw new HandlerException('Unable to identify plugin file');
  }
  
  /**
   * isPluginFile
   *
   * Checks within $file to see if it has the WordPress plugin header
   * comment.
   *
   * @param string $file
   *
   * @return bool
   */
  private function isPluginFile(string $file): bool
  {
    // just in case the core get_plugin_data function has not yet been loaded,
    // and it probably hasn't, then we include it here.  once we have it at our
    // disposal, we run it using our parameter.  if $file represents a plugin
    // file, then it'll have a Name in it; we can't rely on other fields since
    // it's the only required "field" in the plugin header.  so, if we have a
    // non-empty name, this must be our plugin file.
    
    if (!function_exists('get_plugin_data')) {
      require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    
    // with WP 6.7, the get_plugin_data function can be used prior to the init
    // action, but if it is, it cannot use the i18n capabilities because it
    // creates a warning.  so, we've added a second false argument to prevent
    // this which turns off the translation capabilities.  since all we're
    // testing here is the existence of a name, it doesn't matter what language
    // it's in.
    
    return (get_plugin_data($file, false, false)['Name'] ?? '') !== '';
  }
  
  /**
   * cachePluginFilename
   *
   * Stores the identified plugin filename in the database along with the
   * current timestamp so we can tell if it might be out of date later.
   *
   * @return void
   */
  private function cachePluginFilename(): void
  {
    // we set the autoload flag for these options to true so that they're
    // selected along with the other autoloaded options.  since they'll be
    // needed every time the plugin is needed, we save database query time
    // by doing so.
    
    update_option($this->pluginId . '-pluginFilename', $this->pluginFilename, true);
    update_option($this->pluginId . '-pluginFilenameTimestamp', time(), true);
  }
  
  /**
   * uncachePluginFilename
   *
   * Hooked to the deactivation action, this method simply removes the data
   * that we cached above.  this one is protected because it becomes a
   * callback during this handler's deactivation hook.
   *
   * @return void
   */
  protected function uncachePluginFilename(): void
  {
    delete_option($this->pluginId . '-pluginFilenameTimestamp');
    delete_option($this->pluginId . '-pluginFilename');
  }
  
  /**
   * setPluginDirectories
   *
   * Sets the plugin dir and plugin url properties using the plugin filename.
   *
   * @return void
   */
  protected function setPluginDirectories(): void
  {
    // the plugin filename is in the form of dir/file where the file is the
    // one that contains the WP plugin header.  so, that's the directory we
    // need to add to the WP_PLUGIN_DIR and WP_PLUGIN_URL constants so that
    // this handler (and its agents) can reference files within its scope.
    
    $slashLoc = strpos($this->pluginFilename, '/');
    $directory = substr($this->pluginFilename, 0, $slashLoc);
    
    // MU and non-MU plugins are in different folders.  in order to provide
    // handlers for both, we use the following methods to get the WP folders
    // in which these two types of plugins reside.  then, we extend this object
    // to create an AbstractMustUsePluginHandler that overrides them for MU
    // plugins to use.
    
    $this->pluginDir = wp_normalize_path($this->getWPPluginDir() . '/' . $directory);
    $this->pluginUrl = wp_normalize_path($this->getWPPluginUrl() . '/' . $directory);
    
    // we'll remove the HTTP protocol from our URL so that assets enqueued
    // by this object are included into the DOM using the same protocol as
    // the original HTTP request.  this avoids any mixed HTTP vs. HTTPS
    // warnings that a browser might have otherwise thrown.
    
    $this->pluginUrl = (string) preg_replace('/^https?:/', '', $this->pluginUrl);
  }
  
  /**
   * getWPPluginDir
   *
   * Returns the path to the WP plugin directory using the WP_PLUGIN_DIR
   * constant.
   *
   * @return string
   */
  protected function getWPPluginDir(): string
  {
    return WP_PLUGIN_DIR;
  }
  
  /**
   * getWPPluginUrl
   *
   * Returns the URL for the WP plugin directory using the WP_PLUGIN_URL
   * constant.
   *
   * @return string
   */
  protected function getWPPluginUrl(): string
  {
    return WP_PLUGIN_URL;
  }
  
  /**
   * getPluginFilename
   *
   * Returns the WP-style plugin filename which is <dir>/<file> for the file
   * in which the WP plugin header is located.
   *
   * @param bool $withoutDir
   *
   * @return string
   */
  public function getPluginFilename(bool $withoutDir = false): string
  {
    // as noted above, our plugin filename property is in the format of
    // <dir>/<file>.  that's the way WordPress identifies plugins, so that's
    // the default return value of this method.  however, if the without dir
    // flag is set, we chop off the directory part and just return <file>.
    
    return $withoutDir
      ? substr($this->pluginFilename, strpos($this->pluginFilename, '/') + 1)
      : $this->pluginFilename;
  }
  
  /**
   * getPluginFilenameWithoutDirectory
   *
   * A convenience method that calls getPluginFilename and passes it a true
   * flag.  This helps make code utilizing this object a little more self-
   * explanatory.
   *
   * @return string
   */
  public function getPluginFilenameWithoutDirectory(): string
  {
    return $this->getPluginFilename(true);
  }
  
  
  /**
   * getPluginDir
   *
   * Returns the path to the directory containing this plugin.
   *
   * @return string
   */
  public function getPluginDir(): string
  {
    return $this->pluginDir;
  }
  
  /**
   * getPluginUrl
   *
   * Returns the path to the URL for the directory containing this plugin.
   *
   * @return string
   */
  public function getPluginUrl(): string
  {
    return $this->pluginUrl;
  }
  
  /**
   * getPluginData
   *
   * Returns information about this plugin internally using the WP Core
   * get_plugin_data function.
   *
   * @param string $datum
   * @param string $default
   *
   * @return string
   */
  public function getPluginData(string $datum, string $default = ''): string
  {
    if (!isset($this->pluginData)) {
      $this->pluginData = get_plugin_data($this->getWPPluginDir() . '/' . $this->getPluginFilename());
    }
    
    // we'll see if $datum is in our plugin data directly.  but, the array
    // likes capitalized indices and maybe the average human doesn't know that.
    // so, if we can't find it right away, we try capitalizing it.  if we still
    // can't find it, then we just return our default.
  
    return (string) ($this->pluginData[$datum]
      ?? $this->pluginData[ucfirst($datum)]
      ?? $default);
  }
  
  /**
   * enqueue
   *
   * Adds a script or style to the DOM and returns the name by which
   * the file is now known to WordPress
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
  protected function enqueue(string $file, array $dependencies = [], $finalArg = null, string $url = "", string $dir = "", bool $register = false): string
  {
    // our parent's enqueue function enqueues things that are in the
    // stylesheet's directory.  but that won't work for plugins.  we'll set
    // different defaults for our url and dir parameters and then pass them
    // to our parent's function as follows.
    
    if (empty($url)) {
      $url = $this->getPluginUrl();
    }
    
    if (empty($dir)) {
      $dir = $this->getPluginDir();
    }
    
    return parent::enqueue($file, $dependencies, $finalArg, $url, $dir, $register);
  }
  
  /**
   * registerActivationHook
   *
   * Hooks the method provided to the WordPress ecosystem so that the method
   * is executed when this plugin is activated.
   *
   * @param string $method
   *
   * @return string
   * @throws HandlerException
   */
  public function registerActivationHook(string $method): string
  {
    // WordPress's register_activation_hook() function simply attaches a
    // "normal" callable to the activate_<plugin-filename> hook.  so, all
    // we need to do here is perform that hook in the way that works for
    // our Handler objects.
    
    return $this->addAction('activate_' . $this->getPluginFilename(), $method);
  }
  
  /**
   * registerDeactivationHook
   *
   * Hooks the method provided to the WordPress ecosystem so that the method
   * is executed when this plugin is deactivated.
   *
   * @param string $method
   *
   * @return string
   * @throws HandlerException
   */
  public function registerDeactivationHook(string $method): string
  {
    return $this->addAction('deactivate_' . $this->getPluginFilename(), $method);
  }
}
