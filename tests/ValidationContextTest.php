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

use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

class ValidationContextTest extends TestCase
{
    public function testUnevaluatedItemsPreserveInputKeyOrder()
    {
        $schema = (object) [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'prefixItems' => [(object) ['type' => 'integer']],
            'unevaluatedItems' => false,
        ];
        $validator = new Validator();

        $this->assertTrue($validator->validate([1], $schema)->isValid());
        $error = $validator->validate([2 => 'a', 0 => 1, 1 => 'b'], $schema)->error();
        $this->assertSame('unevaluatedItems', $error->keyword());
        $this->assertSame(['indexes' => [2, 1]], $error->args());
    }
}