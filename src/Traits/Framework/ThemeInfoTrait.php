<?php

namespace Dashifen\WP\Framework\Traits\Framework;

trait ThemeInfoTrait
{
  // we explicitly call untrailingslashit() on the paths produced by core to
  // make sure that they don't end in slashes.  we're pretty sure that's the
  // way core is doing it these days, but now we're 100% sure it's the way
  // we're doing it.
  
  public string $stylesheetUrl {
    get => get_stylesheet_directory_uri() |> untrailingslashit(...);
  }
  
  public string $stylesheetDir {
    get => get_stylesheet_directory() |> untrailingslashit(...);
  }
  
  /**
   * Returns information about this theme using wp_get_theme.
   *
   * @param string $datum
   * @param mixed  $default
   *
   * @return mixed
   */
  public function getThemeData(string $datum, mixed $default = ''): mixed
  {
    // the purpose of this method is to allow the calling scope to use either
    // capitalized or lower-case $datum strings.  core wants capitalized ones,
    // but frankly, Dash thinks that's weird.  this method also allows for a
    // default value which could be useful when the WPTheme::get value would
    // have returned false.  note:  the wp_get_theme() function has an internal
    // cache, so the stylesheet file's opening comment should only be parsed
    // once.
    
    $value = wp_get_theme()->get(ucfirst($datum));
    return $value === false ? $default : $value;
  }
}
