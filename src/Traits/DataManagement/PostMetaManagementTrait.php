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
   * This private virtual property checks to see if the isDebug method of the
   * WP debugging trait exists and uses it if so.  Otherwise, it falls back on
   * the WP_DEBUG constant to know if we're in a debugging environment or not.
   *
   * @var bool
   */
  private bool $isDebuggingEnvironment {
    get => !method_exists($this, 'isDebug')
      ? defined('WP_DEBUG') && WP_DEBUG
      : $this->isDebug();
  }
  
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
      
      $value = $this->canTransformPostMetadata && !empty($value)
        ? $this->transformer->transformFromStorage($metaKey, $value)
        : $value;
    }
    
    return $value ?? $default;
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
    if(in_array($metaKey, $this->getPostMetaNames())) {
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
  abstract protected function getPostMetaNames(): array;
  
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
   * canTransformPostMeta
   *
   * Returns true if it we both desire to transform an option value and if we
   * can do so, i.e. if we have an option transformer.
   *
   * @param bool $transform
   *
   * @return bool
   */
  protected function canTransformPostMeta(bool $transform): bool
  {
    return $transform
      && property_exists($this, "transformer")
      && $this->transformer instanceof StorageTransformerInterface;
  }
  
  /**
   * maybeCachePostMeta
   *
   * If we're using the cache, we add this postMeta/value pair to it.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $value
   * @param bool   $single
   *
   * @return void
   */
  protected function maybeCachePostMeta(int $postId, string $metaKey, mixed $value, bool $single = true): void
  {
    if ($this->usePostMetaCache) {
      if ($single) {
        
        // if we're storing a single post meta value, we put it
        // directly into our cache at this ID/key pair.
        
        $this->postMetaCache[$postId][$metaKey] = $value;
      } else {
        
        // otherwise, we put an array at the pair, and put this value
        // in it.  that way, if there were earlier values maintained
        // at this ID/key pair, then we don't obliterate them.
        
        $this->postMetaCache[$postId][$metaKey][] = $value;
      }
    }
  }
  
  /**
   * getAllPostMeta
   *
   * Loops over the array of post meta names and returns their values as an
   * array transforming them as necessary.
   *
   * @param int  $postId
   * @param bool $single
   * @param bool $transform
   *
   * @return array
   * @throws HandlerException
   * @throws TransformerException
   */
  public function getAllPostMeta(int $postId, bool $single = true, bool $transform = true): array
  {
    foreach ($this->getPostMetaNames() as $metaKeyName) {
      
      // we don't have to worry about accessing the cache here because,
      // if we're using it, the getPostMeta method will use it
      // internally.
      
      $metaKey[$metaKeyName] = $this->getPostMeta($postId, $metaKeyName, '', $single, $transform);
    }
    
    // just in case someone calls this function on a handler that doesn't
    // have any post meta to retrieve, we'll need to use the null
    // coalescing operator to ensure that we return an empty array in the
    // event that $metaKey is not defined in the above loop.
    
    return $metaKey ?? [];
  }
  
  /**
   * getPostMetaSnapshot
   *
   * Sometimes is important to be sure we use the minimum number of database
   * queries.  This will pull an array from the database in a single query
   * and then transform it and return that array.  It'll only have data to
   * provide if updatePostMetaSnapshot has been used to store these postMeta
   * in the database in this capacity.
   *
   * @param int  $postId
   * @param bool $transform
   *
   * @return array
   * @throws TransformerException
   */
  public function getPostMetaSnapshot(int $postId, bool $transform = true): array
  {
    // just like singular post meta that we might select above, we might have
    // an in-memory cache of our complete post meta set.  if so, we'll want to
    // use it to cut down on database queries.
    
    $snapshotName = $this->getPostMetaSnapshotName();
    if ($this->isPostMetaCached($postId, $snapshotName)) {
      return $this->getCachedPostMeta($postId, $snapshotName);
    }
    
    // if we didn't have a cached version of our postMeta, we'll select
    // them from the database.  then, we loop ovr them and transform each
    // value if necessary.  because we might loop after our selection, we
    // default to an empty array if we've not previously saved a snapshot
    // for these post meta.
    
    $snapshot = $this->retrievePostMeta($postId, $snapshotName, []);
    if ($this->canTransformPostMeta($transform)) {
      
      // as long as we want to transform and have a transformer, we'll go
      // for it.  notice that the $value variable within our loop is a
      // reference. thus, when we're done, we will have actually
      // transformed the array we return below.  like elsewhere, we skip
      // empties to avoid conflicts with transformer method parameter
      // type hints.
      
      foreach ($snapshot as $metaKey => &$value) {
        if (!empty($value)) {
          $value = $this->transformer->transformFromStorage($metaKey, $value);
        }
      }
    }
    
    $this->maybeCachePostMeta($postId, $snapshotName, $snapshot);
    return $snapshot;
  }
  
  /**
   * updatePostMeta
   *
   * Ensures that we save this postMeta's value using this plugin's postMeta
   * prefix before calling the storePostMeta method and returning its results.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $value
   * @param mixed  $prevValue
   * @param bool   $transform
   *
   * @return bool
   * @throws HandlerException
   * @throws TransformerException
   */
  public function updatePostMeta(int $postId, string $metaKey, mixed $value, mixed $prevValue = '', bool $transform = true): bool
  {
    // since we transform our $value before we cram it in the database,
    // it's easier for us to (maybe) add it to our cache first.  that way,
    // we have the value the visitor sent us in memory, and we don't have to
    // remember to un-transform it before using it elsewhere.
    
    $this->maybeCachePostMeta($postId, $metaKey, $value);
    
    // it's still hard to make a trait know about the methods that are
    // available in the classes in which it might be used.  so, we won't
    // use the isDebug method here, we'll just execute the same command
    // that it does with respect to the WP_DEBUG constant.
    
    if ($this->isPostMetaValid($metaKey, defined('WP_DEBUG') && WP_DEBUG)) {
      
      // if we can transform, and we have a non-empty value, we pass it
      // through our transformer here and let that object do what it
      // needs to do.  we skip empties so that we don't conflict with
      // transformer method parameter type hints.
      
      $value = $this->canTransformPostMeta($transform) && !empty($value)
        ? $this->transformer->transformForStorage($metaKey, $value)
        : $value;
      
      $fullPostMetaName = $this->getFullPostMetaName($metaKey);
      return $this->storePostMeta($postId, $fullPostMetaName, $value, $prevValue);
    }
    
    return false;
  }
  
  /**
   * storePostMeta
   *
   * Stores a value in the database.  Separated from other scopes so this
   * behavior can be overridden, e.g. for the storage of term meta.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $value
   * @param mixed  $prevValue
   *
   * @return bool
   */
  protected function storePostMeta(int $postId, string $metaKey, mixed $value, mixed $prevValue = ''): bool
  {
    return update_post_meta($postId, $metaKey, $value, $prevValue);
  }
  
  /**
   * updateAllPostMeta
   *
   * Like the getAllPostMeta method above, this saves all of our information
   * in one call based on the mapping of post meta names to values
   * represented by the $values parameter.
   *
   * @param int   $postId
   * @param array $values
   * @param bool  $transform
   *
   * @return bool
   * @throws HandlerException
   * @throws TransformerException
   */
  public function updateAllPostMeta(int $postId, array $values, bool $transform = true): bool
  {
    $success = true;
    foreach ($values as $metaKey => $value) {
      
      // the updatePostMeta method returns true when it updates our
      // post meta.  we Boolean AND that value with the current value of
      // $success which starts as true.  so, as long as updatePostMeta
      // return true, $success will remain set.  but, the first time we
      // hit a problem, it'll be reset and will remain so because false
      // AND anything is false.
      
      $success = $success && $this->updatePostMeta($postId, $metaKey, $value, '', $transform);
    }
    
    return $success;
  }
  
  /**
   * updatePostMetaSnapshot
   *
   * To reduce the number of database calls, this method saves all of this
   * handlers post meta in a single database entry.
   *
   * @param int   $postId
   * @param array $values
   * @param bool  $transform
   *
   * @return bool
   * @throws HandlerException
   * @throws TransformerException
   */
  public function updatePostMetaSnapshot(int $postId, array $values, bool $transform = true): bool
  {
    // since we're about to transform our values for storage, it's easier
    // for us to maybe store them in the cache first, then transform, then
    // update the database.  then, we also update the record of all of our
    // post meta in the cache as well.  finally, we update this information
    // in the individual post meta as well so that the snapshot records
    // matches.
    
    $snapshotName = $this->getPostMetaSnapshotName();
    $this->maybeCachePostMeta($postId, $snapshotName, $values);
    $this->updateAllPostMeta($postId, $values, $transform);
    if ($this->canTransformPostMeta($transform)) {
      
      // if we can transform, we'll go for it.  note that $value is a
      // reference, so the changes we make within the loop will remain
      // when it completes.  like elsewhere, we skip empties to avoid
      // conflicting with transformer method parameter type hints.
      
      foreach ($values as $metaKey => &$value) {
        if (!empty($value)) {
          $value = $this->transformer->transformForStorage($metaKey, $value);
        }
      }
    }
    
    return $this->storePostMeta($postId, $snapshotName, $values);
  }
  
  /**
   * postMetaValueMatches
   *
   * Returns true if the $metaKey's value in the database matches $value.
   * This is useful when determining whether or not an update to this postMeta
   * is necessary.
   *
   * @param string $metaKey
   * @param mixed  $value
   * @param bool   $transform
   *
   * @return bool
   * @throws HandlerException
   * @throws TransformerException
   */
  public function postMetaValueMatches(string $metaKey, mixed $value, bool $transform = true): bool
  {
    // we don't want our handler to transform the value of $field as it
    // comes out of the database.  doing so would likely mean that it would
    // become different from $value causing the system to try and update
    // things even if it doesn't have to.  hence, we pass a false-flag to
    // the getPostMeta method which prevents it from performing its
    // transformations.
    
    return $this->getPostMeta($metaKey, '', $transform) === $value;
  }
  
  /**
   * deleteMetaValue
   *
   * Deletes a post meta value from the database.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $metaKeyValue
   *
   * @return bool|null
   * @throws HandlerException
   */
  public function deletePostMeta(int $postId, string $metaKey, mixed $metaKeyValue = ''): ?bool
  {
    if ($this->isPostMetaValid($metaKey, defined('WP_DEBUG') && WP_DEBUG)) {
      
      // if our post meta is valid, i.e. it's managed by this plugin,
      // then we'll delete it.  maybe we delete it from the cache as
      // well.
      
      $this->maybeDeleteCachedPostMeta($postId, $metaKey);
      $fullPostMetaName = $this->getFullPostMetaName($metaKey);
      return $this->removePostMeta($postId, $fullPostMetaName, $metaKeyValue);
    }
    
    // if our post meta wasn't valid, then we didn't do anything.  we could
    // return false, but we want to separate this result from a failure to
    // delete if we can.  so, we return null which evaluates to false in
    // conditional operations anyway.
    
    return null;
  }
  
  /**
   * maybeDeleteCachedPostMeta
   *
   * Removes a cached post meta value from the cache if necessary.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $metaKeyValue
   *
   * @return void
   */
  protected function maybeDeleteCachedPostMeta(int $postId, string $metaKey, mixed $metaKeyValue = ''): void
  {
    if ($this->isPostMetaCached($postId, $metaKey)) {
      if (empty($metaKeyValue)) {
        
        // if our value is empty, that means we want to get rid of the
        // entire post meta key from the database.  therefore, we also
        // get rid of it from our cache.
        
        unset($this->postMetaCache[$postId][$metaKey]);
      } else {
        
        // if it wasn't empty, then we want to find and remove just
        // that value.  if the value can't be found at or within this
        // ID/key pair, then we do nothing.
        
        if (!is_array($this->postMetaCache[$postId][$metaKey])) {
          if ($this->postMetaCache[$postId][$metaKey] === $metaKeyValue) {
            unset($this->postMetaCache[$postId][$metaKey]);
          }
        } else {
          foreach ($this->postMetaCache[$postId][$metaKey] as $i => $value) {
            if ($value === $metaKeyValue) {
              unset($this->postMetaCache[$postId][$metaKey][$i]);
            }
          }
        }
      }
    }
  }
  
  /**
   * removePostMeta
   *
   * Removes a post meta value from the database.  Separated from its
   * surrounding context in case we ever need to update this behavior
   * directly (e.g. if we make a user meta management trait).
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $metaKeyValue
   *
   * @return bool
   */
  protected function removePostMeta(int $postId, string $metaKey, mixed $metaKeyValue = ''): bool
  {
    return delete_post_meta($postId, $metaKey, $metaKeyValue);
  }
  
  /**
   * addPostMeta
   *
   * Typically, we can use updatePostMeta to put information in the database.
   * But, that doesn't allow us to add multiple values to the same post meta
   * key.  This method allows that capability using a familiar WordPress name.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param mixed  $metaKeyValue
   * @param bool   $unique
   *
   * @return bool
   * @throws HandlerException
   */
  public function addPostMeta(int $postId, string $metaKey, mixed $metaKeyValue = '', bool $unique = false): bool
  {
    $success = false;
    
    // as long as the specified post meta is one that we're willing to work
    // with, we'll create a record for it in the database and maybe add it to
    // the cache.
    
    if ($this->isPostMetaValid($metaKey, defined('WP_DEBUG') && WP_DEBUG)) {
      $fullPostMetaName = $this->getFullPostMetaName($metaKey);
      $success = $this->createPostMeta($postId, $fullPostMetaName, $metaKeyValue, $unique);
      $this->maybeCachePostMeta($postId, $metaKey, $metaKeyValue, $unique);
    }
    
    return $success;
  }
  
  /**
   * createPostMeta
   *
   * Calls the core add_post_meta function to store information in the
   * database.  Separated from other methods in case this behavior needs to be
   * overwritten elsewhere.
   *
   * @param int    $postId
   * @param string $metaKey
   * @param string $metaKeyValue
   * @param bool   $unique
   *
   * @return bool
   */
  protected function createPostMeta(int $postId, string $metaKey, string $metaKeyValue, bool $unique): bool
  {
    // the add_post_meta function in core returns the meta ID it creates on
    // success and false otherwise.  since the IDs will always be truth-y, we
    // can simply cast the return value as a boolean to always return true
    // for success instead of the number.
    
    return (bool) add_post_meta($postId, $metaKey, $metaKeyValue, $unique);
  }
}
