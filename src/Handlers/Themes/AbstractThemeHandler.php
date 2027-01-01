<?php

namespace Dashifen\WP\Framework\Handlers\Themes;

use Dashifen\WP\Framework\Handlers\AbstractHandler;
use Dashifen\WP\Framework\Traits\Framework\ThemeInfoTrait;

abstract class AbstractThemeHandler extends AbstractHandler implements ThemeHandlerInterface
{
  use ThemeInfoTrait;
}
