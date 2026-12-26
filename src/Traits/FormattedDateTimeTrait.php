<?php

namespace Dashifen\WP\Framework\Traits;

use DateTime;

trait FormattedDateTimeTrait
{
  /**
   * Returns a date time in the selected WordPress formats in the specified
   * timezone.
   *
   * @param int         $gmtTimestamp
   * @param string|null $format
   *
   * @return string
   */
  protected function getFormattedDateTime(int $gmtTimestamp, ?string $format = null): string
  {
    // if the calling scope doesn't specify a format, we'll create one here.
    // it'll use the date and time formats in the database, which should always
    // be set.  but, if for some reason they're not, the defaults will produce
    // something like December 26th, 2026, at 9:12am.
    
    $format ??= vsprintf('%s \a\\t %s', [
      get_option('date_format', 'F jS, Y,'),
      get_option('time_format', 'g:ia'),
    ]);
    
    return DateTime::createFromTimestamp($gmtTimestamp)
      ->setTimezone(wp_timezone())
      ->format($format);
  }
}
