<?php

namespace Dashifen\WP\Framework\Traits\Framework;

trait InitializationTrait
{
  /**
   * This private static array means that there's only one for all extensions
   * of whatever object uses this trait.  That allows us to make sure that we
   * don't re-initialize an object by keeping a list of the objects we've
   * already seen by adding them to it after we call their initialization
   * method.  We make static class names the keys of this array so the lookup
   * is O(1).
   *
   * @var array
   */
  private static array $initialized = [];
  
  /**
   * Confirms that this Handler has not been initialized before executing the
   * abstract protected doInitialization method.
   *
   * @return void
   */
  final public function initialize(): void
  {
    if (isset(self::$initialized[static::class])) {
      return;
    }
    
    // now we call the initialization method that extensions are required to
    // implement because it's abstract.  when it completes, we indicate that
    // this static::class has been initialized.  we do it after we get back
    // here just in case there's something that interrupts the initialization
    // but not the HTTP response (which is very unlikely).
    
    $this->initialization();
    self::$initialized[static::class] = true;
  }
  
  /**
   * Uses addAction and/or addFilter to attach protected methods of this object
   * to the ecosystem of WordPress action and filter hooks.
   *
   * @return void
   */
  abstract protected function initialization(): void;
}
