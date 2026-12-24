<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Validator;
use App\Models\DeliverySlot;
use PHPUnit\Framework\TestCase;

final class DeliverySlotTest extends TestCase
{
    public function testLabels(): void
    {
        $this->assertSame('8h – 11h', DeliverySlot::label('08:00', '11:00'));
        $this->assertSame('14h30 – 17h', DeliverySlot::label('14:30', '17:00'));
        $this->assertSame('8h – 11h', DeliverySlot::label('08:00:00', '11:00:00'));
    }

    public function testTimeRule(): void
    {
        foreach (['08:00', '23:59', '00:00'] as $ok) {
            $this->assertFalse(Validator::make(['t' => $ok], ['t' => 'time'])->fails(), $ok);
        }
        foreach (['24:00', '8:00', '12:60', 'abc', '12h30'] as $bad) {
            $this->assertTrue(Validator::make(['t' => $bad], ['t' => 'time'])->fails(), $bad);
        }
    }
}
