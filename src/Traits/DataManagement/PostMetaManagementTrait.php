<?php

namespace Dashifen\WP\Framework\Traits\DataManagement;

use Dashifen\WP\Framework\Handlers\HandlerException;
use Dashifen\Transformer\Storage\StorageTransformerInterface;

/**
 * The post meta management trait provides methods to manage post metadata and
 * prevents the management of keys not listed herein.  If you need to mess with
 * metadata not in the list, use WP core functions instead.  The transformer
 * property is optional.  If it exists, it will be used to transform values
 * going into and coming out of the database.  But, it should be declared by
 * the class using this Trait; it is not declared herein.
 *
 * @property StorageTransformerInterface $transformer (optional)
 */
trait PostMetaManagementTrait
{
  /**
   * This prefix will be added before meta keys when we send them to and from
   * the database.  The purpose is to uniquely identify this theme or plugin's
   * keys from another.  it's blank by default, requiring that a developer add
   * the prefix by hand to all keys.  they can override that default to save
   * themselves a bit of typing.
   *
   * @var string
   */
  private string $metaKeyKeyPrefix = '';
  
  /**
   * This private virtual property tells us whether or not the $transformer
   * property exist and if it's the right type of transformer.
   *
   * @var bool
   */
  private bool $canTransformPostMetadata {
    get => property_exists($this, "transformer")
      && $this->transformer instanceof StorageTransformerInterface;
  }
  
  /**
   * Ensures that the specified $metaKey is a valid key for this theme or
   * plugin and returns its current value if so.  If invalid or not found,
   * $default is returned.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $default
   * @param bool   $single
   *
   * @return mixed
   * @throws HandlerException
   */
  public function getPostMeta(int $postId, string $metaKey, mixed $default = '', bool $single = true): mixed
  {
    if ($this->isPostMetaValid($metaKey)) {
      $fullPostMetaName = $this->getFullPostMetaName($metaKey);
      $value = $this->retrievePostMeta($postId, $fullPostMetaName, $default, $single);
      
      // if we can transform metadata, and we have a value to transform, we'll
      // pass it through our transformer.  if it doesn't have anything to do
      // for this key, it'll pass it right back to us.
      
      return $this->canTransformPostMetadata && !empty($value)
        ? $this->transformer->transformFromStorage($metaKey, $value)
        : $value;
    }
    
    // in production environments, an attempt to retrieve an invalid meta key
    // will not throw an exception.  so, to differentiate getting valid vs.
    // invalid keys there, we return null here.
    
    return null;
  }
  
  /**
   * Returns true if the post meta key we're working with is valid with respect
   * to this theme or plugin.  If it's not, we'll either return false or throw
   * an exception.
   *
   * @param string $metaKey
   *
   * @return bool
   * @throws HandlerException
   */
  protected function isPostMetaValid(string $metaKey): bool
  {
    if (in_array($metaKey, $this->getPostMetaKeys())) {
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
      throw new HandlerException("Unknown post meta key: $metaKey",
        HandlerException::UNKNOWN_META_KEY);
    }
    
    return false;
  }
  
  /**
   * getPostMetaNames
   *
   * Returns an array of valid post meta names for use within the
   * isPostMetaValid method.
   *
   * @return array
   */
  abstract protected function getPostMetaKeys(): array;
  
  /**
   * Returns the full post meta name used in the database rather than the
   * more convenient, more human-readable version we use in our code.
   *
   * @param string $metaKey
   *
   * @return string
   */
  protected function getFullPostMetaName(string $metaKey): string
  {
    $metaKey = trim($metaKey);
    
    // if the first character of our post meta name is an underscore, we make
    // sure to move it to the beginning of the return value here.  this makes
    // sure that this metadatum remains hidden even after we prefix it.
    
    return str_starts_with($metaKey, '_')
      ? "_$this->metaKeyKeyPrefix" . substr($metaKey, 1)
      : "$this->metaKeyKeyPrefix$metaKey";
  }
  
  /**
   * retrievePostMeta
   *
   * Retrieves a post meta value from the database.  Separated from its
   * surrounding scope allowing us to override this, e.g. for term meta.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $default
   * @param bool   $single
   *
   * @return mixed
   */
  protected function retrievePostMeta(int $postId, string $metaKey, mixed $default = '', bool $single = true): mixed
  {
    $meta = get_post_meta($postId, $metaKey, $single);
    
    // single meta fields return an empty string when they don't exist;
    // non-single fields return an empty array.  so, based on the state of
    // $single, we compare $meta to these defaults and return $default when
    // it makes sense to do so.  this, effectively, adds default value
    // behaviors to post meta which don't exist in WP core.
    
    return ($single && $meta === '') || (!$single && $meta === [])
      ? $default
      : $meta;
  }
  
  /**
   * Loops over the array of post meta names and returns their values as an
   * array transforming them as necessary.
   *
   * @param int  $postId
   * @param bool $single
   *
   * @return array
   * @throws HandlerException
   */
  public function getAllPostMeta(int $postId, bool $single = true): array
  {
    foreach ($this->getPostMetaKeys() as $metaKeyName) {
      $metaKey[$metaKeyName] = $this->getPostMeta($postId, $metaKeyName, '', $single);
    }
    
    return $metaKey ?? [];
  }
  
  /**
   * Ensures that we save this meta key's value using our prefix before
   * sending it into the database.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $value
   * @param mixed  $prevValue
   *
   * @return bool|null
   * @throws HandlerException
   */
  public function updatePostMeta(int $postId, string $metaKey, mixed $value, mixed $prevValue = ''): ?bool
  {
    if ($this->isPostMetaValid($metaKey)) {
      
      // before we send data to the database, if we can transform it, and it's
      // not empty, we'll give it a go.  the transformer will return it to us
      // if it doesn't have a method that goes with this key.
      
      $value = $this->canTransformPostMetadata && !empty($value)
        ? $this->transformer->transformForStorage($metaKey, $value)
        : $value;
      
      $fullPostMetaName = $this->getFullPostMetaName($metaKey);
      return $this->storePostMeta($postId, $fullPostMetaName, $value, $prevValue);
    }
    
    // if we never even made an attempt to send the key/value pair to the
    // database, then we return null.  this lets us identify an attempt to
    // update an invalid key in production environments when the exception is
    // not thrown.
    
    return null;
  }
  
  /**
   * Stores a value in the database.  Separated from other scopes so this
   * behavior can be overridden, e.g. for the storage of term meta.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $value
   * @param mixed  $prevValue
   *
   * @return bool
   * @throws HandlerException
   */
  protected function storePostMeta(int $postId, string $metaKey, mixed $value, mixed $prevValue = ''): bool
  {
    // if upate_post_meta returns true, then information in the database has
    // been changed, and we can return true early.  but, that function returns
    // false if the key's value in the DB is the same as $value here.  we don't
    // want to think of that as a failure.  so we also test to see if we have
    // $value in the database already, both as a scalar value and as part of
    // an array.
    
    return update_post_meta($postId, $metaKey, $value, $prevValue)
      || in_array($value, $this->getPostMeta($postId, $metaKey, single: false))
      || $this->getPostMeta($postId, $metaKey) === $value;
  }
  
  /**
   * Like the getAllPostMeta method above, this saves all of our information
   * in one call based on the mapping of post meta keys/value pairs in the
   * $values parameter.
   *
   * @param int   $postId
   * @param array $values
   *
   * @return bool
   * @throws HandlerException
   */
  public function updateAllPostMeta(int $postId, array $values): bool
  {
    $results = [];
    foreach ($values as $metaKey => $value) {
      $results[] = $this->updatePostMeta($postId, $metaKey, $value);
    }
    
    // we accumulated the results of updatePostMeta in our loop.  now, we want
    // to return true here if all of those results are also true.  luckily, we
    // have a PHP function for that:
    
    return array_all($results, fn($result) => $result === true);
  }
  
  /**
    * Deletes a post meta value from the database.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $value
   *
   * @return bool|null
   * @throws HandlerException
   */
  public function deletePostMeta(int $postId, string $metaKey, mixed $value = ''): ?bool
  {
    if ($this->isPostMetaValid($metaKey)) {
      $fullPostMetaName = $this->getFullPostMetaName($metaKey);
      return $this->removePostMeta($postId, $fullPostMetaName, $value);
    }
    
    // if our post meta wasn't valid, then we didn't do anything.  we could
    // return false, but we want to separate this result from a failure to
    // delete if we can.  so, we return null which evaluates to false in
    // conditional operations anyway.
    
    return null;
  }
  
  /**
   * Removes a post meta value from the database.  Separated from its
   * surrounding context in case we ever need to update this behavior
   * directly (e.g. if we make a user meta management trait).
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $value
   *
   * @return bool
   */
  protected function removePostMeta(int $postId, string $metaKey, mixed $value = ''): bool
  {
    return delete_post_meta($postId, $metaKey, $value);
  }
  
  /**
   * Returns true if we can remove all of this theme or plugin's post metadata
   * from the specified post, false if we couldn't, and null if there's nothing
   * to remove.
   *
   * @param int $postId
   *
   * @return bool|null
   * @throws HandlerException
   */
  protected function deleteAllPostMeta(int $postId): ?bool
  {
    $metaKeys = $this->getPostMetaKeys();
    if (sizeof($metaKeys) === 0) {
      return null;
    }
    
    $results = array_map(fn($key) => $this->deletePostMeta($postId, $key), $metaKeys);
    return array_all($results, fn($result) => $result === true);
  }
}
