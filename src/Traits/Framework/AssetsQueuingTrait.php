<?php

namespace Dashifen\WP\Framework\Traits\Framework;

use function Dashifen\WP\Framework\removeHttpProtocol;

/**
 * This trait implements a means to register and enqueue script and style
 * assets utilizing WP core functions but doing some extra work to bust caches
 * and simplify code elsewhere by hiding a lot of details herein.  This code is
 * a little messy, but it makes code elsewhere cleaner.
 */
trait AssetsQueuingTrait
{
  /**
   * Registers either a script or a style for later use.
   *
   * @param string           $file
   * @param array            $dependencies
   * @param string|bool|null $finalArg
   * @param string|null      $url
   * @param string|null      $dir
   *
   * @return string
   */
  protected function register(
    string $file,
    array $dependencies = [],
    string|bool|null $finalArg = null,
    ?string $url = null,
    ?string $dir = null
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
   * @param string|null      $url
   * @param string|null      $dir
   * @param bool             $register
   *
   * @return string
   */
  protected function enqueue(
    string $file,
    array $dependencies = [],
    string|bool|null $finalArg = null,
    ?string $url = null,
    ?string $dir = null,
    bool $register = false
  ): string {
    
    // before we do anything else, we might get here after registering an
    // asset.  that means the work below has already been done, and we don't
    // need to do it again.  if this method returns true, then a registered
    // asset has been handled, and we can return.
    
    if ($this->isRegisteredAssetHandled($file)) {
      return $file;
    }
    
    // next, remote assets are handled by a different method below.  so, if
    // this one is stored elsewhere, e.g. a Google font's CSS file, then we'll
    // pass control off other methods.
    
    if ($this->isRemoteAsset($file)) {
      return $this->enqueueRemote($file, $dependencies, $finalArg);
    }
    
    // finally, we know that we have work to do herein.  if either or both
    // of our $url and $dir parameters are null, we set them to the defaults
    // specified by the object that uses this trait.  then we build an array
    // of common arguments to both enqueue functions called below leaving out
    // (for now) the final argument.
    
    $url ??= $this->getAssetUrl();
    $dir ??= $this->getAssetDir();
    $asset = pathinfo($file, PATHINFO_FILENAME);
    $arguments = [$asset, ($url . $file), $dependencies, filemtime($dir . $file)];
    
    // now, we want to either call the enqueue functions for assets or the
    // register ones.  the $register argument will help us out here.  we'll
    // use it to create variable function calls here, which is handy because
    // all four possible functions we could call have the same signature.
    
    if ($this->isScript($file)) {
      
      // the final argument for the script functions is complicated; see the
      // WP docs for more on that.  but for now, if it's not been set by the
      // calling scope, we'll default to true, which puts the script in the
      // footer.
      
      $arguments[] = $finalArg ?? true;
      $function = $register ? 'wp_register_script' : 'wp_enqueue_script';
    } else {
      
      // the final arg for the style functions represents the value of the
      // <link> element's media attribute.  we default to all media, but the
      // calling scope can specify print or screen or whatever.
      
      $arguments[] = $finalArg ?? 'all';
      $function = $register ? 'wp_register_style' : 'wp_enqueue_style';
    }
    
    // finally, we've accumulated all of our function $arguments and identified
    // the function we want to call.  we'll make the variable function call and
    // splat the arguments into it.  then, we return $asset handle in case the
    // calling scope needs it (e.g. to add inline scripts before or after it).
    
    $function(...$arguments);
    return $asset;
  }
  
  /**
   * Handles (i.e. enqueues) previously registered assets.
   *
   * @param string $file
   *
   * @return bool
   */
  protected function isRegisteredAssetHandled(string $file): bool
  {
    // herein, we don't know if $file is a script or a style.  but, because we
    // only want to work with registered assets herein, we can use two core
    // functions to differentiate between them.  we use this tiny array to call
    // the core "is" functions, to identify the type, and then call the correct
    // enqueue function thereafter.  if we don't find a registered asset, we
    // return false below.
    
    $coreFunctions = [
      'wp_script_is' => 'wp_enqueue_script',
      'wp_style_is'  => 'wp_enqueue_style',
    ];
    
    foreach ($coreFunctions as $is => $enqueue) {
      if ($is($file, 'registered')) {
        $enqueue($file);
        return true;
      }
    }
    
    return false;
  }
  
  /**
   * Returns true if this appears to be a remote asset.
   *
   * @param string $file
   *
   * @return bool
   */
  protected function isRemoteAsset(string $file): bool
  {
    // our regex pattern matches both http:// and https:// at the start of our
    // file.  we don't need to escape our slashes because we used tildes to
    // mark the start and end of our regex making things hopefully more
    // readable.
    
    return preg_match('~^https?://~', $file);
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
  protected function enqueueRemote(
    string $file,
    array $dependencies,
    string|bool|null $finalArg = null
  ): string {
    
    // to get here, $file must begin with an HTTP protocol.  but we want to
    // remove it so that we don't try to load an HTTP asset on an HTTPS page
    // or vice versa.  this mix-up is uncommon these days, but it's also easy
    // to avoid.  then, because identifying the filename of a remote asset is
    // hard, we'll just hash it to create our asset handler.  the rest of the
    // code herein is similar to code in enqueue above.  since we can't read
    // the modification time of a remote file, we'll just use the year and
    // month as its "version."
    
    $file = removeHttpProtocol($file);
    $asset = hash('sha256', $file);
    $commonArgs = [$asset, $file, $dependencies, date('Ym')];
    
    // because we're not here to register a script, we only have two possible
    // functions to call.  this simplifies the logic compared to the enqueue
    // method above considerably.  but, the defaults for the final arg remain.
    // see the other method for more information on them.
    
    $this->isScript($file)
      ? wp_enqueue_script(...$commonArgs, args: $finalArg ?? true)
      : wp_enqueue_style(...$commonArgs, media: $finalArg ?? 'all');
    
    return $asset;
  }
  
  /**
   * Returns true if this file appears to be JavaScript or JS-like.
   *
   * @param string $file
   *
   * @return bool
   */
  protected function isScript(string $file): bool
  {
    return preg_match('/\.[cm]?[jt]s$/', $file);
  }
  
  /**
   * Returns the default URL path for a given object's assets.
   *
   * @return string
   */
  abstract protected function getAssetUrl(): string;
  
  /**
   * Returns the default directory path for a given object's assets.
   *
   * @return string
   */
  abstract protected function getAssetDir(): string;
}
