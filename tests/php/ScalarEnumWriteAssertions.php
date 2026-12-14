<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests;

use SilverStripe\ORM\DB;
use SilverStripe\ORM\DataObject;

/**
 * Shared assertions for scalar SmartEnum writes.
 *
 * @internal
 */
trait ScalarEnumWriteAssertions
{
    private function assign(DataObject $item, string $field, mixed $value, string $writeApi): void
    {
        match ($writeApi) {
            'setField' => $item->setField($field, $value),
            'property' => $item->$field = $value,
            'update' => $item->update([$field => $value]),
            default => throw new \LogicException('Unknown write API ' . $writeApi),
        };
    }

    private function writeOrReject(DataObject $item): void
    {
        try {
            $item->write();
        } catch (\Throwable) {
            // Rejection before the column is updated is a valid fix.
        }
    }

    /**
     * @param callable(): void $assign
     */
    private function assignThenWriteOrReject(DataObject $item, callable $assign): void
    {
        try {
            $assign();
        } catch (\Throwable) {
            return;
        }

        $this->writeOrReject($item);
    }

    /**
     * @param class-string<DataObject> $class
     * @param int|string $outsideValue
     */
    private function assertOutsideValueNotStored(string $class, string $field, $outsideValue): void
    {
        $stored = $class::get()->filter($field, $outsideValue);
        $this->assertSame(
            0,
            $stored->count(),
            'SQL filters must not return a scalar that is not an enum backing value'
        );

        foreach ($class::get() as $row) {
            $this->assertNotEquals($outsideValue, $row->getField($field));
        }
    }

    private function assertColumnIsScalar(string $table, string $field): void
    {
        $fields = DB::get_schema()->fieldList($table);
        $type = $fields[$field] ?? '';
        $this->assertMatchesRegularExpression(
            '/^(varchar|int)/',
            $type,
            $field . ' must be a scalar column for this case'
        );
    }
}
