<?php

namespace Dashifen\WP\Framework\Traits;

use DateTime;
trait FormattedDateTimeTrait
{
  /**
   * Returns a date time in the selected WordPress formats in the specified
   * timezone.
   *
   * @param int $gmtTimestamp
   *
   * @return string
   */
  protected function getFormattedDateTime(int $gmtTimestamp): string
  {
    $format = vsprintf('%s \a\\t %s', [
      get_option('date_format', 'F jS, Y'),
      get_option('time_format', 'g:ia'),
    ]);
    
    return DateTime::createFromTimestamp($gmtTimestamp)
      ->setTimezone(wp_timezone())
      ->format($format);
  }
}
