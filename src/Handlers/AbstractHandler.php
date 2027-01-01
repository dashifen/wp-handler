<?php

namespace Dashifen\WP\Framework\Handlers;

use Dashifen\WP\Debugging\WPDebuggingTrait;
use Dashifen\WP\Framework\Hooks\Factory\HookFactory;
use Dashifen\WP\Framework\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Framework\Traits\Framework\HookManagementTrait;
use Dashifen\WP\Framework\Traits\Framework\InitializationTrait;
use Dashifen\WP\Framework\Traits\Framework\AgentCollectionTrait;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactory;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactoryInterface;

abstract class AbstractHandler implements HandlerInterface
{
  use AgentCollectionTrait, HookManagementTrait, InitializationTrait,
    WPDebuggingTrait;
  
  /**
   * The abstract handler constructor promotes each of its parameters to
   * properties using setters to use objects sent here from the calling scope
   * or the baseline factories by default.  Because the properties we set
   * herein are declared in the hook management trait, we cannot promote our
   * parameters; instead, we set our properties explicitly in the method body.
   *
   * @param HookFactoryInterface|null           $hookFactory
   * @param HookCollectionFactoryInterface|null $hookCollectionFactory
   */
  public function __construct(
    ?HookFactoryInterface $hookFactory = null,
    ?HookCollectionFactoryInterface $hookCollectionFactory = null
  ) {
    $this->hookFactory = $hookFactory ?? new HookFactory;
    $this->hookCollectionFactory = $hookCollectionFactory ?? new HookCollectionFactory;
    $this->hookCollection = $this->hookCollectionFactory->produceHookCollection();
  }
  
  /**
   * Returns the name of this object using the late-static binding so it'll
   * return the name of the concrete handler, not simply "AbstractHandler."
   * This fulfills the Stringable interface that the HandlerInterface extends.
   *
   * @return string
   */
  public function __toString(): string
  {
    return static::class;
  }
}
