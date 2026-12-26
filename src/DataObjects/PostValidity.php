<?php

namespace Dashifen\WP\Framework\DataObjects;

use Dashifen\DTO\AbstractDTO;

class PostValidity extends AbstractDTO
{
  public function __construct(
    protected(set) bool $valid = false,
    protected(set) array $problems = [],
    protected(set) array $data = [],
  ) {}
}
