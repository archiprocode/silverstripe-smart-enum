<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests;

use ArchiPro\Silverstripe\SmartEnum\DBSmartEnum;
use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\IntEnumItem;
use ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures\TestColor;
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

    private const OTHER_TABLE = 'IntEnumSchemaTestOther';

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
        DB::query(sprintf(
            'DROP TABLE IF EXISTS "%s", "%s"',
            IntEnumSchemaTest::TABLE,
            IntEnumSchemaTest::OTHER_TABLE
        ));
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
     * MySQL converts ENUM to INT by member position, which would turn 0, 1 and 3 into 1, 2 and 3.
     */
    public function testBuildStopsBeforeConvertingAnEnumColumnToInt(): void
    {
        $this->createTable("enum('0','1','3')", "'0'", "'1'", "'3'", 'NULL');

        $message = $this->buildError(IntEnumItem::FIELDS['LevelInt']);

        $this->assertStringContainsString(IntEnumSchemaTest::TABLE . '.Value cannot change from "enum(', $message);
        $this->assertStringContainsString('to INT', $message);
        $this->assertStringContainsString('through a text column first', $message);
        $this->assertStringStartsWith("enum('0','1','3')", $this->columnType());
        $this->assertSame(['0', '1', '3', null], $this->storedValues());
        $this->assertFalse(
            DB::get_schema()->hasTable(IntEnumSchemaTest::OTHER_TABLE),
            'No other change in the same build is applied'
        );
    }

    /**
     * MariaDB converts INT to ENUM by member position. MySQL does it by value, so the build may go ahead there.
     */
    public function testIntColumnOnlyMovesToEnumWhereValuesSurvive(): void
    {
        $this->createTable('int(11)', '0', '1', '3', 'NULL');

        $message = $this->buildError(IntEnumItem::FIELDS['LevelEnum']);

        if (str_contains(DB::get_conn()->getVersion(), 'MariaDB')) {
            $this->assertStringContainsString('.Value cannot change from "int(11)" to ENUM', $message);
            $this->assertStringStartsWith('int', $this->columnType());
        } else {
            $this->assertSame('', $message);
            $this->assertStringStartsWith('enum(', $this->columnType());
        }
        $this->assertSame(['0', '1', '3', null], $this->storedValues());
    }

    public function testIntColumnMovesToEnumThroughText(): void
    {
        $this->createTable('int(11)', '0', '1', '3', 'NULL');

        DB::query(sprintf('ALTER TABLE "%s" MODIFY "Value" varchar(50) NULL', IntEnumSchemaTest::TABLE));
        $this->build(IntEnumItem::FIELDS['LevelEnum']);

        $this->assertStringStartsWith('enum(', $this->columnType());
        $this->assertSame(['0', '1', '3', null], $this->storedValues());
    }

    /**
     * The route the README gives for moving an ENUM column to INT.
     */
    public function testEnumColumnMovesToIntThroughText(): void
    {
        $this->createTable("enum('0','1','3','')", "'0'", "'1'", "'3'", 'NULL', "''");
        $table = IntEnumSchemaTest::TABLE;

        DB::query(sprintf('ALTER TABLE "%s" MODIFY "Value" varchar(50) NULL', $table));
        DB::query(sprintf('UPDATE "%s" SET "Value" = NULL WHERE "Value" = \'\'', $table));
        $this->build(IntEnumItem::FIELDS['LevelInt']);

        $this->assertMatchesRegularExpression('/^int(\(11\))?$/', $this->columnType());
        $this->assertSame(['0', '1', '3', null, null], $this->storedValues());
    }

    public function testStringBackedEnumColumnStillMovesToVarchar(): void
    {
        $this->createTable("enum('red','blue')", "'blue'", 'NULL');

        $this->build(sprintf(
            'SmartEnum("%s", null, array("use_native_db_enum" => false))',
            addslashes(TestColor::class)
        ));

        $this->assertStringStartsWith('varchar(50)', $this->columnType());
        $this->assertSame(['blue', null], $this->storedValues());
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

    /**
     * Runs a schema build that also wants a second table, and returns the error that stopped it.
     */
    private function buildError(string $fieldSpec): string
    {
        // Each dev/build is a new process, which reads the stored values again.
        DataObject::reset();

        $schema = DB::get_schema();
        $schema->quiet();

        try {
            $schema->schemaUpdate(function () use ($fieldSpec) {
                DB::require_table(IntEnumSchemaTest::OTHER_TABLE, ['Value' => $fieldSpec]);
                DB::require_table(IntEnumSchemaTest::TABLE, ['Value' => $fieldSpec]);
            });
        } catch (\RuntimeException $exception) {
            return $exception->getMessage();
        }

        return '';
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
