<?php

namespace Tests\Unit;

use App\Support\WhatsApp;
use PHPUnit\Framework\TestCase;

class WhatsAppTest extends TestCase
{
    public function test_iraqi_numbers_are_converted_to_the_international_form(): void
    {
        foreach (['07701234567', '0770 123 4567', '7701234567', '+9647701234567', '009647701234567', '964 0770 1234567'] as $phone) {
            $this->assertSame('9647701234567', WhatsApp::number($phone), $phone);
        }

        foreach ([null, '', '123', '0770123456', '077012345678', '+14155550123'] as $phone) {
            $this->assertNull(WhatsApp::number($phone));
        }
    }

    public function test_the_message_is_encoded(): void
    {
        $this->assertSame('https://wa.me/9647701234567?text='.rawurlencode("سلام & 1\n2"), WhatsApp::link('07701234567', "سلام & 1\n2"));
        $this->assertNull(WhatsApp::link(null, 'x'));
    }
}
