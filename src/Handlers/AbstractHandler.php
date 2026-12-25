<?php

namespace Dashifen\WP\Framework\Handlers;

use Closure;
use ReflectionClass;
use ReflectionMethod;
use ReflectionFunction;
use ReflectionException;
use Dashifen\WP\Debugging\WPDebuggingTrait;
use Dashifen\WP\Framework\Hooks\Factory\HookFactory;
use Dashifen\WP\Framework\Hooks\Factory\HookFactoryInterface;
use Dashifen\WP\Framework\Hooks\Collection\HookCollectionInterface;
use Dashifen\WP\Framework\Agents\Collection\AgentCollectionInterface;
use Dashifen\WP\Framework\Agents\Collection\AgentCollectionException;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactory;
use Dashifen\WP\Framework\Hooks\Collection\Factory\HookCollectionFactoryInterface;
use Dashifen\WP\Framework\Agents\Collection\Factory\AgentCollectionFactoryInterface;

abstract class AbstractHandler implements HandlerInterface
{
  use WPDebuggingTrait;
  
  protected(set) HookCollectionInterface $hookCollection;
  protected(set) AgentCollectionInterface $agentCollection;
  
  // our reflection is protected because extensions might want to use it.  the
  // first time we try to get it, it'll be unset causing the ternary statement
  // to execute the ? clause both setting and returning the reflection.  after
  // that, it'll execute the : clause.
  
  protected ReflectionClass $handlerReflection {
    get => !isset($this->handlerReflection)
      ? ($this->handlerReflection = new ReflectionClass($this))
      : $this->handlerReflection;
  }
  
  // we'll similarly "lazy load" our reflection methods, but these are private
  // because this is where we check for method validity. when we need them the
  // first time, we use the reflection to get the object's public and protected
  // methods, i.e. the ones that are viable callbacks in our setup. then, we
  // create a map of method names to the ReflectionMethod objects themselves
  // for later review.
  
  private array $reflectionMethods {
    get {
      if (!isset($this->reflectionMethods)) {
        $methods = $this->handlerReflection->getMethods(
          ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PROTECTED
        );
        
        $this->reflectionMethods = [];
        foreach ($methods as $method) {
          
          // getMethods will include magic methods, like __construct and
          // __call.  therefore, we just skip any methods here that start with
          // two underscores.
          
          $methodName = $method->getName();
          if (!str_starts_with($methodName, '__')) {
            $this->reflectionMethods[$methodName] = $method;
          }
        }
      }
      
      return $this->reflectionMethods;
    }
  }
  
  // this array is static, i.e. there can be only one of them, and it's
  // private, so it'll only exist in this scope.  for more information, see the
  // explanation in the final, public initialize method below.
  
  private static array $initialized = [];
  
  /**
   * AbstractHandler constructor.
   *
   * @param HookFactoryInterface|null           $hookFactory
   * @param HookCollectionFactoryInterface|null $hookCollectionFactory
   */
  public function __construct(
    protected(set) ?HookFactoryInterface $hookFactory = null {
      
      // in the vast majority of cases, the baseline HookFactory object is what
      // we're going to need.  but, the use of null coalescing operator will
      // preserve an alternate factory if $value isn't null and default to the
      // baseline if its.
      
      set => $value ?? new HookFactory;
    },
    ?HookCollectionFactoryInterface $hookCollectionFactory = null
  ) {
    
    // like the hook factory, the baseline HookCollectionFactory is probably
    // sufficient.  so, a similar use of the null coalescing operator as in the
    // setter above allows use to use either the parameter or the baseline to
    // produce our hook collection.  once we produce that collection, we don't
    // need the factory anymore.
    
    $this->hookCollection = ($hookCollectionFactory ?? new HookCollectionFactory)
      ->produceHookCollection();
  }
  
  /**
   * Confirms the method being called is hooked and calls it if so.
   *
   * @param string $method
   * @param array  $arguments
   *
   * @return mixed
   * @throws HandlerException
   */
  public function __call(string $method, array $arguments)
  {
    // getting here should only happen via WordPress callbacks and only for
    // MethodHooks;  closures aren't a part of an object so they won't ever get
    // called like this.  once we get here, we want to see if there's a method
    // in our hook collection that corresponds to this action and priority.
    
    $action = current_action();
    
    if (empty($action)) {
      throw new HandlerException(
        "Unable to determine action/filter at which $method was called",
        HandlerException::INAPPROPRIATE_CALL
      );
    }
    
    $priority = has_filter($action, [$this, $method]);
    $hookIndex = $this->hookFactory->produceHookIndex($action, $this, $method, $priority);
    if (!$this->hookCollection[$hookIndex]) {
      
      // if we're in here, then we don't have a Hook that exactly matches this
      // method, action, and priority combination.  since we're about to crash
      // out of things anyway, we'll see if we can help the programmer identify
      // the problem.
      
      foreach ($this->hookCollection as $hook) {
        if ($hook->method === $method) {
          
          // well, we just found a hook using this method, so the problem
          // must be that we're at the wrong action or priority.  let's see
          // which it is.
          
          if ($hook->hook !== $action) {
            throw new HandlerException("$method is hooked, but not via $action",
              HandlerException::INAPPROPRIATE_CALL);
          }
          
          if ($hook->priority !== $priority) {
            throw new HandlerException("$method is hooked, but not at $priority",
              HandlerException::INAPPROPRIATE_CALL);
          }
        }
        
        // if we looped over all of our hooked methods and never threw any of
        // the above exceptions, then the only remaining option is that the
        // method was never hooked the first place.  we have an exception for
        // that, too.
        
        throw new HandlerException("Unhooked method: $method.",
          HandlerException::UNHOOKED_METHOD);
      }
    }
    
    // in keeping with WP Core's WP_Hook::apply_filters method, we want to
    // remove any extra arguments before passing them over.  this is not
    // likely too problematic unless we have a variadic method that might
    // do something to/with unexpected parameters.  so, before we call our
    // method, we use array_slice to remove extra arguments.
    
    $hook = $this->hookCollection[$hookIndex];
    $arguments = array_slice($arguments, 0, $hook->argumentCount);
    return $this->{$method}(...$arguments);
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
  
  /**
   * Confirms that this Handler has not been initialized before executing the
   * abstract protected doInitialization method.
   *
   * @return void
   */
  final public function initialize(): void
  {
    // the private, static $initialized array property keeps a list of the
    // handlers and agents that have been initialized.  we use the class's name
    // as the keys for the array so we can do an O(1) lookup.  so, if we find
    // the static::class name in the array, we simply return.
    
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
  
  /**
   * Given an agent collection factory, produces an agent collection and
   * saves it in our properties.
   *
   * @param AgentCollectionFactoryInterface $agentCollectionFactory
   *
   * @return void
   * @throws AgentCollectionException
   */
  public function setAgentCollection(AgentCollectionFactoryInterface $agentCollectionFactory): void
  {
    // at first glance, it appears as if we could have created a property
    // setter for our agent collection.  but, the factory that produces our
    // agents needs to know the handler that manages them.  that's why this
    // method exists:  to tell the factory about $this object.
    
    $this->agentCollection = $agentCollectionFactory->produceAgentCollection($this);
  }
  
  /**
   * This is merely an opinionated suggestion for how a Handler with Agents
   * might initialize them.  Concrete extensions of this object are free to
   * use, extend, or ignore this one as they see fit.
   *
   * @return void
   */
  protected function initializeAgents(): void
  {
    // our agent collection implements the IteratorAggregate interface so we
    // can use a foreach to loop over each of the Agents that it has set within
    // it's internal array.  then, we just call their initialize methods
    // in sequence.
    
    if (isset($this->agentCollection)) {
      foreach ($this->agentCollection as $agent) {
        $agent->initialize();
      }
    }
  }
  
  /**
   * Passes its arguments to add_action() and adds a Hook to our collection.
   *
   * @param string         $hook
   * @param string|Closure $callback
   * @param int            $priority
   * @param int            $arguments
   *
   * @return void
   * @throws HandlerException
   */
  protected function addAction(string $hook, string|Closure $callback, int $priority = 10, int $arguments = 1): void
  {
    $this->registerHook($hook, $callback, $priority, $arguments, 'add_action');
  }
  
  /**
   * Adds a hook to our collection and calls the WP Core $function.
   *
   * @param string         $hook
   * @param string|Closure $callback
   * @param int            $priority
   * @param int            $arguments
   * @param string         $function
   *
   * @return void
   * @throws HandlerException
   */
  protected function registerHook(string $hook, string|Closure $callback, int $priority, int $arguments, string $function): void
  {
    $this->validateCallback($callback, $arguments);
    
    // we add a hook to our collection described by the first four parameters.
    // the index our factory produces uses those parameters to produce a unique
    // index that we can also re-create if we need to.  then, the factory will
    // also produce a hook for us which we add to our collection.
    
    $hookIndex = $this->hookFactory->produceHookIndex($hook, $this, $callback, $priority);
    $hookObject = $this->hookFactory->produceHook($hook, $this, $callback, $priority, $arguments);
    $this->hookCollection[$hookIndex] = $hookObject;
    
    // that records our hook so that the __call method knows WP core is allowed
    // to use it.  now we have to attach it to WP core so it knows to use it.
    // if $callback is a string, we know it's a method of this object due to
    // the tests we ran above.  we'll produce an [object, method] callable for
    // it.
    
    if (is_string($callback)) {
      $callback = [$this, $callback];
    }
    
    // $function is either add_action or add_filter.  luckily, they both have
    // the same signature, so we can call them as follows.  in fact, the core
    // add_action function simply calls add_filter, but we'll keep the things
    // separate here just in case that changes.
    
    $function($hook, $callback, $priority, $arguments);
  }
  
  /**
   * isValidCallback
   *
   * Given a callback, returns true if it's callable and if the number
   * of arguments we're going to pass it is greater than or equal to the
   * number of its required parameters.
   *
   * @param string|Closure $callback
   * @param int            $arguments
   *
   * @return true
   * @throws HandlerException
   */
  protected function validateCallback(string|Closure $callback, int $arguments): true
  {
    try {
      
      // if $callback is a string, then it must be a method name.  we'll get
      // confirm that in getReflectionMethod below.  otherwise, it's a Closure
      // we'll make a ReflectionFunction here so both "sides" of our ternary
      // statement result in reflection objects that have a method that counts
      // the number of its required parameters.  with it, we double-check that
      // $arguments is not less than that count, or we won't be able to call it
      // without a PHP fatal error.
      
      $reflection = is_string($callback)
        ? $this->getReflectionMethod($callback)
        : new ReflectionFunction($callback);
      
      if ($arguments < $reflection->getNumberOfRequiredParameters()) {
        throw new HandlerException("Callback requires more arguments than $arguments",
          HandlerException::INVALID_CALLBACK);
      }
      
      return true;
    } catch (ReflectionException $originalException) {
      
      // if we're here, the exception must have been thrown from within the
      // ReflectionFunction constructor.  other exceptions were already caught
      // and "converted" into our own HandlerExceptions.  since a Closure isn't
      // stringable, we'll just let folks know about the problem and hope they
      // can track it down.
      
      throw new HandlerException(
        'Invalid callback (Closure)',
        HandlerException::INVALID_CALLBACK,
        $originalException
      );
    }
  }
  
  /**
   * getReflectionMethod
   *
   * Returns a ReflectionMethod object for a non-private method within
   * this object or throws an exception if the method doesn't exist or
   * is private.
   *
   * @param string $callback
   *
   * @return ReflectionMethod
   * @throws HandlerException
   */
  protected function getReflectionMethod(string $callback): ReflectionMethod
  {
    return isset($this->reflectionMethods[$callback])
      ? $this->reflectionMethods[$callback]
      
      // if $callback isn't an index of the reflectionMethods property then
      // either the method doesn't exist or it's private.  either way, it's an
      // invalid callback, so we'll throw an exception on this side of the
      // ternary.
      
      : throw new HandlerException(
        "Invalid callback (method): $callback",
        HandlerException::INVALID_CALLBACK
      );
  }
  
  /**
   * Removes a hooked action from our collection and WP Core.
   *
   * @param string $hook
   * @param string $method
   * @param int    $priority
   *
   * @return bool
   */
  protected function removeAction(string $hook, string $method, int $priority = 10): bool
  {
    return $this->unregisterHook($hook, $method, $priority, 'remove_action');
  }
  
  /**
   * Unregisters a hook and removes it from its WP Core attachment.
   *
   * @param string $hook
   * @param string $method
   * @param int    $priority
   * @param string $function
   *
   * @return bool
   */
  protected function unregisterHook(string $hook, string $method, int $priority, string $function): bool
  {
    $hookIndex = $this->hookFactory->produceHookIndex($hook, $this, $method, $priority);
    if (isset($this->hookCollection[$hookIndex])) {
      unset($this->hookCollection[$hookIndex]);
      
      // both remove_action and remove_filter return true or false based on
      // whether or not they removed the action.  we'll simply pass that value
      // back to the calling scope.
      
      return $function($hook, [$this, $method], $priority);
    }
    
    // if the hook index was not a part of our collection, we're just going to
    // return false.  hopefully the calling scope knows what to do with this.
    // we could return null or throw a HandlerException, but since detaching
    // hooks is (hopefully) rare, this is probably fine.
    
    return false;
  }
  
  /**
   * addFilter
   *
   * Passes its arguments to add_filter and adds a Hook to our collection.
   *
   * @param string         $hook
   * @param string|Closure $callback
   * @param int            $priority
   * @param int            $arguments
   *
   * @return void
   * @throws HandlerException
   */
  protected function addFilter(string $hook, string|Closure $callback, int $priority = 10, int $arguments = 1): void
  {
    $this->registerHook($hook, $callback, $priority, $arguments, 'add_filter');
  }
  
  /**
   * removeFilter
   *
   * Removes a filter from WP and the record of the Hook from our collection.
   * Note:  closures cannot be removed at this time because closures cannot be
   * removed using WP's remove_filter.
   *
   * @param string $hook
   * @param string $method
   * @param int    $priority
   *
   * @return bool
   */
  protected function removeFilter(string $hook, string $method, int $priority = 10): bool
  {
    return $this->unregisterHook($hook, $method, $priority, 'remove_filter');
  }
}
