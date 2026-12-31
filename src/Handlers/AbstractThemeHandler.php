<?php

namespace Dashifen\WP\Framework\Handlers;

use Dashifen\WP\Framework\Traits\Framework\ThemeInfoTrait;

abstract class AbstractThemeHandler extends AbstractHandler
{
  use ThemeInfoTrait;
  
  /**
   * Returns the default URL path for this theme's assets.
   *
   * @return string
   */
  protected function getAssetUrl(): string
  {
    return $this->stylesheetUrl;
  }
  
  /**
   * Returns the default directory path for this theme's assets.
   *
   * @return string
   */
  protected function getAssetDir(): string
  {
    return $this->stylesheetDir;
  }
}
