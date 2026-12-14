<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->syncUsers();
        $this->syncConfig();
        $this->syncCategory();
        $this->syncNews();
        $this->syncHome();
        $this->syncProducts();
        $this->syncOrders();
        $this->syncOrderProduct();
        $this->syncConfigPayments();
        $this->syncConfigFilters();
        $this->syncProductViews();
        $this->syncTransactionHistories();
        $this->createLocationTables();
        $this->createBanksTable();
    }

    public function down(): void
    {
        Schema::dropIfExists('wards');
        Schema::dropIfExists('district');
        Schema::dropIfExists('province');
        Schema::dropIfExists('banks');

        $this->dropColumns('transaction_histories', ['transaction_status']);
        $this->dropColumns('product_views', ['view_count']);
        $this->dropColumns('config_filters', ['option_price', 'location']);
        $this->dropColumns('config_payments', ['type', 'bank_code', 'account_number', 'account_details']);
        $this->dropColumns('sgo_orders', ['fullname', 'user_id', 'payment_status', 'deposit_amount', 'reason']);
        $this->dropColumns('sgo_products', [
            'code',
            'brand_id',
            'tags',
            'discount_type',
            'discount_value',
            'discount_start_date',
            'discount_end_date',
            'module',
            'view_count',
        ]);
        $this->dropColumns('sgo_home', ['image', 'is_published']);
        $this->dropColumns('sgo_news', ['slug']);
        $this->dropColumns('sgo_category', ['description_short']);
        $this->dropColumns('sgo_config', [
            'warehouse',
            'title_seo',
            'description_seo',
            'keywords_seo',
            'content',
            'introduct_title',
            'introduction',
            'icon',
            'support',
            'copyright',
        ]);
        $this->dropColumns('users', ['fb_id']);
    }

    private function syncUsers(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'fb_id')) {
                $table->string('fb_id')->nullable()->after('google_id');
            }
        });

        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('users', 'role_id')) {
            DB::statement('ALTER TABLE users MODIFY role_id INT NOT NULL DEFAULT 2');
        }
    }

    private function syncConfig(): void
    {
        Schema::table('sgo_config', function (Blueprint $table) {
            if (!Schema::hasColumn('sgo_config', 'warehouse')) {
                $table->string('warehouse')->nullable()->after('address');
            }
            if (!Schema::hasColumn('sgo_config', 'title_seo')) {
                $table->string('title_seo')->nullable()->after('path');
            }
            if (!Schema::hasColumn('sgo_config', 'description_seo')) {
                $table->text('description_seo')->nullable()->after('title_seo');
            }
            if (!Schema::hasColumn('sgo_config', 'keywords_seo')) {
                $table->text('keywords_seo')->nullable()->after('description_seo');
            }
            if (!Schema::hasColumn('sgo_config', 'content')) {
                $table->longText('content')->nullable()->after('keywords_seo');
            }
            if (!Schema::hasColumn('sgo_config', 'introduct_title')) {
                $table->string('introduct_title')->nullable()->after('content');
            }
            if (!Schema::hasColumn('sgo_config', 'introduction')) {
                $table->json('introduction')->nullable()->after('introduct_title');
            }
            if (!Schema::hasColumn('sgo_config', 'icon')) {
                $table->string('icon')->nullable()->after('introduction');
            }
            if (!Schema::hasColumn('sgo_config', 'support')) {
                $table->json('support')->nullable()->after('icon');
            }
            if (!Schema::hasColumn('sgo_config', 'copyright')) {
                $table->string('copyright')->nullable()->after('support');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            foreach (['company_name', 'address', 'phone', 'email'] as $column) {
                if (Schema::hasColumn('sgo_config', $column)) {
                    DB::statement("ALTER TABLE sgo_config MODIFY {$column} VARCHAR(255) NULL");
                }
            }
        }
    }

    private function syncCategory(): void
    {
        Schema::table('sgo_category', function (Blueprint $table) {
            if (!Schema::hasColumn('sgo_category', 'description_short')) {
                $table->text('description_short')->nullable()->after('description');
            }
        });
    }

    private function syncNews(): void
    {
        Schema::table('sgo_news', function (Blueprint $table) {
            if (!Schema::hasColumn('sgo_news', 'slug')) {
                $table->string('slug')->nullable()->unique()->after('title');
            }
        });
    }

    private function syncHome(): void
    {
        Schema::table('sgo_home', function (Blueprint $table) {
            if (!Schema::hasColumn('sgo_home', 'image')) {
                $table->string('image')->nullable()->after('content');
            }
            if (!Schema::hasColumn('sgo_home', 'is_published')) {
                $table->boolean('is_published')->default(false)->after('image');
            }
        });
    }

    private function syncProducts(): void
    {
        Schema::table('sgo_products', function (Blueprint $table) {
            if (!Schema::hasColumn('sgo_products', 'code')) {
                $table->string('code')->nullable()->after('id');
            }
            if (!Schema::hasColumn('sgo_products', 'brand_id')) {
                $table->unsignedBigInteger('brand_id')->nullable()->after('fuel_id');
            }
            if (!Schema::hasColumn('sgo_products', 'tags')) {
                $table->text('tags')->nullable()->after('image');
            }
            if (!Schema::hasColumn('sgo_products', 'discount_type')) {
                $table->string('discount_type')->nullable()->default('amount')->after('tags');
            }
            if (!Schema::hasColumn('sgo_products', 'discount_value')) {
                $table->decimal('discount_value', 15, 2)->default(0)->after('discount_type');
            }
            if (!Schema::hasColumn('sgo_products', 'discount_start_date')) {
                $table->dateTime('discount_start_date')->nullable()->after('discount_value');
            }
            if (!Schema::hasColumn('sgo_products', 'discount_end_date')) {
                $table->dateTime('discount_end_date')->nullable()->after('discount_start_date');
            }
            if (!Schema::hasColumn('sgo_products', 'module')) {
                $table->string('module')->nullable()->after('discount_end_date');
            }
            if (!Schema::hasColumn('sgo_products', 'view_count')) {
                $table->unsignedBigInteger('view_count')->default(0)->after('module');
            }
        });

        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('sgo_products', 'quantity')) {
            DB::table('sgo_products')->whereNull('quantity')->update(['quantity' => 0]);
            DB::statement('ALTER TABLE sgo_products MODIFY quantity INT NOT NULL DEFAULT 0');
        }
    }

    private function syncOrders(): void
    {
        Schema::table('sgo_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('sgo_orders', 'fullname')) {
                $table->string('fullname')->nullable()->after('id');
            }
            if (!Schema::hasColumn('sgo_orders', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('email')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('sgo_orders', 'payment_status')) {
                $table->unsignedTinyInteger('payment_status')->default(0)->after('payment_method');
            }
            if (!Schema::hasColumn('sgo_orders', 'deposit_amount')) {
                $table->decimal('deposit_amount', 15, 2)->default(0)->after('payment_status');
            }
            if (!Schema::hasColumn('sgo_orders', 'reason')) {
                $table->text('reason')->nullable()->after('status');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            foreach (['first_name', 'last_name', 'country', 'city'] as $column) {
                if (Schema::hasColumn('sgo_orders', $column)) {
                    DB::statement("ALTER TABLE sgo_orders MODIFY {$column} VARCHAR(255) NULL");
                }
            }

            if (Schema::hasColumn('sgo_orders', 'status')) {
                DB::statement("ALTER TABLE sgo_orders MODIFY status ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending'");
            }
        }
    }

    private function syncConfigPayments(): void
    {
        Schema::table('config_payments', function (Blueprint $table) {
            if (!Schema::hasColumn('config_payments', 'type')) {
                $table->string('type')->nullable()->after('id');
            }
            if (!Schema::hasColumn('config_payments', 'bank_code')) {
                $table->string('bank_code')->nullable()->after('payment_percentage');
            }
            if (!Schema::hasColumn('config_payments', 'account_number')) {
                $table->string('account_number')->nullable()->after('bank_code');
            }
            if (!Schema::hasColumn('config_payments', 'account_details')) {
                $table->json('account_details')->nullable()->after('account_number');
            }
        });

        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasColumn('config_payments', 'published')) {
                DB::statement('ALTER TABLE config_payments MODIFY published TINYINT(1) NOT NULL DEFAULT 0');
            }
            if (Schema::hasColumn('config_payments', 'description')) {
                DB::statement('ALTER TABLE config_payments MODIFY description TEXT NULL');
            }
        }
    }

    private function syncOrderProduct(): void
    {
        if (!Schema::hasTable('order_product') || DB::getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasColumn('order_product', 'p_image')) {
            DB::statement('ALTER TABLE order_product MODIFY p_image VARCHAR(255) NULL');
        }

        if (Schema::hasColumn('order_product', 'p_price')) {
            DB::statement('ALTER TABLE order_product MODIFY p_price DECIMAL(15, 2) NOT NULL DEFAULT 0');
        }
    }

    private function syncConfigFilters(): void
    {
        Schema::table('config_filters', function (Blueprint $table) {
            if (!Schema::hasColumn('config_filters', 'option_price')) {
                $table->text('option_price')->nullable()->after('attribute_id');
            }
            if (!Schema::hasColumn('config_filters', 'location')) {
                $table->integer('location')->default(0)->after('option_price');
            }
        });
    }

    private function syncProductViews(): void
    {
        Schema::table('product_views', function (Blueprint $table) {
            if (!Schema::hasColumn('product_views', 'view_count')) {
                $table->unsignedBigInteger('view_count')->default(1)->after('user_agent');
            }
        });
    }

    private function syncTransactionHistories(): void
    {
        Schema::table('transaction_histories', function (Blueprint $table) {
            if (!Schema::hasColumn('transaction_histories', 'transaction_status')) {
                $table->string('transaction_status')->nullable()->after('transaction_date');
            }
        });
    }

    private function createLocationTables(): void
    {
        if (!Schema::hasTable('province')) {
            Schema::create('province', function (Blueprint $table) {
                $table->unsignedInteger('province_id')->primary();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('district')) {
            Schema::create('district', function (Blueprint $table) {
                $table->unsignedInteger('district_id')->primary();
                $table->unsignedInteger('province_id');
                $table->string('name');
                $table->timestamps();

                $table->foreign('province_id')->references('province_id')->on('province')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('wards')) {
            Schema::create('wards', function (Blueprint $table) {
                $table->unsignedInteger('wards_id')->primary();
                $table->unsignedInteger('district_id');
                $table->string('name');
                $table->timestamps();

                $table->foreign('district_id')->references('district_id')->on('district')->cascadeOnDelete();
            });
        }
    }

    private function createBanksTable(): void
    {
        if (!Schema::hasTable('banks')) {
            Schema::create('banks', function (Blueprint $table) {
                $table->id();
                $table->string('bin')->unique();
                $table->string('name');
                $table->string('code')->nullable();
                $table->timestamps();
            });
        }
    }

    private function dropColumns(string $table, array $columns): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    $blueprint->dropColumn($column);
                }
            }
        });
    }
};
