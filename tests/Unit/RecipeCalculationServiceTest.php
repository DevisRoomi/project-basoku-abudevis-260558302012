<?php

namespace Tests\Unit;

use App\Services\RecipeCalculationService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

class RecipeCalculationServiceTest extends TestCase
{
    public function test_round_market_cash_avoids_ieee754_overshoot_and_enforces_500_minimum(): void
    {
        $service = new RecipeCalculationService;

        $this->assertSame(0.0, $service->roundMarketCash(0.0));
        $this->assertSame(500.0, $service->roundMarketCash(60.0));
        $this->assertSame(500.0, $service->roundMarketCash(500.0));
        $this->assertSame(1500.0, $service->roundMarketCash(1200.0));
        $this->assertSame(2500.0, $service->roundMarketCash(2400.0));
        $this->assertSame(2000.0, $service->roundMarketCash(2000.0000000001));
    }

    public function test_custom_spice_ratio_and_blend_ratio_helpers_work_without_framework(): void
    {
        $service = new RecipeCalculationService;

        $this->assertSame(0.05, $service->computeCustomSpiceRatio(0.10));
        $this->assertSame(0.05, $service->computeCustomSpiceRatio(0.20));
        $this->assertSame(0.08, $service->computeCustomSpiceRatio(1.0));
        $this->assertSame(0.12, $service->computeCustomSpiceRatio(2.0));
        $this->assertSame(0.22, $service->computeCustomSpiceRatio(4.5));

        $this->assertSame([1, 1], $service->blendRatioParts('1:1'));
        $this->assertSame([2, 1], $service->blendRatioParts('2:1'));
        $this->assertSame([1, 2], $service->blendRatioParts('1:2'));
        $this->assertSame([3, 1], $service->blendRatioParts('3:1'));

        $this->assertSame('1:1', $service->inferClosestBlendRatio(500.0, 500.0));
        $this->assertSame('2:1', $service->inferClosestBlendRatio(667.0, 333.0));
        $this->assertSame('3:1', $service->inferClosestBlendRatio(750.0, 250.0));
        $this->assertSame('probakso', $service->detectFlourTypeFromName('Tepung ProBakso Premium'));
        $this->assertNull($service->detectFlourTypeFromName('Garam Kasar'));
    }

    public function test_stateless_calculate_computes_default_1kg_seimbang_blend_with_fallback_catalog(): void
    {
        $service = new RecipeCalculationService;

        $result = $service->calculate([
            'calculationMode' => 'weight',
            'budget' => 150000,
            'startType' => 'start_from_zero',
            'meatType' => 'sapi',
            'meatWeight' => 1000,
            'flourMode' => 'blend',
            'flourType' => 'tapioka',
            'secondaryFlourType' => 'sagu',
            'flourBlendRatio' => '1:1',
            'preference' => 'seimbang',
            'customFlourRatio' => 20,
            'useGrinding' => true,
            'skippedCoreSpices' => [],
            'extraItems' => [],
        ], new Collection, null, 15000.0);

        $this->assertNull($result['budgetError']);
        $this->assertNull($result['availabilityError']);
        $this->assertSame(1000, $result['meatWeight']);
        $this->assertSame(192952.0, $result['totalProportionalCost']);
        $this->assertSame(193500.0, $result['totalMarketCost']);
        $this->assertCount(7, $result['coreSpicePreview']);
    }

    public function test_stateless_calculate_budget_binary_search_never_exceeds_budget(): void
    {
        $service = new RecipeCalculationService;

        $result = $service->calculate([
            'calculationMode' => 'budget',
            'budget' => 150000,
            'startType' => 'start_from_zero',
            'meatType' => 'sapi',
            'meatWeight' => 1000,
            'flourMode' => 'blend',
            'flourType' => 'tapioka',
            'secondaryFlourType' => 'sagu',
            'flourBlendRatio' => '1:1',
            'preference' => 'seimbang',
            'customFlourRatio' => 20,
            'useGrinding' => true,
            'skippedCoreSpices' => ['micin-sasa'],
            'extraItems' => [],
        ], new Collection, null, 15000.0);

        $this->assertNull($result['budgetError']);
        $this->assertGreaterThanOrEqual(500, $result['meatWeight']);
        $this->assertLessThanOrEqual(150000.0, $result['totalMarketCost']);
    }
}
