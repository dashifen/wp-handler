<?php

namespace Dashifen\WP\Framework\Traits\Other;

/**
 * This trait helps settings pages for a theme or plugin by providing a
 * standard way to create and manage traits.  If you're using the Settings API
 * to its fullest extent, then you may not need this; core does a lot of this
 * work behind the scenes.  But, if you, like Dash, don't really like that
 * particular core API, then this trait might help you out.
 */
trait ActionAndNonceTrait
{
  /**
   * Prior versions of this trait left this flag unset, but requiring nonces
   * is the right way to go.  Therefore, this new version of the framework sets
   * it.  And, older themes and plugins can just keep using older versions.
   *
   * @var bool
   */
  private bool $requireNonces = true;
  
  /**
   * Typically, we expect that a theme or plugin is going to want to prefix
   * its actions to help differentiate them from the work done by other parts
   * of a site.  If it remains unset, we simply ignore it, but if a user of
   * this trait sets it, we'll use it in the getAction method below.
   *
   * @var string
   */
  private string $actionPrefix;
  
  /**
   * Returns a nonce for use when verifying the appropriateness of a visitor's
   * submission.
   *
   * @param string $action
   *
   * @return string
   */
  protected function getNonce(string $action): string
  {
    return wp_create_nonce($this->getAction($action));
  }
  
  /**
   * Returns a string naming the action an on-screen form is used to perform.
   *
   * @param string $action
   *
   * @return string
   */
  protected function getAction(string $action): string
  {
    return isset($this->actionPrefix)
      ? sprintf('%s-%s', $this->actionPrefix, $action)
      : $action;
  }
  
  /**
   * Confirms that a user can perform the specified action and, when available,
   * that their nonce is valid.
   *
   * @param string $action
   *
   * @return true
   */
  protected function userCan(string $action): true
  {
    if (!current_user_can($this->getCapabilityForAction($action))) {
      
      // these defaults can be found in the core wp-admin/options.php file.  we
      // add our own filters to make it possible to contextualize either or
      // both of them, and then, because the core process dies, we die, too.
      
      $title = apply_filters('wp-framework-invalid-action-title', 'You need a higher level of permission.');
      $message = apply_filters('wp-framework-invalid-action-message', 'Sorry, you are not allowed to manage options for this site.');
      wp_die('<h1>' . $title . '</h1><p>' . $message . '</p>', 403);
    }
    
    // now, if there is a nonce in the request that has name that matches our
    // action, we want to test it.  if a nonce isn't found, we check the value
    // of our requireNonces flag; if it's set then the lack of a nonce is an
    // error.  if we found a nonce, we verify it.  if either of these criteria
    // are not met, we'll call the core function that handles nonce problems.
    
    $nonce = $this->getNonceName($action);
    $nonceFound = isset($_REQUEST[$nonce]);
    $nonceNeeded = !$nonceFound && $this->requireNonces;
    $nonceInvalid = $nonceFound && !wp_verify_nonce($_REQUEST[$nonce],
        $this->getAction($action));
    
    if ($nonceNeeded || $nonceInvalid) {
      wp_nonce_ays($action);
    }
    
    // since both failure cases above call wp_die -- either in this scope or
    // within that of WP core -- if we're here, we simply return true.  any
    // other situation has already been handled.
    
    return true;
  }
  
  /**
   * Given the name of an action this visitor is attempting to perform, returns
   * the WP capability necessary to do so.  Here, we return manage_options for
   * all actions, but users of this trait can override this behavior for more
   * specificity.  The no-inspection declaration turns off a PhpStorm warning
   * about this method not using $action at this time.
   *
   * @param string $action
   *
   * @return string
   * @noinspection PhpUnusedParameterInspection
   */
  protected function getCapabilityForAction(string $action): string
  {
    return 'manage_options';
  }
  
  /**
   * Given the name of an action, gets a unique name for a nonce based on that
   * action.
   *
   * @param string $action
   *
   * @return string
   */
  protected function getNonceName(string $action): string
  {
    return $this->getAction($action) . '-nonce';
  }
}
