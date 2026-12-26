<?php

namespace Tests\Unit;

use App\Support\ArabicText;
use PHPUnit\Framework\TestCase;

class ArabicTextTest extends TestCase
{
    public function test_letters_are_joined_and_drawn_from_the_right(): void
    {
        // Seen + lam-alef + meem, last letter first.
        $this->assertSame("\u{FEE1}\u{FEFC}\u{FEB3}", ArabicText::forPdf('سلام'));
        // Dal does not join the letter after it.
        $this->assertSame("\u{FEAD}\u{FE8D}\u{FEA9}", ArabicText::forPdf('دار'));
        // A hamza on its own joins neither side.
        $this->assertSame("\u{FE80}\u{FE8E}\u{FEE3}", ArabicText::forPdf('ماء'));
        $this->assertSame(ArabicText::forPdf('محمد'), ArabicText::forPdf('مُحَمَّد'));
    }

    public function test_numbers_and_codes_keep_their_order(): void
    {
        $this->assertSame('83,250 '.ArabicText::forPdf('مبلغ'), ArabicText::forPdf('مبلغ 83,250'));
        $this->assertStringContainsString('2027-01-31', ArabicText::forPdf('من 2027-01-31 إلى 2027-02-28'));
        $this->assertStringStartsWith('2027-02-28', ArabicText::forPdf('من 2027-01-31 إلى 2027-02-28'));
        $this->assertStringContainsString('LG Smart TV', ArabicText::forPdf('شاشة LG Smart TV كبيرة'));
        $this->assertStringStartsWith('(5) ', ArabicText::forPdf('قسط (5)'));

        foreach (['CON-000001', '07701234567', '3/12', '25%', '—', ''] as $text) {
            $this->assertSame($text, ArabicText::forPdf($text));
        }
    }
}
