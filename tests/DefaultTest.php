<?php

namespace Opis\JsonSchema\Test;

use Opis\JsonSchema\CompliantValidator;
use PHPUnit\Framework\TestCase;

class DefaultTest extends TestCase
{
    private function validator(bool $allowDefaults = true): CompliantValidator
    {
        $validator = new CompliantValidator();
        $validator->parser()->setOption('allowDefaults', $allowDefaults);
        return $validator;
    }

    private function schema(): object
    {
        return (object)[
            'type' => 'object',
            'properties' => (object)[
                'myFieldA' => (object)['type' => 'string', 'default' => 'a'],
                'myFieldB' => (object)['type' => 'string', 'default' => 'b'],
                'myFieldC' => (object)['type' => 'string', 'default' => 'c'],
                'myFieldD' => (object)['type' => 'string'],
            ],
            'default' => (object)['myFieldD' => 'd'],
        ];
    }

    public function testDefaultsAreAppliedToValidData()
    {
        $data = (object)['myFieldA' => 'x', 'myFieldB' => ''];
        $result = $this->validator()->validate($data, $this->schema());

        $this->assertTrue($result->isValid());
        $this->assertSame('c', $data->myFieldC);
        $this->assertSame('d', $data->myFieldD);
    }

    public function testDefaultsAreAppliedEvenWhenAnotherPropertyIsInvalid()
    {
        // myFieldA is null but must be a string; the missing properties
        // should still receive their defaults.
        $data = (object)['myFieldA' => null, 'myFieldB' => ''];
        $result = $this->validator()->validate($data, $this->schema());

        $this->assertFalse($result->isValid());
        $this->assertNull($data->myFieldA);
        $this->assertSame('c', $data->myFieldC);
        $this->assertSame('d', $data->myFieldD);
    }

    public function testDefaultsAreNotAppliedWhenOptionIsDisabled()
    {
        $data = (object)['myFieldA' => null, 'myFieldB' => ''];
        $result = $this->validator(false)->validate($data, $this->schema());

        $this->assertFalse($result->isValid());
        $this->assertObjectNotHasProperty('myFieldC', $data);
        $this->assertObjectNotHasProperty('myFieldD', $data);
    }
}
