<?php

namespace Dashifen\WP\Framework\Traits\Framework;

use WP_Theme;

trait ThemeInfoTrait
{
  // for all three of these properties, we "lazy-set" them.  the first time
  // something requests them, they'll be unset.  so, the ? side of the ternary
  // statement will execute both setting the property and returning the value
  // of that assignment by side effect.  thereafter, it's set, so it's simply
  // returns.
  
  protected WP_Theme $themeData {
    get => !isset($this->themeData)
      ? ($this->themeData = wp_get_theme())
      : $this->themeData;
  }
  
  protected(set) string $stylesheetUrl {
    get => !isset($this->stylesheetUrl)
      ? ($this->stylesheetUrl = get_stylesheet_directory_uri())
      : $this->stylesheetUrl;
  }
  
  // notice that we rtrim the stylesheet directory.  that's the way that core
  // does it, too.  but just in case that changes -- and because it makes it
  // clear herein what's happening without having to look at the core files --
  // we've made it explicit here.
  
  protected(set) string $stylesheetDir {
    get => !isset($this->stylesheetDir)
      ? ($this->stylesheetDir = rtrim(get_stylesheet_directory(), '/'))
      : $this->stylesheetDir;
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
    // have returned false.
    
    $value = $this->themeData->get(ucfirst($datum));
    return $value === false ? $default : $value;
  }
}
