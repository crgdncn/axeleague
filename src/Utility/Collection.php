<?php

declare(strict_types=1);

namespace App\Utility;

use Cake\Collection\Collection as BaseCollection;

/**
 * Extended Collection class with additional utility methods
 *
 * Extends CakePHP's Collection class to provide additional convenience methods
 * and a more expressive API for working with arrays and iterables.
 */
class Collection extends BaseCollection
{
    /**
     * Filter out null and empty values from the collection
     *
     * @return self
     */
    public function whereNotNull(): self
    {
        return new self($this->filter(
            fn($value) => $value !== null && $value !== '',
        )->toArray());
    }

    /**
     * Get first element that matches the given condition
     *
     * @param callable $callback Callback function to test each element
     * @param mixed $default Default value if no match found
     * @return mixed
     */
    public function firstWhere(callable $callback, mixed $default = null): mixed
    {
        foreach ($this as $item) {
            if ($callback($item)) {
                return $item;
            }
        }

        return $default;
    }

    /**
     * Map items and use the callback's return value as both key and value
     *
     * @param callable $callback Callback that returns [key => value] array
     * @return self
     */
    public function mapWithKeys(callable $callback): self
    {
        $result = [];

        foreach ($this as $key => $value) {
            $mapped = $callback($value, $key);

            if (is_array($mapped)) {
                foreach ($mapped as $mappedKey => $mappedValue) {
                    $result[$mappedKey] = $mappedValue;
                }
            }
        }

        return new self($result);
    }

    /**
     * Alias for extract() - more intuitive name for extracting a column
     *
     * @param string $path Dot-separated path to extract
     * @return self
     */
    public function pluck(string $path): self
    {
        return new self($this->extract($path)->toArray());
    }

    /**
     * Check if collection contains a value (optionally with a key)
     *
     * @param mixed $value Value to search for
     * @param string|null $key Optional key to check
     * @return bool
     */
    public function contains(mixed $value, ?string $key = null): bool
    {
        if ($key !== null) {
            foreach ($this as $item) {
                if (is_object($item) && isset($item->{$key}) && $item->{$key} === $value) {
                    return true;
                }
                if (is_array($item) && isset($item[$key]) && $item[$key] === $value) {
                    return true;
                }
            }

            return false;
        }

        foreach ($this as $item) {
            if ($item === $value) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get unique values, optionally by a specific key
     *
     * @param string|callable|null $key Key or callback to determine uniqueness
     * @return self
     */
    public function unique(string|callable|null $key = null): self
    {
        if ($key === null) {
            return new self(array_unique($this->toArray(), SORT_REGULAR));
        }

        $seen = [];
        $result = [];

        foreach ($this as $item) {
            $value = is_callable($key) ? $key($item) : $this->extractValue($item, $key);

            if (!in_array($value, $seen, true)) {
                $seen[] = $value;
                $result[] = $item;
            }
        }

        return new self($result);
    }

    /**
     * Chunk the collection into smaller collections of a given size
     *
     * @param int $size Size of each chunk
     * @return self Collection of collections
     */
    public function chunk(int $size): self
    {
        $chunks = [];
        $currentChunk = [];
        $count = 0;

        foreach ($this as $item) {
            $currentChunk[] = $item;
            $count++;

            if ($count === $size) {
                $chunks[] = new self($currentChunk);
                $currentChunk = [];
                $count = 0;
            }
        }

        if (!empty($currentChunk)) {
            $chunks[] = new self($currentChunk);
        }

        return new self($chunks);
    }

    /**
     * Flatten a multi-dimensional collection into a single dimension
     *
     * @param int $depth Maximum depth to flatten (0 = infinite)
     * @return self
     */
    public function flatten(int $depth = 0): self
    {
        $result = [];

        foreach ($this as $item) {
            if ($item instanceof self || $item instanceof BaseCollection) {
                $item = $item->toArray();
            }

            if (is_array($item) && ($depth === 0 || $depth >= 1)) {
                $flattened = (new self($item))->flatten($depth > 0 ? $depth - 1 : 0);
                foreach ($flattened as $value) {
                    $result[] = $value;
                }
            } else {
                $result[] = $item;
            }
        }

        return new self($result);
    }

    /**
     * Get values and re-index the array with sequential keys
     *
     * @return self
     */
    public function values(): self
    {
        return new self(array_values($this->toArray()));
    }

    /**
     * Get only the keys from the collection
     *
     * @return self
     */
    public function keys(): self
    {
        return new self(array_keys($this->toArray()));
    }

    /**
     * Pipe the collection through a callback
     *
     * @param callable $callback Callback to transform the entire collection
     * @return mixed
     */
    public function pipe(callable $callback): mixed
    {
        return $callback($this);
    }

    /**
     * Tap into the collection without affecting the return value
     *
     * @param callable $callback Callback to execute with the collection
     * @return self
     */
    public function tap(callable $callback): self
    {
        $callback($this);

        return $this;
    }

    /**
     * Apply a callback to each element in the collection
     *
     * Similar to array_walk, the callback receives the value by reference and the key.
     * The callback can modify the value in place.
     *
     * @param callable $callback Callback function(mixed &$value, string|int $key)
     * @param bool $recursive Whether to walk recursively into nested arrays
     * @return self
     */
    public function walk(callable $callback, bool $recursive = false): self
    {
        $result = $this->toArray();

        if ($recursive) {
            $this->walkRecursiveInternal($result, $callback);
        } else {
            foreach ($result as $key => &$value) {
                $callback($value, $key);
            }
            unset($value); // Break the reference
        }

        return new self($result);
    }

    /**
     * Internal helper for recursive walking
     *
     * @param array &$array Array to walk recursively
     * @param callable $callback Callback to apply
     * @return void
     */
    private function walkRecursiveInternal(array &$array, callable $callback): void
    {
        foreach ($array as $key => &$value) {
            if (is_array($value)) {
                $this->walkRecursiveInternal($value, $callback);
            } else {
                $callback($value, $key);
            }
        }
        unset($value); // Break the reference
    }

    /**
     * Merge the collection with one or more arrays or collections
     *
     * Performs array_merge with the collection as the first array and the
     * provided arrays/collections merged in order. Numeric keys are re-indexed,
     * string keys from later arrays overwrite earlier ones.
     *
     * @param array|BaseCollection ...$collectables Arrays or Collections to merge
     * @return self
     */
    public function merge(array|BaseCollection ...$collectables): self
    {
        $toMerge = [$this->toArray()];

        foreach ($collectables as $collectable) {
            $toMerge[] = $collectable instanceof BaseCollection
                ? $collectable->toArray()
                : $collectable;
        }

        return new self(array_merge(...$toMerge));
    }

    /**
     * Override map to return our custom Collection instead of Iterator
     *
     * @param callable $callback Callback to transform items
     * @return self
     */
    public function map(callable $callback): self
    {
        return new self(parent::map($callback)->toArray());
    }

    /**
     * Override filter to return our custom Collection instead of Iterator
     *
     * @param callable|null $callback Callback to test items
     * @return self
     */
    public function filter(?callable $callback = null): self
    {
        return new self(parent::filter($callback)->toArray());
    }

    /**
     * Extract a value from an item using dot notation
     *
     * @param mixed $item Item to extract from
     * @param string $key Dot-separated key path
     * @return mixed
     */
    private function extractValue(mixed $item, string $key): mixed
    {
        if (is_object($item) && isset($item->{$key})) {
            return $item->{$key};
        }

        if (is_array($item) && isset($item[$key])) {
            return $item[$key];
        }

        // Handle dot notation
        if (str_contains($key, '.')) {
            $keys = explode('.', $key);
            $value = $item;

            foreach ($keys as $k) {
                if (is_object($value) && isset($value->{$k})) {
                    $value = $value->{$k};
                } elseif (is_array($value) && isset($value[$k])) {
                    $value = $value[$k];
                } else {
                    return null;
                }
            }

            return $value;
        }

        return null;
    }
}
