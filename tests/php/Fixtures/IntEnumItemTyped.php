<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures;

use ArchiPro\Silverstripe\SmartEnum\SmartEnumDataExtension;
use SilverStripe\Dev\TestOnly;
use SilverStripe\ORM\DataObject;

/**
 * The same columns as {@see IntEnumItem}, with the typed accessors.
 */
class IntEnumItemTyped extends DataObject implements TestOnly
{
    /**
     * @config
     */
    private static string $table_name = 'IntEnumItemTyped';

    /**
     * @config
     */
    private static array $extensions = [
        SmartEnumDataExtension::class,
    ];

    /**
     * @config
     */
    private static array $db = IntEnumItem::FIELDS;
}
