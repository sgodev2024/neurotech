<?php
namespace App\Services;

use App\Models\PromotionProgram;

final class CatalogPricingContext
{
    private bool $resolved = false;
    private ?PromotionProgram $monthly = null;

    public function monthlyProgram(): ?PromotionProgram
    {
        if (!$this->resolved) {
            $this->monthly = MonthlySaleService::getActiveProgram();
            $this->resolved = true;
        }
        return $this->monthly;
    }
}
