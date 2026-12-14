<?php

final class DateTimeService {
  public static function getUtcNowDateTime(): DateTime {
    return new DateTime('now', new DateTimeZone('UTC'));
  }

  public static function getUtcNowString8061(): string {
    return (new DateTime('now', new DateTimeZone('UTC')))->format(DateTime::ISO8601);
  }

}
