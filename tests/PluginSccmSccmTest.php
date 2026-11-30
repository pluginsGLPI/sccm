<?php

/**
 * -------------------------------------------------------------------------
 * SCCM plugin for GLPI
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of SCCM.
 *
 * SCCM is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * SCCM is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with SCCM. If not, see <http://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @author    François Legastelois
 * @copyright Copyright (C) 2014-2023 by SCCM plugin team.
 * @license   GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/pluginsGLPI/sccm
 * -------------------------------------------------------------------------
 */

use Glpi\Tests\GLPITestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class PluginSccmSccmTest extends GLPITestCase
{
    private function callSanitizeRow(array $row): array
    {
        $sccm = (new ReflectionClass(PluginSccmSccm::class))->newInstanceWithoutConstructor();

        return (new ReflectionMethod(PluginSccmSccm::class, 'sanitizeRow'))->invoke($sccm, $row);
    }

    public function testSanitizeRowPreservesCleanString(): void
    {
        $result = $this->callSanitizeRow(['name' => 'Intel(R) Corporation']);
        $this->assertSame('Intel(R) Corporation', $result['name']);
    }

    public function testSanitizeRowPreservesNonStringValues(): void
    {
        $result = $this->callSanitizeRow(['int' => 42, 'null' => null, 'bool' => true]);
        $this->assertSame(42, $result['int']);
        $this->assertNull($result['null']);
        $this->assertTrue($result['bool']);
    }

    public function testSanitizeRowPreservesValidXmlWhitespace(): void
    {
        $result = $this->callSanitizeRow(['ws' => "line1\ttabbed\nline2\rreturn"]);
        $this->assertSame("line1\ttabbed\nline2\rreturn", $result['ws']);
    }

    #[DataProvider('illegalXmlCharProvider')]
    public function testSanitizeRowStripsIllegalXmlChars(string $input, string $expected): void
    {
        $result = $this->callSanitizeRow(['v' => $input]);
        $this->assertSame($expected, $result['v']);
    }

    public static function illegalXmlCharProvider(): iterable
    {
        yield 'null byte NCHAR padding'        => ["Intel\x00\x00\x00",           'Intel'];
        yield 'null byte mid-string'           => ["Inte\x00l",                   'Intel'];
        yield 'U+FFFE noncharacter'            => ["Intel\xEF\xBF\xBE",           'Intel'];
        yield 'U+FFFF noncharacter'            => ["Intel\xEF\xBF\xBF",           'Intel'];
        yield 'U+FFFE and U+FFFF combined'     => ["Corp\xEF\xBF\xBE\xEF\xBF\xBF", 'Corp'];
        yield 'SOH U+0001'                     => ["Intel\x01Corp",               'IntelCorp'];
        yield 'control chars U+0001–U+0008'    => ["A\x01\x02\x03\x04\x05\x06\x07\x08Z", 'AZ'];
        yield 'vertical tab U+000B'            => ["Intel\x0BCorp",               'IntelCorp'];
        yield 'form feed U+000C'               => ["Intel\x0CCorp",               'IntelCorp'];
        yield 'control chars U+000E–U+001F'    => ["A\x0E\x0F\x10\x1FZ",         'AZ'];
        yield 'issue #181 production value'    => [
            "Intel(R) Corporation\xEF\xBF\xBE\xEF\xBF\xBF",
            'Intel(R) Corporation',
        ];
    }

    public function testSanitizeRowProducesLoadableXml(): void
    {
        $dirty = "Publisher\x01With\x0BControl\xEF\xBF\xBFChars\x00trailing";
        $result = $this->callSanitizeRow(['pub' => $dirty]);

        $sxml = new SimpleXMLElement(
            "<?xml version='1.0' encoding='UTF-8'?><R><PUBLISHER></PUBLISHER></R>",
        );
        $sxml->PUBLISHER[0] = $result['pub'];
        $file = sys_get_temp_dir() . '/sccm_test_' . uniqid() . '.ocs';
        $sxml->asXML($file);

        libxml_use_internal_errors(true);
        $loaded = simplexml_load_file($file, 'SimpleXMLElement', LIBXML_NOCDATA);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        unlink($file);

        $this->assertNotFalse($loaded, 'XML must be loadable after sanitization');
        $this->assertEmpty($errors, 'No libxml errors expected');
        $this->assertSame('PublisherWithControlCharstrailing', (string) $loaded->PUBLISHER);
    }

    public function testGetcomputerQueryBaseStructure(): void
    {
        $query = PluginSccmSccm::getcomputerQuery();

        $this->assertStringContainsString('FROM Computer_System_DATA csd', $query);
        $this->assertStringContainsString("WHERE csd.MachineID is not null and csd.MachineID != ''", $query);
    }

    public function testGetcomputerQueryWithoutCollectionHasNoFilter(): void
    {
        $query = PluginSccmSccm::getcomputerQuery();

        $this->assertStringNotContainsString('v_FullCollectionMembership', $query);
    }

    public function testGetcomputerQueryEmptyCollectionHasNoFilter(): void
    {
        $query = PluginSccmSccm::getcomputerQuery('');

        $this->assertStringNotContainsString('v_FullCollectionMembership', $query);
    }

    public function testGetcomputerQueryWithCollectionAddsSubquery(): void
    {
        $query = PluginSccmSccm::getcomputerQuery('All Workstations');

        $this->assertStringContainsString('AND csd.MachineID IN', $query);
        $this->assertStringContainsString('v_FullCollectionMembership', $query);
        $this->assertStringContainsString("WHERE vc.Name = N'All Workstations'", $query);
    }

    public function testGetcomputerQueryEscapesSingleQuote(): void
    {
        $query = PluginSccmSccm::getcomputerQuery("O'Brien");

        $this->assertStringContainsString("N'O''Brien'", $query);
        $this->assertStringNotContainsString("N'O'Brien'", $query);
    }

    public function testGetcomputerQueryEscapesMultipleSingleQuotes(): void
    {
        $query = PluginSccmSccm::getcomputerQuery("It's O'Brien's");

        $this->assertStringContainsString("N'It''s O''Brien''s'", $query);
    }

    public function testDeviceQueriesAreBatchable(): void
    {
        $sccm    = (new ReflectionClass(PluginSccmSccm::class))->newInstanceWithoutConstructor();
        $queries = (new ReflectionMethod(PluginSccmSccm::class, 'getDeviceQueries'))->invoke($sccm);

        $this->assertSame(
            ['processors', 'network', 'software', 'memories', 'videos', 'sounds', 'storages', 'medias'],
            array_keys($queries),
        );
        foreach ($queries as $type => $query) {
            $this->assertStringContainsString('{device_ids}', $query, $type);
            $this->assertStringContainsString('"__device_id"', $query, $type);
        }
    }

    public function testPrefetchQueriesEachTypeOnceWithAllIds(): void
    {
        $sccm    = (new ReflectionClass(PluginSccmSccm::class))->newInstanceWithoutConstructor();
        $sccm_db = $this->getMockBuilder(PluginSccmSccmdb::class)->disableOriginalConstructor()->getMock();

        $calls = [];
        $sccm_db->expects($this->exactly(8))->method('exec_query')
            ->willReturnCallback(function (string $query, array $params) use (&$calls) {
                $calls[] = [$query, $params];
                return $query;
            });
        $memory_rows = [
            ['__device_id' => 42, 'Mem-Capacity' => 8192],
            ['__device_id' => 43, 'Mem-Capacity' => 4096],
            ['__device_id' => 42, 'Mem-Capacity' => 2048],
        ];
        $sccm_db->method('fetch_assoc')->willReturnCallback(
            function (string $query) use (&$memory_rows) {
                return str_contains($query, 'v_GS_PHYSICAL_MEMORY') ? array_shift($memory_rows) : null;
            },
        );

        $sccm->prefetch($sccm_db, [42, 43, 44]);

        foreach ($calls as [$query, $params]) {
            $this->assertStringNotContainsString('{device_ids}', $query);
            $placeholders = substr_count($query, 'IN (?,?,?)');
            $this->assertGreaterThan(0, $placeholders, $query);
            $this->assertSame(substr_count($query, '?'), count($params), $query);
            $this->assertSame(array_merge(...array_fill(0, $placeholders, [42, 43, 44])), $params, $query);
        }

        // Software is a UNION of the 32 and 64 bits views: the ids are bound twice
        $software = array_values(array_filter($calls, fn($c) => str_contains($c[0], 'v_GS_ADD_REMOVE_PROGRAMS_64')));
        $this->assertCount(1, $software);
        $this->assertSame([42, 43, 44, 42, 43, 44], $software[0][1]);

        // Rows are grouped by device and "__device_id" is removed
        $this->assertSame([['Mem-Capacity' => 8192], ['Mem-Capacity' => 2048]], $sccm->getMemories($sccm_db, 42));
        $this->assertSame([['Mem-Capacity' => 4096]], $sccm->getMemories($sccm_db, 43));
        $this->assertSame([], $sccm->getMemories($sccm_db, 44));
    }

    public function testPrefetchedDevicesAreServedFromMemory(): void
    {
        $sccm    = (new ReflectionClass(PluginSccmSccm::class))->newInstanceWithoutConstructor();
        $sccm_db = $this->getMockBuilder(PluginSccmSccmdb::class)->disableOriginalConstructor()->getMock();
        $sccm_db->expects($this->never())->method('exec_query');

        $row = ['Mem-Capacity' => 8192];
        (new ReflectionProperty(PluginSccmSccm::class, 'prefetched'))->setValue($sccm, ['memories' => [42 => [$row, $row]]]);
        (new ReflectionProperty(PluginSccmSccm::class, 'prefetched_ids'))->setValue($sccm, [42 => true, 43 => true]);

        $this->assertSame([$row, $row], $sccm->getMemories($sccm_db, '42'));
        $this->assertSame([$row], $sccm->getMemories($sccm_db, 42, 1));
        // Prefetched device without data of this type: no fallback query
        $this->assertSame([], $sccm->getMemories($sccm_db, 43));
        $this->assertSame([], $sccm->getSoftware($sccm_db, 43));
        $this->assertSame([], $sccm->getDatas($sccm_db, 'unknown', 42));
    }
}
