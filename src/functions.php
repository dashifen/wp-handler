<?php

namespace Dashifen\WP\Framework;

// functions here in are used in a few places throughout our framework.  they
// don't really have a good home in a particular object or trait, but to keep
// from repeating them, we've moved them here.  plus, it allows us to have a
// "functions.php" file herein, which feels very WordPress-y.

/**
 * Removes http: or https: from the front of a URL so that it simply begins
 * with //.  this forces browsers to load it using the same protocol as the
 * rest of the page preventing HTTP/HTTPS mix-ups.  This is used in a few
 * places throughout this framework, so we stuck it here.
 *
 * @param string $url
 *
 * @return string
 */
function removeHttpProtocol(string $url): string
{
  return preg_replace('/^https?:/', '', $url);
}

/**
 * Returns the name of the $file and the directory that contains it for use
 * when instantiating plugin handlers.  This will only work when used in the
 * main WP plugin file, i.e. the one with the required header comment, and we
 * suggest the following:  getPluginFilename(__FILE__);
 *
 * @param string $file
 *
 * @return string
 */
function getPluginFilename(string $file): string{
  return basename(dirname($file)) . '/' . basename($file);
}
