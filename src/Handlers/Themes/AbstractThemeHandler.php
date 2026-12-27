<?php

namespace Dashifen\WP\Framework\Handlers\Themes;

use Dashifen\WP\Framework\Handlers\AbstractHandler;
use Dashifen\WP\Framework\Traits\Framework\ThemeInfoTrait;
use Dashifen\WP\Framework\Traits\Framework\AssetsQueuingTrait;
use Dashifen\WP\Framework\Traits\Framework\MenuManagementTrait;

abstract class AbstractThemeHandler extends AbstractHandler implements ThemeHandlerInterface
{
  use AssetsQueuingTrait,
    MenuManagementTrait,
    ThemeInfoTrait;
  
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
