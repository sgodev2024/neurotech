<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $legacyFooterColumns = [
        'footer_description',
        'footer_address',
        'footer_phone',
        'footer_email',
        'footer_facebook',
        'footer_instagram',
        'footer_youtube',
        'footer_zalo',
        'footer_copyright',
    ];

    private array $transferMap = [
        'footer_address' => 'address',
        'footer_phone' => 'phone',
        'footer_email' => 'email',
        'footer_facebook' => 'link_fb',
        'footer_instagram' => 'link_ig',
        'footer_youtube' => 'link_youtube',
        'footer_zalo' => 'zalo_number',
        'footer_copyright' => 'copyright',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('sgo_config')) {
            return;
        }

        $this->ensureGeneralColumnsExist();
        $this->transferLegacyData();
        $this->dropLegacyColumns();
    }

    public function down(): void
    {
        if (! Schema::hasTable('sgo_config')) {
            return;
        }

        // Rollback restores only the removed column structure; it does not copy duplicated data back.
        if (! Schema::hasColumn('sgo_config', 'footer_description')) {
            Schema::table('sgo_config', function (Blueprint $table) {
                $table->text('footer_description')->nullable();
            });
        }

        foreach (array_diff($this->legacyFooterColumns, ['footer_description']) as $column) {
            if (! Schema::hasColumn('sgo_config', $column)) {
                Schema::table('sgo_config', function (Blueprint $table) use ($column) {
                    $table->string($column)->nullable();
                });
            }
        }
    }

    private function ensureGeneralColumnsExist(): void
    {
        if (! Schema::hasColumn('sgo_config', 'link_youtube')) {
            Schema::table('sgo_config', function (Blueprint $table) {
                $table->string('link_youtube', 1000)->nullable()->after('link_ig');
            });
        }
    }

    private function transferLegacyData(): void
    {
        $availableTransfers = collect($this->transferMap)
            ->filter(fn (string $target, string $source) => Schema::hasColumn('sgo_config', $source)
                && Schema::hasColumn('sgo_config', $target))
            ->all();

        if (empty($availableTransfers)) {
            return;
        }

        $columns = collect(['id'])
            ->merge(array_keys($availableTransfers))
            ->merge(array_values($availableTransfers))
            ->unique()
            ->values()
            ->all();

        DB::table('sgo_config')
            ->select($columns)
            ->orderBy('id')
            ->chunkById(100, function ($configs) use ($availableTransfers) {
                foreach ($configs as $config) {
                    $updates = [];

                    foreach ($availableTransfers as $source => $target) {
                        if ($this->isBlank($config->{$target} ?? null) && ! $this->isBlank($config->{$source} ?? null)) {
                            $updates[$target] = $config->{$source};
                        }
                    }

                    if (! empty($updates)) {
                        DB::table('sgo_config')
                            ->where('id', $config->id)
                            ->update($updates);
                    }
                }
            });
    }

    private function dropLegacyColumns(): void
    {
        foreach ($this->legacyFooterColumns as $column) {
            if (Schema::hasColumn('sgo_config', $column)) {
                Schema::table('sgo_config', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }

    private function isBlank(mixed $value): bool
    {
        return $value === null || trim((string) $value) === '';
    }
};
