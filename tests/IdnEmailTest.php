<?php

namespace Opis\JsonSchema\Test;

use Opis\JsonSchema\Formats\IriFormats;
use Opis\JsonSchema\Validator;
use PHPUnit\Framework\TestCase;

/**
 * IDNA rules apply to the domain of an address, not to its local part.
 */
class IdnEmailTest extends TestCase
{
    public function emailProvider(): array
    {
        return [
            ['joe@example.com', true],
            ['joe-@example.com', true],
            ['-joe@example.com', true],
            ['ab--cd@example.com', true],
            ['Ünal-@example.com', true],
            ['δοκιμή@example.com', true],
            ['jo..e@example.com', false],
            ['é..é@example.com', false],
            ['é é@example.com', false],
            ['@example.com', false],
            ['joe', false],
        ];
    }

    /**
     * @dataProvider emailProvider
     */
    public function testOnlyTheDomainIsConverted(string $value, bool $valid)
    {
        $idn = static fn(string $part): ?string => $part === 'example.com' ? $part : null;

        $this->assertSame($valid, IriFormats::idnEmail($value, $idn));
    }

    /**
     * @dataProvider emailProvider
     * @requires extension intl
     */
    public function testIdnEmailFormat(string $value, bool $valid)
    {
        $schema = (object)['type' => 'string', 'format' => 'idn-email'];

        $this->assertSame($valid, (new Validator())->validate($value, $schema)->isValid());
    }

    /**
     * @requires extension intl
     */
    public function testDomainIsStillChecked()
    {
        $this->assertTrue(IriFormats::idnEmail('joe-@bücher.de'));
        $this->assertFalse(IriFormats::idnEmail('joe@-bücher.de'));
    }
}
