<?php

namespace Dashifen\WP\Framework\Traits\DataManagement;

use Dashifen\WP\Framework\Handlers\HandlerException;
use Dashifen\Transformer\Storage\StorageTransformerInterface;

/**
 * The options management trait provides methods to manage a set of options and
 * prevents the management of all other ones.  If you need to mess with one not
 * in the list, use WP core functions instead.  The transformer property is
 * optional.  If it exists, it will be used to transform values going into and
 * coming out of the database.  But, it should be declared by the class using
 * this Trait; it is not declared herein.
 *
 * @property StorageTransformerInterface $transformer (optional)
 */
trait OptionsManagementTrait
{
  /**
   * This prefix will be added before option names when we send them to and
   * from the database.  The purpose is to uniquely identify this theme or
   * plugin's options from another.  it's blank by default, requiring that a
   * developer add the prefix by hand to all options.  they can override that
   * default to save themselves a bit of typing.
   *
   * @var string
   */
  private string $optionNamePrefix = '';
  
  /**
   * This private virtual property tells us whether or not the $transformer
   * property exist and if it's the right type of transformer.
   *
   * @var bool
   */
  private bool $canTransformOptions {
    get => property_exists($this, "transformer")
      && $this->transformer instanceof StorageTransformerInterface;
  }
  
  /**
   * Ensures that the specified $option is a valid option for this theme or
   * plugin and returns its current value if so.  If invalid or not found,
   * $default is returned.
   *
   * @param string $option
   * @param mixed  $default
   *
   * @return mixed
   * @throws HandlerException
   */
  public function getOption(string $option, mixed $default = ''): mixed
  {
    if ($this->isOptionValid($option)) {
      $fullOptionName = $this->getFullOptionName($option);
      $value = $this->retrieveOption($fullOptionName, $default);
      
      // if we can transform options, and we have a value to transform, we'll
      // pass it through our transformer.  if it doesn't have anything to do
      // for this option, it'll pass it right back to us.
      
      return $this->canTransformOptions && !empty($value)
        ? $this->transformer->transformFromStorage($option, $value)
        : $value;
    }
    
    // if the option was not valid, and we didn't throw an exception (because
    // this isn't a debugging environment), then we return null.  this makes
    // sure we can differentiate between getting a value (or the default) back
    // and an invalid option even in production environments.
    
    return null;
  }
  
  /**
   * Returns true if $option is in this theme or plugin's list of options.
   *
   * @param string $option
   *
   * @return bool
   * @throws HandlerException
   */
  protected function isOptionValid(string $option): bool
  {
    if (in_array($option, $this->getOptionNames())) {
      return true;
    }
    
    // this condition checks for the WPDebuggingTrait's isDebug method.  if it
    // does, then it's used to determine if we're debugging.  if not, we  fall
    // back on the WP_DEBUG constant.  regardless of method, if the condition
    // is met, we throw an exception.  otherwise, we return false below.
    
    if (
      !method_exists($this, 'isDebug')
        ? defined('WP_DEBUG') && WP_DEBUG
        : $this->isDebug()
    ) {
      throw new HandlerException("Unknown option: $option",
        HandlerException::UNKNOWN_OPTION);
    }
    
    return false;
  }
  
  /**
   * Returns an array of valid option names for use within the isOptionValid
   * method.  The list should not include the option name prefix; it'll be
   * added later.
   *
   * @return array
   */
  abstract protected function getOptionNames(): array;
  
  /**
   * Handles the prefixing of our $option parameter so that other methods of
   * this trait don't have to.
   *
   * @param string $option
   *
   * @return string
   */
  protected function getFullOptionName(string $option): string
  {
    $option = trim($option);
    
    // if the first character of our option's name is an underscore, we move it
    // to the beginning of the return value.  options aren't hidden in the same
    // way as post meta, but this allows us to mark an option with a leading
    // prefix if we need to for some reason.
    
    return str_starts_with($option, '_')
      ? "_$this->optionNamePrefix" . substr($option, 1)
      : "$this->optionNamePrefix$option";
  }
  
  /**
   * Retrieves an option from the database.  Separated from its surrounding
   * scope so we can override this, e.g. for network options.
   *
   * @param string $option
   * @param mixed  $default
   *
   * @return mixed
   */
  protected function retrieveOption(string $option, mixed $default = ''): mixed
  {
    return get_option($option, $default);
  }
  
  /**
   * Loops over the array of option names and returns their values as an
   * array transforming them as necessary.
   *
   * @return array
   * @throws HandlerException
   */
  public function getAllOptions(): array
  {
    foreach ($this->getOptionNames() as $optionName) {
      $options[$optionName] = $this->getOption($optionName);
    }
    
    return $options ?? [];
  }
  
  /**
   * Ensures that we save this option's value using this plugin's option
   * prefix before calling the storeOption method and returning its results.
   *
   * @param string $option
   * @param mixed  $value
   *
   * @return bool|null
   * @throws HandlerException
   */
  public function updateOption(string $option, mixed $value): ?bool
  {
    if ($this->isOptionValid($option)) {
      
      // if we have a value option, then we want to put it into the database.
      // but, before we do, if it's both not-empty and we can transform values
      // in this object, we transform it for storage.
      
      $value = $this->canTransformOptions && !empty($value)
        ? $this->transformer->transformForStorage($option, $value)
        : $value;
      
      return $this->storeOption($this->getFullOptionName($option), $value);
    }
    
    // like when we get options, when we try to update an invalid option in
    // a production environment, we will not have thrown an exception from
    // within isOptionValid.  therefore, we return null here so that we can
    // differentiate between attempts to update valid and invalid options.
    
    return null;
  }
  
  /**
   * storeOption
   *
   * Stores a value in the database.  Separated from other scopes so this
   * behavior can be overridden, e.g. for the storage of network options.
   *
   * @param string $option
   * @param mixed  $value
   *
   * @return bool
   * @throws HandlerException
   */
  protected function storeOption(string $option, mixed $value): bool
  {
    // update_option returns false if the option value in the database matches
    // $value.  but, we don't want to consider that a failure to update here.
    // so we return its results OR'd with a check for the value's equivalency
    // here.  thus, a false would only be returned if update_option returns
    // false and the values in the database and here do not match.
    
    return update_option($option, $value) || $this->getOption($option) === $value;
  }
  
  /**
   * Like the getAllOptions method above, this saves all of our information
   * in one call based on the mapping of option names to values represented
   * by the first parameter.
   *
   * @param array $values
   *
   * @return bool
   * @throws HandlerException
   */
  public function updateAllOptions(array $values): bool
  {
    $results = [];
    foreach ($values as $option => $value) {
      $results[] = $this->updateOption($option, $value);
    }
    
    // we stored the boolean results of the updateOption method as we looped
    // over them.  if all of those results are true, we'll return true here.
    // otherwise, we'll want to return false.  array_all will help us do just
    // that.
    
    return array_all($results, fn($result) => $result === true);
  }
  
  /**
   * If our option parameter specifies a valid option for this object, then
   * we delete it.
   *
   * @param string $option
   *
   * @return bool|null
   * @throws HandlerException
   */
  public function deleteOption(string $option): ?bool
  {
    // if our option is valid, then we try to remove it from the database and
    // return the success or failure to do so.  if it's not valid, we will not
    // have removed anything, but we want to separate an invalid option from a
    // failure to delete.  therefore, we return null which'll evaluate to false
    // anyway, if used in a conditional.
    
    return $this->isOptionValid($option)
      ? $this->removeOption($this->getFullOptionName($option))
      : null;
  }
  
  /**
   * removeOption
   *
   * Deletes an option from the database.  It's separated from its
   * surrounding context so that we can alter this method, e.g. for deleting
   * network options.
   *
   * @param string $option
   *
   * @return bool
   */
  protected function removeOption(string $option): bool
  {
    return delete_option($option);
  }
  
  /**
   * Returns true if we remove all of this theme or plugin's options from the
   * database, false if we're prevented from doing so for some reason, and null
   * if there are no options to remove.
   *
   * @return bool|null
   * @throws HandlerException
   */
  protected function deleteAllOptions(): ?bool
  {
    $options = $this->getOptionNames();
    if (sizeof($options) === 0) {
      return null;
    }
    
    $results = array_map(fn($option) => $this->deleteOption($option), $options);
    return array_all($results, fn($result) => $result === true);
  }
}
