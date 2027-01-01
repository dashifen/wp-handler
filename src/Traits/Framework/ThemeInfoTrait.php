<?php

namespace Dashifen\WP\Framework\Traits\Framework;

use WP_Theme;

trait ThemeInfoTrait
{
  // since not everything that uses this trait will call the getThemeData
  // method, we lazy set this property.  the first time it's requested, it'll
  // be set and its value returned by side effect of the assignment.  after
  // that, the prior value will be returned again.
  
  protected WP_Theme $wpTheme {
    get => !isset($this->wpTheme)
      ? ($this->wpTheme = wp_get_theme())
      : $this->wpTheme;
  }
  
  // these two virtual properties are handled differently for theme handlers
  // and their agents because we want agents to return their handler's info.
  // because PHP can't resolve property hook conflicts at this time, we define
  // the getters such that they call methods below.  then, code herein and
  // elsewhere can override these methods as needed.
  
  public string $stylesheetUrl {
    get => $this->getStylesheetUrl();
  }
  
  public string $stylesheetDir {
    get => $this->getStylesheetDir();
  }
  
  /**
   * Returns the stylesheet directory URL without a trailing slash.
   *
   * @return string
   */
  protected function getStylesheetUrl(): string
  {
    return untrailingslashit(get_stylesheet_directory_uri());
  }
  
  /**
   * Returns the path to the stylesheet directory without a trailing slash.
   *
   * @return string
   */
  protected function getStylesheetDir(): string
  {
    return untrailingslashit(get_stylesheet_directory());
  }
  
  /**
   * Returns information about this theme using wp_get_theme.
   *
   * @param string $header
   * @param mixed  $default
   *
   * @return mixed
   */
  public function getThemeData(string $header, mixed $default = ''): mixed
  {
    // the purpose of this method is the opportunity to send back a default
    // value in situations where WP_Theme::get would return false.  but, we add
    // a feature that we prefer:  lower-case or capitalized headers.  so,
    // getThemeData('Name') and getThemeData('name') will both work, despite
    // core wanting the former (because Dash prefers the latter).
    
    $value = $this->wpTheme->get(ucfirst($header));
    return $value === false ? $default : $value;
  }
}
