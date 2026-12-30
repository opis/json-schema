<?php
/* ============================================================================
 * Copyright 2020 Zindex Software
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *    http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 * ============================================================================ */

namespace Opis\JsonSchema\Test;

class MultipleTypesTest extends AbstractTest
{
    /**
     * @inheritDoc
     */
    public function validationsProvider(): array
    {
        $schema = "file:///types.json#/definitions/combined";

        return [
            [$schema, true, true],
            [$schema, 0.8, true],
            [$schema, "str", true],
            [$schema, [1, 2, 3], true],
            [$schema, (object)['a' => null], true],
            [$schema, null, false],
            [$schema, 1.1, false],
            [$schema, "a", false],
            [$schema, [1, 2], false],
            [$schema, (object)['b' => ''], false],
        ];
    }

    public function testAnyOfCollectsEvaluatedPropertiesAfterAMatch()
    {
        $schema = json_decode('{
            "$schema": "https://json-schema.org/draft/2020-12/schema",
            "anyOf": [
                {"type": "string"},
                {"properties": {"a": true}, "required": ["a"]},
                {"type": "number"},
                {"properties": {"b": true}, "required": ["b"]}
            ],
            "unevaluatedProperties": false
        }');
        $validator = self::validator();

        $this->assertTrue($validator->validate((object) ['a' => 1, 'b' => 2], $schema)->isValid());

        $error = $validator->validate((object) ['a' => 1, 'c' => 2], $schema)->error();
        $this->assertSame('unevaluatedProperties', $error->keyword());
        $this->assertSame(['properties' => ['c']], $error->args());

        $error = $validator->validate((object) ['c' => 1], $schema)->error();
        $this->assertSame('anyOf', $error->keyword());
        $this->assertCount(4, $error->subErrors());
    }
}