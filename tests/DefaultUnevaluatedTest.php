<?php

namespace Opis\JsonSchema\Test;

use Opis\JsonSchema\Formats\DateTimeFormats;
use Opis\JsonSchema\Formats\IriFormats;
use Opis\JsonSchema\Formats\MiscFormats;
use Opis\JsonSchema\JsonPointer;
use Opis\JsonSchema\Parsers\SchemaParser;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

/**
 * PCRE's `$` also matches before a trailing newline. Every value here is valid as given and must be refused with a
 * newline appended.
 */

namespace Opis\JsonSchema\Test;

use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

class DefaultUnevaluatedTest extends TestCase
{
    public function schemasProvider(): array
    {
        $style = '{"properties":{"style":{"type":"string","default":"simple"}}}';

        return [
            'if/then' => ['{
                "type": "object",
                "properties": {"in": {"type": "string"}},
                "if": {"properties": {"in": {"const": "path"}}},
                "then": ' . $style . ',
                "unevaluatedProperties": false
            }'],
            'allOf' => ['{
                "type": "object",
                "properties": {"in": {"type": "string"}},
                "allOf": [' . $style . '],
                "unevaluatedProperties": false
            }'],
            '$ref' => ['{
                "type": "object",
                "$defs": {"style": ' . $style . '},
                "properties": {"in": {"type": "string"}},
                "$ref": "#/$defs/style",
                "unevaluatedProperties": false
            }'],
            'object default in subschema' => ['{
                "type": "object",
                "properties": {"in": {"type": "string"}},
                "allOf": [{"default": {"style": "simple"}}],
                "unevaluatedProperties": false
            }'],
        ];
    }

    /**
     * @dataProvider schemasProvider
     */
    public function testDefaultsFromSubschemasAreEvaluated(string $schema)
    {
        $validator = new Validator();
        $schema = json_decode($schema);

        $data = (object)['in' => 'path'];
        $result = $validator->validate($data, $schema);
        $this->assertTrue($result->isValid());
        $this->assertSame('simple', $data->style);

        $data = (object)['in' => 'path', 'extra' => 1];
        $error = $validator->validate($data, $schema)->error();
        $this->assertNotNull($error);
        $this->assertSame('unevaluatedProperties', $error->keyword());
        $this->assertSame(['extra'], $error->args()['properties']);
    }
}
