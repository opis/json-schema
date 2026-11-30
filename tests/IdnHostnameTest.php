<?php

namespace Opis\JsonSchema\Test;

use Opis\JsonSchema\Formats\IriFormats;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

class IdnHostnameTest extends TestCase
{
    public function testEmptyStringIsInvalid()
    {
        $validator = new Validator();
        $schema = (object)['type' => 'string', 'format' => 'idn-hostname'];

        $this->assertTrue($validator->validate('실례.테스트', $schema)->isValid());
        $this->assertFalse($validator->validate('', $schema)->isValid());
        $this->assertFalse(IriFormats::idnHostname(''));
    }
}
