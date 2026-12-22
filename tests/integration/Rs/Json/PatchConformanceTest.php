<?php
namespace Rs\Json;

use PHPUnit\Framework\TestCase;
use Rs\Json\Patch;
use Rs\Json\Patch\InvalidOperationException;

class PatchConformanceTest extends TestCase
{
    public function testAddRejectsMalformedArrayIndexes()
    {
        $cases = array(
            array('{"bar":[1,2]}', '/bar/-1'),
            array('{"bar":[1,2]}', '/bar/baz'),
            array('{"bar":[1,2]}', '/bar/01'),
            array('["foo","sil"]', '/bar'),
            array('["foo","sil"]', '/1e0'),
        );

        foreach ($cases as $case) {
            $patchDocument = \json_encode(array(array('op' => 'add', 'path' => $case[1], 'value' => 5)));
            try {
                (new Patch($case[0], $patchDocument))->apply();
                $this->fail($case[1] . ' was accepted');
            } catch (InvalidOperationException $e) {
                $this->assertSame('Invalid array index', $e->getMessage());
            }
        }
    }

    public function testEmptyPatchKeepsDocument()
    {
        foreach (array('{}', '{"foo":1}', '["foo"]') as $document) {
            $this->assertSame($document, (new Patch($document, '[]'))->apply());
        }
    }

    public function testNestedObjectMemberOrderDoesNotAffectTest()
    {
        $document = '{"foo":[{"foo":1,"bar":2}]}';
        $patchDocument = '[{"op":"test","path":"/foo","value":[{"bar":2,"foo":1}]}]';

        $this->assertSame($document, (new Patch($document, $patchDocument))->apply());
    }
}
