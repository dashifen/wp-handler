<?php

namespace Dashifen\WPHandler\Traits;

use DateTime;
use DateTimeZone;
use DateInvalidTimeZoneException;

trait FormattedDateTimeTrait
{
  private ?string $dateFormat = null;
  private ?string $timeFormat = null;
  
  /**
   * Returns a date time in the selected WordPress formats in the specified
   * timezone.
   *
   * @param int    $gmtTimestamp
   * @param string $timezone
   *
   * @return string
   */
  protected function getFormattedDateTime(int $gmtTimestamp, string $timezone = 'America/New_York'): string
  {
    $this->dateFormat ??= get_option('date_format', 'F jS, Y');
    $this->timeFormat ??= get_option('time_format', 'g:ia');
    
    try {
      $timezone = new DateTimeZone($timezone);
    } catch (DateInvalidTimeZoneException) {
      $timezone = new DateTimeZone('America/New_York');
    }
    
    $format = $this->dateFormat . ' \a\\t ' . $this->timeFormat;
    return DateTime::createFromTimestamp($gmtTimestamp)
      ->setTimezone($timezone)
      ->format($format);
  }
}
