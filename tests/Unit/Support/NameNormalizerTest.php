<?php

namespace Tests\Unit\Support;

use App\Support\NameNormalizer;
use PHPUnit\Framework\TestCase;

class NameNormalizerTest extends TestCase
{
    public function test_normalizes_case_accents_and_spaces(): void
    {
        $this->assertSame('koffi adjo', NameNormalizer::normalize('  Köffi   Adjo '));
    }

    public function test_returns_empty_string_for_null(): void
    {
        $this->assertSame('', NameNormalizer::normalize(null));
    }
}
