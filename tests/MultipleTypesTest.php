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
    public function testOneOfReportsBranchErrorsOnlyWhenNothingMatches()
    {
        $schema = (object) ['oneOf' => [
            (object) ['type' => 'string'],
            (object) ['type' => 'integer'],
            (object) ['type' => 'number', 'minimum' => 1],
        ]];
        $validator = self::validator();

        $error = $validator->validate([], $schema)->error();
        $this->assertSame('oneOf', $error->keyword());
        $this->assertCount(3, $error->subErrors());

        $this->assertTrue($validator->validate(0, $schema)->isValid());

        $error = $validator->validate(3, $schema)->error();
        $this->assertSame(['matched' => [1, 2]], $error->args());
        $this->assertSame([], $error->subErrors());
    }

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
}