<?php

namespace Opis\JsonSchema\Test;

use Opis\JsonSchema\Formats\IriFormats;
use PHPUnit\Framework\TestCase;

/**
 * A "%" is only allowed in an IRI as the start of a percent-encoded octet ("%" HEXDIG HEXDIG, RFC 3987).
 */
class IriPercentEncodingTest extends TestCase
{
    public function validProvider(): array
    {
        return [
            ['http://example.com/a%20b'],
            ['http://example.com/a%c3%a9'],
            ['http://example.com/%41?q=%42#f%43'],
            ['http://example.com/é%41'],
            ['http://ƒøø.ßår/ƒøø%2Fbar'],
        ];
    }

    public function invalidProvider(): array
    {
        return [
            ['http://example.com/%'],
            ['http://example.com/%A'],
            ['http://example.com/%6G'],
            ['http://example.com/a%2'],
            ['http://example.com/?q=%'],
            ['http://example.com/#%zz'],
            ['http://ƒøø.ßår/%6G'],
        ];
    }

    /**
     * @dataProvider validProvider
     */
    public function testValidPercentEncoding(string $value)
    {
        $this->assertTrue(IriFormats::iri($value));
        $this->assertTrue(IriFormats::iriReference($value));
    }

    /**
     * @dataProvider invalidProvider
     */
    public function testInvalidPercentEncoding(string $value)
    {
        $this->assertFalse(IriFormats::iri($value));
        $this->assertFalse(IriFormats::iriReference($value));
    }

    public function testInvalidPercentEncodingInRelativeReference()
    {
        $this->assertTrue(IriFormats::iriReference('/a%20b'));
        $this->assertFalse(IriFormats::iriReference('/%6G'));
    }
}
