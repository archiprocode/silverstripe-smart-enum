<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests;

use ArchiPro\Silverstripe\SmartEnum\DBSmartEnum;
use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\IntEnumItem;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\ORM\Connect\MySQLDatabase;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\DB;

/**
 * How the schema build creates and changes the columns of int-backed enums.
 *
 * @internal
 */
class IntEnumSchemaTest extends SapphireTest
{
    private const TABLE = 'IntEnumSchemaTest';

    /**
     * Test classes live under tests/php and are not in the Silverstripe class manifest.
     */
    protected bool $doSetSupportedModuleLocaleToUS = false;

    /**
     * @var array<int, string>
     */
    protected static $fixture_file = [];

    protected $usesDatabase = true;

    /**
     * ALTER and CREATE commit implicitly, so a transaction cannot undo these tests.
     */
    protected $usesTransactions = false;

    protected function setUp(): void
    {
        parent::setUp();

        // MySQL reports the framework's default utf8 as utf8mb3, which makes every build alter ENUM columns.
        Config::modify()->set(MySQLDatabase::class, 'charset', 'utf8mb4');
        Config::modify()->set(MySQLDatabase::class, 'collation', 'utf8mb4_unicode_ci');
    }

    protected function tearDown(): void
    {
        DB::query(sprintf('DROP TABLE IF EXISTS "%s"', IntEnumSchemaTest::TABLE));
        parent::tearDown();
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public function newColumnProvider(): array
    {
        return [
            'ENUM' => ['LevelEnum', "/^enum\('0','1','3'\)/"],
            'ENUM with a default' => ['LevelWithDefaultEnum', "/^enum\('0','1','3'\).* default '1'$/"],
            'ENUM with a default of 0' => ['LevelWithZeroDefaultEnum', "/^enum\('0','1','3'\).* default '0'$/"],
            'INT' => ['LevelInt', '/^int(\(11\))?$/'],
            'INT with a default' => ['LevelWithDefaultInt', "/^int(\(11\))? default '1'$/"],
            'INT with a default of 0' => ['LevelWithZeroDefaultInt', "/^int(\(11\))? default '0'$/"],
        ];
    }

    /**
     * @dataProvider newColumnProvider
     */
    public function testNewColumnIsNullableAndStableAcrossBuilds(string $field, string $expectedType): void
    {
        $spec = IntEnumItem::FIELDS[$field];

        $this->assertTrue($this->build($spec), 'The first build creates the column');
        $this->assertMatchesRegularExpression($expectedType, $this->columnType());

        DB::query(sprintf('INSERT INTO "%s" ("Value") VALUES (\'0\'), (\'3\')', IntEnumSchemaTest::TABLE));

        $this->assertFalse($this->build($spec), 'The second build wants no changes');
        $this->assertSame(['0', '3'], $this->storedValues());
    }

    public function testIntColumnHoldingNullIsStableAcrossBuilds(): void
    {
        $this->createTable('int(11)', '0', 'NULL');

        $this->assertFalse($this->build(IntEnumItem::FIELDS['LevelInt']));
        $this->assertSame(['0', null], $this->storedValues());
    }

    /**
     * The framework adds each stored value to an ENUM column's members, and reads NULL as a blank one. Core Enum
     * fields do the same.
     */
    public function testEnumColumnHoldingNullGainsABlankMemberOnce(): void
    {
        $spec = IntEnumItem::FIELDS['LevelEnum'];
        $this->build($spec);
        DB::query(sprintf('INSERT INTO "%s" ("Value") VALUES (\'0\'), (NULL)', IntEnumSchemaTest::TABLE));

        $this->assertTrue($this->build($spec));
        $this->assertStringStartsWith("enum('0','1','3','')", $this->columnType());

        $this->assertFalse($this->build($spec), 'The third build wants no changes');
        $this->assertSame(['0', null], $this->storedValues());
    }

    public function testExistingNotNullIntColumnBecomesNullable(): void
    {
        $this->createTable("int(11) not null default '1'", "'0'", "'1'", "'3'");

        $this->build(IntEnumItem::FIELDS['LevelWithDefaultInt']);

        $this->assertMatchesRegularExpression("/^int(\(11\))? default '1'$/", $this->columnType());
        $this->assertSame(['0', '1', '3'], $this->storedValues());
    }

    public function testSiteWideSettingBuildsANullableIntColumn(): void
    {
        DBSmartEnum::config()->set('default_use_native_db_enum', false);

        $this->build(IntEnumItem::FIELDS['LevelWithDefaultEnum']);

        $this->assertMatchesRegularExpression("/^int(\(11\))? default '1'$/", $this->columnType());
    }

    /**
     * Runs a schema build for one column.
     *
     * @return bool Whether the build had anything to change
     */
    private function build(string $fieldSpec): bool
    {
        $changed = false;
        // Each dev/build is a new process, which reads the stored values again.
        DataObject::reset();

        $schema = DB::get_schema();
        $schema->quiet();
        $schema->schemaUpdate(function () use ($schema, $fieldSpec, &$changed) {
            DB::require_table(IntEnumSchemaTest::TABLE, ['Value' => $fieldSpec]);
            $changed = $schema->doesSchemaNeedUpdating();
        });

        return $changed;
    }

    private function createTable(string $columnDefinition, string ...$sqlValues): void
    {
        DB::query(sprintf(
            'CREATE TABLE "%s" ("ID" int(11) not null auto_increment primary key, "Value" %s)',
            IntEnumSchemaTest::TABLE,
            $columnDefinition
        ));
        $rows = implode('), (', $sqlValues);
        DB::query(sprintf('INSERT INTO "%s" ("Value") VALUES (%s)', IntEnumSchemaTest::TABLE, $rows));
    }

    private function columnType(): string
    {
        return DB::get_schema()->fieldList(IntEnumSchemaTest::TABLE)['Value'];
    }

    /**
     * @return list<string|null>
     */
    private function storedValues(): array
    {
        $values = DB::query(sprintf('SELECT "Value" FROM "%s" ORDER BY "ID"', IntEnumSchemaTest::TABLE))->column();

        return array_map(fn ($value) => $value === null ? null : (string) $value, $values);
    }
}
