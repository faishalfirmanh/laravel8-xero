<?php

namespace Tests\Unit\Chat;

use App\Services\Chat\Visa\VisaNlpParser;
use App\Services\Chat\Visa\VisaPricingService;
use PHPUnit\Framework\TestCase;

class VisaChatbotTest extends TestCase
{
    public function testVisaOnlyRegularAndNegotiationFloor()
    {
        $svc = new VisaPricingService();

        // Screenshot #1 case: 2 pax regular = 130 x 2 = 260 USD
        $q0 = $svc->quoteVisaOnly(2, 0, false);
        $this->assertTrue($q0['ok']);
        $this->assertEquals(130.0, $q0['unit_usd']);
        $this->assertEquals(260.0, $q0['total_usd']);
        $this->assertFalse($q0['at_floor']);

        // Nego step 1 = 127 USD
        $q1 = $svc->quoteVisaOnly(2, 1, false);
        $this->assertEquals(127.0, $q1['unit_usd']);

        // Nego step 2 & higher never drop below floor 123 USD
        $q2 = $svc->quoteVisaOnly(2, 2, false);
        $q5 = $svc->quoteVisaOnly(2, 5, false);
        $this->assertEquals(123.0, $q2['unit_usd']);
        $this->assertEquals(246.0, $q2['total_usd']);
        $this->assertTrue($q2['at_floor']);
        $this->assertEquals(123.0, $q5['unit_usd']);
    }

    public function testVisaBusRateTableRegularAndPromo()
    {
        $svc = new VisaPricingService();

        // Exact points from VISA UPDATE 3 DES 26
        $this->assertEquals(159.0, $svc->quoteVisaBus(15, 'regular')['unit_usd']);
        $this->assertEquals(140.0, $svc->quoteVisaBus(25, 'regular')['unit_usd']);
        $this->assertEquals(136.0, $svc->quoteVisaBus(30, 'regular')['unit_usd']);
        $this->assertEquals(132.0, $svc->quoteVisaBus(35, 'regular')['unit_usd']);
        $this->assertEquals(131.0, $svc->quoteVisaBus(38, 'regular')['unit_usd']);
        $this->assertEquals(130.0, $svc->quoteVisaBus(42, 'regular')['unit_usd']);
        $this->assertEquals(129.0, $svc->quoteVisaBus(47, 'regular')['unit_usd']);
        $this->assertEquals(128.0, $svc->quoteVisaBus(50, 'regular')['unit_usd']);

        // Poster promo tiers
        $this->assertEquals(130.0, $svc->quoteVisaBus(35, 'promo')['unit_usd']);
        $this->assertEquals(129.0, $svc->quoteVisaBus(40, 'promo')['unit_usd']);
        $this->assertEquals(128.0, $svc->quoteVisaBus(45, 'promo')['unit_usd']);

        // Out of range -> needs admin quote
        $low = $svc->quoteVisaBus(10, 'regular');
        $high = $svc->quoteVisaBus(55, 'regular');
        $this->assertFalse($low['ok']);
        $this->assertTrue($low['needs_admin_quote']);
        $this->assertFalse($high['ok']);
        $this->assertTrue($high['needs_admin_quote']);
    }

    public function testVisaBrnTwoCitiesVsSingleCityRule()
    {
        $svc = new VisaPricingService();

        // 2 cities: Makkah 4d + Madinah 3d = (4*5 + 3*5) = 35 SAR/pax -> x10 pax = 350 SAR
        $two = $svc->quoteVisaBrn(10, 4, 3, false, 0);
        $this->assertEquals(2, $two['cities_count']);
        $this->assertEquals(5.0, $two['brn_rate_sar_per_day']);
        $this->assertEquals(35.0, $two['brn_sar_per_pax']);
        $this->assertEquals(350.0, $two['brn_total_sar']);

        // 1 city only: Makkah 4d = 4 * 10 = 40 SAR/pax -> x10 pax = 400 SAR
        $one = $svc->quoteVisaBrn(10, 4, 0, false, 0);
        $this->assertEquals(1, $one['cities_count']);
        $this->assertEquals(10.0, $one['brn_rate_sar_per_day']);
        $this->assertEquals(40.0, $one['brn_sar_per_pax']);
        $this->assertEquals(400.0, $one['brn_total_sar']);
    }

    public function testNlpParserExtractsServicesPaxDaysAndNegotiation()
    {
        $parser = new VisaNlpParser();

        $p1 = $parser->parse('Visa only 2 pax');
        $this->assertEquals('visa_only', $p1['service_type']);
        $this->assertEquals(2, $p1['pax_count']);

        $p2 = $parser->parse('Visa + bus 35 pax');
        $this->assertEquals('visa_bus', $p2['service_type']);
        $this->assertEquals(35, $p2['pax_count']);

        $p3 = $parser->parse('Visa + BRN 20 pax Makkah 4 hari Madinah 3 hari');
        $this->assertEquals('visa_brn', $p3['service_type']);
        $this->assertEquals(20, $p3['pax_count']);
        $this->assertEquals(4, $p3['makkah_days']);
        $this->assertEquals(3, $p3['madinah_days']);

        $p4 = $parser->parse('Bisa kurang 120 usd?');
        $this->assertTrue($p4['wants_negotiate']);
        $this->assertEquals(120.0, $p4['offered_price_usd']);
    }
}
