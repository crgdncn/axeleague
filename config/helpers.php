<?php

declare(strict_types=1);

use App\Utility\Collection;
use Cake\Collection\Collection as BaseCollection;

if (!function_exists('collection')) {
    /**
     * Create a new Collection instance from an array or Collection
     *
     * This helper provides a convenient way to work with our extended Collection class,
     * offering a fluent interface for array operations with additional utility methods.
     *
     * @param array|BaseCollection $collectable The array or Collection to wrap
     * @return Collection
     */
    function collection(array|BaseCollection $collectable): Collection
    {
        if ($collectable instanceof Collection) {
            return $collectable;
        }

        if ($collectable instanceof BaseCollection) {
            return new Collection($collectable->toArray());
        }

        return new Collection($collectable);
    }
}
