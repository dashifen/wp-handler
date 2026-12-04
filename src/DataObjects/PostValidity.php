<?php

namespace Dashifen\WP\Handlers\DataObjects;

use Dashifen\DTO\DataTransferTrait;

class PostValidity
{
  use DataTransferTrait;
  
  public function __construct(
    protected(set) bool $valid = false,
    protected(set) array $problems = [],
    protected(set) array $data = [],
  ) {}
}
