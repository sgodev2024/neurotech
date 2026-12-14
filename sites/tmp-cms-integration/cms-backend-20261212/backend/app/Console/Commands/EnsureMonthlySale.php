<?php

namespace App\Console\Commands;

use App\Services\MonthlySaleManager;
use Illuminate\Console\Command;

class EnsureMonthlySale extends Command
{
    protected $signature = 'monthly-sales:ensure-current';

    protected $description = 'Tạo Sale tháng hiện tại nếu chưa có, giữ nguyên chương trình và sản phẩm cũ';

    public function handle(): int
    {
        $program = MonthlySaleManager::ensureCurrentProgram();
        $this->info("Sale tháng {$program->month}/{$program->year}: #{$program->id}");

        return self::SUCCESS;
    }
}
