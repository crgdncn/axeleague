<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Utility;

use App\Utility\Collection;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Tests for the custom Collection utility class
 */
class CollectionTest extends TestCase
{
    /**
     * Test whereNotNull filters out null and empty string values
     */
    public function testWhereNotNull(): void
    {
        $collection = new Collection([1, null, 'hello', '', 0, false, 'world']);

        $result = $collection->whereNotNull()->toArray();

        $this->assertEquals([1, 'hello', 0, false, 'world'], array_values($result));
    }

    /**
     * Test firstWhere returns first matching element
     */
    public function testFirstWhereFindsMatch(): void
    {
        $collection = new Collection([
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
            ['id' => 3, 'name' => 'Charlie'],
        ]);

        $result = $collection->firstWhere(fn($item) => $item['id'] === 2);

        $this->assertEquals(['id' => 2, 'name' => 'Bob'], $result);
    }

    /**
     * Test firstWhere returns default when no match found
     */
    public function testFirstWhereReturnsDefaultWhenNoMatch(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->firstWhere(fn($item) => $item > 10, 'default');

        $this->assertEquals('default', $result);
    }

    /**
     * Test firstWhere returns null default when no match and no default specified
     */
    public function testFirstWhereReturnsNullWhenNoMatch(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->firstWhere(fn($item) => $item > 10);

        $this->assertNull($result);
    }

    /**
     * Test mapWithKeys creates key-value pairs from callback
     */
    public function testMapWithKeys(): void
    {
        $collection = new Collection([
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
        ]);

        $result = $collection->mapWithKeys(fn($item) => [$item['id'] => $item['name']]);

        $this->assertEquals([1 => 'Alice', 2 => 'Bob'], $result->toArray());
    }

    /**
     * Test mapWithKeys handles multiple key-value pairs from single callback
     */
    public function testMapWithKeysMultiplePairs(): void
    {
        $collection = new Collection([
            ['prefix' => 'user', 'id' => 1],
            ['prefix' => 'admin', 'id' => 2],
        ]);

        $result = $collection->mapWithKeys(function ($item) {
            return [
                $item['prefix'] . '_id' => $item['id'],
                $item['prefix'] . '_name' => strtoupper($item['prefix']),
            ];
        });

        $this->assertEquals([
            'user_id' => 1,
            'user_name' => 'USER',
            'admin_id' => 2,
            'admin_name' => 'ADMIN',
        ], $result->toArray());
    }

    /**
     * Test pluck extracts a column from array of arrays
     */
    public function testPluckFromArrays(): void
    {
        $collection = new Collection([
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
            ['id' => 3, 'name' => 'Charlie'],
        ]);

        $result = $collection->pluck('name');

        $this->assertEquals(['Alice', 'Bob', 'Charlie'], array_values($result->toArray()));
    }

    /**
     * Test contains finds a value in collection
     */
    public function testContainsValue(): void
    {
        $collection = new Collection([1, 2, 3, 4, 5]);

        $this->assertTrue($collection->contains(3));
        $this->assertFalse($collection->contains(10));
    }

    /**
     * Test contains with key checks object property
     */
    public function testContainsWithKeyOnObject(): void
    {
        $obj1 = new stdClass();
        $obj1->id = 1;
        $obj1->name = 'Alice';

        $obj2 = new stdClass();
        $obj2->id = 2;
        $obj2->name = 'Bob';

        $collection = new Collection([$obj1, $obj2]);

        $this->assertTrue($collection->contains('Alice', 'name'));
        $this->assertFalse($collection->contains('Charlie', 'name'));
    }

    /**
     * Test contains with key checks array value
     */
    public function testContainsWithKeyOnArray(): void
    {
        $collection = new Collection([
            ['id' => 1, 'status' => 'active'],
            ['id' => 2, 'status' => 'pending'],
        ]);

        $this->assertTrue($collection->contains('active', 'status'));
        $this->assertFalse($collection->contains('rejected', 'status'));
    }

    /**
     * Test unique removes duplicates
     */
    public function testUnique(): void
    {
        $collection = new Collection([1, 2, 2, 3, 3, 3, 4]);

        $result = $collection->unique();

        $this->assertEquals([1, 2, 3, 4], array_values($result->toArray()));
    }

    /**
     * Test unique with key removes duplicates by property
     */
    public function testUniqueByKey(): void
    {
        $collection = new Collection([
            ['id' => 1, 'type' => 'A'],
            ['id' => 2, 'type' => 'B'],
            ['id' => 3, 'type' => 'A'],
            ['id' => 4, 'type' => 'C'],
        ]);

        $result = $collection->unique('type');

        $resultArray = array_values($result->toArray());
        $this->assertCount(3, $resultArray);
        $this->assertEquals('A', $resultArray[0]['type']);
        $this->assertEquals('B', $resultArray[1]['type']);
        $this->assertEquals('C', $resultArray[2]['type']);
    }

    /**
     * Test unique with callback
     */
    public function testUniqueByCallback(): void
    {
        $collection = new Collection([
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'alice'],
            ['id' => 3, 'name' => 'Bob'],
        ]);

        $result = $collection->unique(fn($item) => strtolower($item['name']));

        $this->assertCount(2, $result->toArray());
    }

    /**
     * Test chunk splits collection into smaller collections
     */
    public function testChunk(): void
    {
        $collection = new Collection([1, 2, 3, 4, 5, 6, 7]);

        $result = $collection->chunk(3);

        $chunks = $result->toArray();
        $this->assertCount(3, $chunks);
        $this->assertEquals([1, 2, 3], $chunks[0]->toArray());
        $this->assertEquals([4, 5, 6], $chunks[1]->toArray());
        $this->assertEquals([7], $chunks[2]->toArray());
    }

    /**
     * Test flatten collapses nested arrays
     */
    public function testFlatten(): void
    {
        $collection = new Collection([
            [1, 2, 3],
            [4, 5],
            [6],
        ]);

        $result = $collection->flatten();

        $this->assertEquals([1, 2, 3, 4, 5, 6], array_values($result->toArray()));
    }

    /**
     * Test flatten with depth limit
     */
    public function testFlattenWithDepth(): void
    {
        $collection = new Collection([
            [1, 2],
            [3, 4],
        ]);

        $result = $collection->flatten(1);

        $expected = [1, 2, 3, 4];
        $this->assertEquals($expected, array_values($result->toArray()));
    }

    /**
     * Test flatten handles Collection instances
     */
    public function testFlattenWithCollections(): void
    {
        $innerCollection = new Collection([4, 5, 6]);
        $collection = new Collection([
            [1, 2, 3],
            $innerCollection,
        ]);

        $result = $collection->flatten();

        $this->assertEquals([1, 2, 3, 4, 5, 6], array_values($result->toArray()));
    }

    /**
     * Test values reindexes array with sequential keys
     */
    public function testValues(): void
    {
        $collection = new Collection([
            'a' => 1,
            'b' => 2,
            'c' => 3,
        ]);

        $result = $collection->values();

        $this->assertEquals([1, 2, 3], $result->toArray());
        $this->assertEquals([0, 1, 2], array_keys($result->toArray()));
    }

    /**
     * Test keys returns collection of keys
     */
    public function testKeys(): void
    {
        $collection = new Collection([
            'name' => 'Alice',
            'age' => 25,
            'city' => 'Toronto',
        ]);

        $result = $collection->keys();

        $this->assertEquals(['name', 'age', 'city'], $result->toArray());
    }

    /**
     * Test pipe transforms collection through callback
     */
    public function testPipe(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->pipe(function ($collection) {
            return $collection->reduce(fn($carry, $item) => $carry + ($item * 2), 0);
        });

        $this->assertEquals(12, $result);
    }

    /**
     * Test tap executes callback without affecting return value
     */
    public function testTap(): void
    {
        $sideEffect = 0;

        $collection = new Collection([1, 2, 3]);

        $result = $collection
            ->tap(function ($collection) use (&$sideEffect) {
                $sideEffect = $collection->reduce(fn($carry, $item) => $carry + $item, 0);
            })
            ->map(fn($item) => $item * 2);

        $this->assertEquals(6, $sideEffect);
        $this->assertEquals([2, 4, 6], array_values($result->toArray()));
    }

    /**
     * Test tap returns the same collection instance for chaining
     */
    public function testTapReturnsSameInstance(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->tap(function ($c) {
            // Side effect only
        });

        $this->assertSame($collection, $result);
    }

    /**
     * Test extractValue private method via unique with dot notation
     */
    public function testExtractValueWithDotNotation(): void
    {
        $collection = new Collection([
            ['user' => ['name' => 'Alice', 'age' => 25]],
            ['user' => ['name' => 'Bob', 'age' => 30]],
            ['user' => ['name' => 'Alice', 'age' => 28]],
        ]);

        // Use unique to test extractValue with dot notation
        $result = $collection->unique('user.name');

        $this->assertCount(2, $result->toArray());
    }

    /**
     * Test pluck with dot notation for nested properties
     */
    public function testPluckWithDotNotation(): void
    {
        $collection = new Collection([
            ['user' => ['name' => 'Alice']],
            ['user' => ['name' => 'Bob']],
        ]);

        $result = $collection->pluck('user.name');

        $this->assertEquals(['Alice', 'Bob'], array_values($result->toArray()));
    }

    /**
     * Test Collection can be chained fluently
     */
    public function testFluentChaining(): void
    {
        $collection = new Collection([1, null, 2, '', 3, 4, 5, 5]);

        $result = $collection
            ->whereNotNull()
            ->unique()
            ->map(fn($item) => $item * 2)
            ->filter(fn($item) => $item > 4)
            ->values()
            ->toArray();

        $this->assertEquals([6, 8, 10], $result);
    }

    /**
     * Test custom Collection works with collection() helper
     */
    public function testCollectionHelper(): void
    {
        $result = collection([1, 2, 3]);

        $this->assertInstanceOf(Collection::class, $result);
    }

    /**
     * Test collection() helper preserves custom Collection instance
     */
    public function testCollectionHelperPreservesInstance(): void
    {
        $original = new Collection([1, 2, 3]);
        $result = collection($original);

        $this->assertSame($original, $result);
    }

    /**
     * Test walk applies callback to each element
     */
    public function testWalk(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->walk(function (&$value, $key) {
            $value = $value * 2;
        });

        $this->assertEquals([2, 4, 6], $result->toArray());
    }

    /**
     * Test walk provides both value and key to callback
     */
    public function testWalkWithKeys(): void
    {
        $collection = new Collection(['a' => 1, 'b' => 2, 'c' => 3]);

        $result = $collection->walk(function (&$value, $key) {
            $value = $key . ':' . $value;
        });

        $this->assertEquals([
            'a' => 'a:1',
            'b' => 'b:2',
            'c' => 'c:3',
        ], $result->toArray());
    }

    /**
     * Test walk doesn't modify nested arrays by default
     */
    public function testWalkNonRecursive(): void
    {
        $collection = new Collection([
            'user' => ['name' => 'Alice', 'age' => 25],
            'status' => 'active',
        ]);

        $result = $collection->walk(function (&$value, $key) {
            if (is_string($value)) {
                $value = strtoupper($value);
            }
        });

        $expected = [
            'user' => ['name' => 'Alice', 'age' => 25], // Unchanged
            'status' => 'ACTIVE',
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    /**
     * Test walk with recursive flag modifies nested arrays
     */
    public function testWalkRecursive(): void
    {
        $collection = new Collection([
            'user' => ['name' => 'Alice', 'age' => 25],
            'admin' => ['name' => 'Bob', 'age' => 30],
        ]);

        $result = $collection->walk(function (&$value, $key) {
            if ($key === 'name') {
                $value = strtoupper($value);
            }
        }, true);

        $expected = [
            'user' => ['name' => 'ALICE', 'age' => 25],
            'admin' => ['name' => 'BOB', 'age' => 30],
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    /**
     * Test walk recursive with deeply nested arrays
     */
    public function testWalkRecursiveDeep(): void
    {
        $collection = new Collection([
            'level1' => [
                'level2' => [
                    'level3' => ['value' => 1],
                ],
            ],
        ]);

        $result = $collection->walk(function (&$value, $key) {
            if (is_int($value)) {
                $value = $value * 10;
            }
        }, true);

        $expected = [
            'level1' => [
                'level2' => [
                    'level3' => ['value' => 10],
                ],
            ],
        ];

        $this->assertEquals($expected, $result->toArray());
    }

    /**
     * Test walk returns new Collection for chaining
     */
    public function testWalkReturnsNewCollection(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection
            ->walk(function (&$value) {
                $value = $value * 2;
            })
            ->map(fn($value) => $value + 1);

        $this->assertEquals([3, 5, 7], array_values($result->toArray()));
    }

    /**
     * Test walk doesn't modify original collection
     */
    public function testWalkDoesNotModifyOriginal(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->walk(function (&$value) {
            $value = $value * 2;
        });

        // Original should be unchanged
        $this->assertEquals([1, 2, 3], $collection->toArray());
        // Result should be modified
        $this->assertEquals([2, 4, 6], $result->toArray());
    }

    /**
     * Test walk with mixed data types
     */
    public function testWalkWithMixedTypes(): void
    {
        $collection = new Collection([
            'string' => 'hello',
            'number' => 42,
            'bool' => true,
            'null' => null,
        ]);

        $result = $collection->walk(function (&$value, $key) {
            if ($value === null) {
                $value = 'was_null';
            }
        });

        $this->assertEquals([
            'string' => 'hello',
            'number' => 42,
            'bool' => true,
            'null' => 'was_null',
        ], $result->toArray());
    }

    /**
     * Test merge combines two arrays
     */
    public function testMergeWithArray(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->merge([4, 5, 6]);

        $this->assertEquals([1, 2, 3, 4, 5, 6], $result->toArray());
    }

    /**
     * Test merge with another Collection
     */
    public function testMergeWithCollection(): void
    {
        $collection1 = new Collection([1, 2, 3]);
        $collection2 = new Collection([4, 5, 6]);

        $result = $collection1->merge($collection2);

        $this->assertEquals([1, 2, 3, 4, 5, 6], $result->toArray());
    }

    /**
     * Test merge with associative arrays - string keys overwrite
     */
    public function testMergeAssociativeArrays(): void
    {
        $collection = new Collection(['a' => 1, 'b' => 2]);

        $result = $collection->merge(['b' => 3, 'c' => 4]);

        $this->assertEquals([
            'a' => 1,
            'b' => 3, // Overwritten
            'c' => 4,
        ], $result->toArray());
    }

    /**
     * Test merge with mixed keys
     */
    public function testMergeWithMixedKeys(): void
    {
        $collection = new Collection(['name' => 'Alice', 0 => 'first']);

        $result = $collection->merge(['name' => 'Bob', 1 => 'second']);

        $this->assertEquals([
            'name' => 'Bob', // String key overwritten
            0 => 'first',    // Numeric keys re-indexed
            1 => 'second',
        ], $result->toArray());
    }

    /**
     * Test merge with nested arrays
     */
    public function testMergeWithNestedArrays(): void
    {
        $collection = new Collection([
            'user' => ['name' => 'Alice'],
            'count' => 1,
        ]);

        $result = $collection->merge([
            'user' => ['age' => 25],
            'status' => 'active',
        ]);

        // Note: array_merge doesn't recursively merge, it replaces
        $this->assertEquals([
            'user' => ['age' => 25], // Replaced, not merged
            'count' => 1,
            'status' => 'active',
        ], $result->toArray());
    }

    /**
     * Test merge with empty array
     */
    public function testMergeWithEmptyArray(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->merge([]);

        $this->assertEquals([1, 2, 3], $result->toArray());
    }

    /**
     * Test merge empty collection with array
     */
    public function testMergeEmptyCollectionWithArray(): void
    {
        $collection = new Collection([]);

        $result = $collection->merge([1, 2, 3]);

        $this->assertEquals([1, 2, 3], $result->toArray());
    }

    /**
     * Test merge doesn't modify original collection
     */
    public function testMergeDoesNotModifyOriginal(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->merge([4, 5, 6]);

        // Original should be unchanged
        $this->assertEquals([1, 2, 3], $collection->toArray());
        // Result should have merged values
        $this->assertEquals([1, 2, 3, 4, 5, 6], $result->toArray());
    }

    /**
     * Test merge returns new Collection instance
     */
    public function testMergeReturnsNewCollection(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->merge([4, 5, 6]);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertNotSame($collection, $result);
    }

    /**
     * Test merge can be chained
     */
    public function testMergeChaining(): void
    {
        $collection = new Collection([1, 2]);

        $result = $collection
            ->merge([3, 4])
            ->merge([5, 6])
            ->map(fn($value) => $value * 2);

        $this->assertEquals([2, 4, 6, 8, 10, 12], array_values($result->toArray()));
    }

    /**
     * Test merge with CakePHP base Collection
     */
    public function testMergeWithBaseCollection(): void
    {
        $collection = new Collection([1, 2, 3]);
        $baseCollection = new \Cake\Collection\Collection([4, 5, 6]);

        $result = $collection->merge($baseCollection);

        $this->assertEquals([1, 2, 3, 4, 5, 6], $result->toArray());
        $this->assertInstanceOf(Collection::class, $result);
    }

    /**
     * Test merge with multiple arrays
     */
    public function testMergeMultipleArrays(): void
    {
        $collection = new Collection([1, 2]);

        $result = $collection->merge([3, 4], [5, 6], [7, 8]);

        $this->assertEquals([1, 2, 3, 4, 5, 6, 7, 8], $result->toArray());
    }

    /**
     * Test merge with multiple collections
     */
    public function testMergeMultipleCollections(): void
    {
        $collection1 = new Collection([1, 2]);
        $collection2 = new Collection([3, 4]);
        $collection3 = new Collection([5, 6]);

        $result = $collection1->merge($collection2, $collection3);

        $this->assertEquals([1, 2, 3, 4, 5, 6], $result->toArray());
    }

    /**
     * Test merge with mixed arrays and collections
     */
    public function testMergeMixedArraysAndCollections(): void
    {
        $collection = new Collection([1, 2]);
        $collection2 = new Collection([5, 6]);

        $result = $collection->merge([3, 4], $collection2, [7, 8]);

        $this->assertEquals([1, 2, 3, 4, 5, 6, 7, 8], $result->toArray());
    }

    /**
     * Test merge with multiple associative arrays - last value wins
     */
    public function testMergeMultipleAssociativeArrays(): void
    {
        $collection = new Collection(['a' => 1, 'b' => 2]);

        $result = $collection->merge(
            ['b' => 3, 'c' => 4],
            ['c' => 5, 'd' => 6],
        );

        $this->assertEquals([
            'a' => 1,
            'b' => 3,
            'c' => 5, // Last merge wins
            'd' => 6,
        ], $result->toArray());
    }

    /**
     * Test merge with no arguments returns clone
     */
    public function testMergeWithNoArguments(): void
    {
        $collection = new Collection([1, 2, 3]);

        $result = $collection->merge();

        $this->assertEquals([1, 2, 3], $result->toArray());
        $this->assertNotSame($collection, $result);
    }

    /**
     * Test variadic merge in chain
     */
    public function testVariadicMergeInChain(): void
    {
        $collection = new Collection([1, 2]);

        $result = $collection
            ->merge([3, 4], [5, 6])
            ->map(fn($value) => $value * 2)
            ->filter(fn($value) => $value > 4);

        $this->assertEquals([6, 8, 10, 12], array_values($result->toArray()));
    }

    /**
     * Test unique extracts simple property from objects
     * Covers line 341: return $item->{$key};
     */
    public function testUniqueWithObjectProperty(): void
    {
        $obj1 = new stdClass();
        $obj1->id = 1;
        $obj1->name = 'Alice';

        $obj2 = new stdClass();
        $obj2->id = 2;
        $obj2->name = 'Bob';

        $obj3 = new stdClass();
        $obj3->id = 3;
        $obj3->name = 'Alice'; // Duplicate name

        $collection = new Collection([$obj1, $obj2, $obj3]);

        $result = $collection->unique('name');

        $this->assertCount(2, $result);
        $values = array_values($result->toArray());
        $this->assertEquals('Alice', $values[0]->name);
        $this->assertEquals('Bob', $values[1]->name);
    }

    /**
     * Test unique with nested objects using dot notation
     * Covers line 355: $value = $value->{$k};
     */
    public function testUniqueWithNestedObjectProperty(): void
    {
        $user1 = new stdClass();
        $user1->name = 'Alice';

        $user2 = new stdClass();
        $user2->name = 'Bob';

        $user3 = new stdClass();
        $user3->name = 'Alice'; // Duplicate

        $obj1 = new stdClass();
        $obj1->user = $user1;

        $obj2 = new stdClass();
        $obj2->user = $user2;

        $obj3 = new stdClass();
        $obj3->user = $user3;

        $collection = new Collection([$obj1, $obj2, $obj3]);

        $result = $collection->unique('user.name');

        $this->assertCount(2, $result);
        $values = array_values($result->toArray());
        $this->assertEquals('Alice', $values[0]->user->name);
        $this->assertEquals('Bob', $values[1]->user->name);
    }

    /**
     * Test unique handles missing nested object property
     * Covers line 359: return null (missing key in dot notation path)
     */
    public function testUniqueWithMissingNestedProperty(): void
    {
        $user1 = new stdClass();
        $user1->name = 'Alice';

        $obj1 = new stdClass();
        $obj1->user = $user1;

        $obj2 = new stdClass();
        // obj2 has no 'user' property - will return null

        $obj3 = new stdClass();
        // obj3 also has no 'user' property - duplicate null

        $collection = new Collection([$obj1, $obj2, $obj3]);

        $result = $collection->unique('user.name');

        // Should have Alice and one null
        $this->assertCount(2, $result);
    }

    /**
     * Test unique handles missing simple property
     * Covers line 366: return null (missing simple key)
     */
    public function testUniqueWithMissingSimpleProperty(): void
    {
        $obj1 = new stdClass();
        $obj1->name = 'Alice';
        $obj1->age = 25;

        $obj2 = new stdClass();
        $obj2->name = 'Bob';
        // obj2 has no 'age' property - will return null

        $obj3 = new stdClass();
        $obj3->name = 'Charlie';
        // obj3 also has no 'age' property - duplicate null

        $collection = new Collection([$obj1, $obj2, $obj3]);

        $result = $collection->unique('age');

        // Should have age 25 and one null (duplicate nulls are filtered)
        $this->assertCount(2, $result);
    }
}
