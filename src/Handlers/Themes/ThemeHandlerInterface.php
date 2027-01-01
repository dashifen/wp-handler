<?php

namespace Dashifen\WP\Framework\Handlers\Themes;

use Dashifen\WP\Framework\Handlers\HandlerInterface;

interface ThemeHandlerInterface extends HandlerInterface
{
  public string $stylesheetUrl { get; }
  public string $stylesheetDir { get; }
  
  /**
   * Returns information about this theme using wp_get_theme.
   *
   * @param string $header
   * @param mixed  $default
   *
   * @return mixed
   */
  public function getThemeData(string $header, mixed $default = ''): mixed;
}
