<?php

namespace Dashifen\WP\Framework\Hooks;

use Dashifen\DTO\Traits\DataTransferTrait;

abstract class AbstractHook implements HookInterface
{
  use DataTransferTrait;
  
  public function __construct(
    readonly public string $hook,
    
    // note: WordPress core technically allows negative priorities, so we
    // don't prevent those here.  back in 2014, modifying this behavior was
    // considered, see https://core.trac.wordpress.org/ticket/30862, but it,
    // like the Dude, abides.
    
    readonly public int $priority = 10,
    
    // PHP functions, on the other hand, can't have a negative argument count.
    // so, we'll make sure that the argument count has to be zero or $value,
    // whichever is higher.  note, this is protected(set) instead of readonly
    // public because readonly properties cannot have a set hook.
    
    protected(set) int $argumentCount = 1 { set => max($value, 0); },
  ) {}
}
