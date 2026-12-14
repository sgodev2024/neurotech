<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anvinh_rfqs', function (Blueprint $t) {
            $t->text('internal_notes')->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('anvinh_rfqs', function (Blueprint $t) {
            $t->dropIndex(['status', 'created_at']);
            $t->dropConstrainedForeignId('handled_by');
            $t->dropColumn('internal_notes');
        });
    }
};
