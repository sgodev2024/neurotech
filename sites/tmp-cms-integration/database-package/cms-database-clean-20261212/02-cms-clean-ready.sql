-- Clean CMS database; exported from current An Vinh production schema.
-- Import ONLY into a NEW EMPTY MySQL 8 database selected by the operator.
-- No DROP/TRUNCATE/DELETE/USE, no existing users, no customer/business records.
SET NAMES utf8mb4;
SET @CMS_OLD_FK_CHECKS=@@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS=0;
CREATE TABLE `admin_access_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `permissions` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admin_access_roles_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `anvinh_rfqs` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `contact` json NOT NULL,
  `items` json NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NEW',
  `version` int unsigned NOT NULL DEFAULT '1',
  `access_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `consent` tinyint(1) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `context` json DEFAULT NULL,
  `internal_notes` text COLLATE utf8mb4_unicode_ci,
  `handled_by` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `anvinh_rfqs_user_id_foreign` (`user_id`),
  KEY `anvinh_rfqs_handled_by_foreign` (`handled_by`),
  KEY `anvinh_rfqs_status_created_at_index` (`status`,`created_at`),
  CONSTRAINT `anvinh_rfqs_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `anvinh_rfqs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `api_idempotency` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `scope` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `response` json DEFAULT NULL,
  `http_status` smallint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_idempotency_scope_key_unique` (`scope`,`key`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attribute_values` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `attribute_id` bigint unsigned NOT NULL,
  `value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attribute_values_attribute_value_unique` (`attribute_id`,`value`),
  CONSTRAINT `attribute_values_attribute_id_foreign` FOREIGN KEY (`attribute_id`) REFERENCES `attributes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `attributes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attributes_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `banks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `bin` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `banks_bin_unique` (`bin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `brand_product` (
  `product_id` bigint unsigned NOT NULL,
  `brand_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`product_id`,`brand_id`),
  KEY `brand_product_brand_id_foreign` (`brand_id`),
  CONSTRAINT `brand_product_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE CASCADE,
  CONSTRAINT `brand_product_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sgo_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `brands` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brands_name_unique` (`name`),
  UNIQUE KEY `brands_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `catalog_category_mappings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_key` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_host` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalog_category_mappings_source_key_unique` (`source_key`),
  KEY `catalog_category_mappings_category_id_foreign` (`category_id`),
  CONSTRAINT `catalog_category_mappings_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `sgo_category` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `catalog_collection_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_url` text COLLATE utf8mb4_unicode_ci,
  `category_id` bigint unsigned NOT NULL,
  `actor_id` bigint unsigned NOT NULL,
  `limit_count` int unsigned NOT NULL DEFAULT '2000',
  `duplicate_mode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'review',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `catalog_collection_tasks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `run_id` bigint unsigned NOT NULL,
  `kind` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` text COLLATE utf8mb4_unicode_ci,
  `url_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` json DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `attempts` int unsigned NOT NULL DEFAULT '0',
  `draft_id` bigint unsigned DEFAULT NULL,
  `error` text COLLATE utf8mb4_unicode_ci,
  `started_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalog_collection_tasks_run_id_kind_url_hash_unique` (`run_id`,`kind`,`url_hash`),
  KEY `catalog_collection_tasks_status_index` (`status`),
  CONSTRAINT `catalog_collection_tasks_run_id_foreign` FOREIGN KEY (`run_id`) REFERENCES `catalog_collection_runs` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `catalog_import_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fingerprint` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalog_import_batches_fingerprint_unique` (`fingerprint`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `catalog_import_drafts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_id` bigint unsigned NOT NULL,
  `source_key` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_url` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_data` json NOT NULL,
  `draft` json NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `revision` int unsigned NOT NULL DEFAULT '1',
  `mode` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'create',
  `target_product_id` bigint unsigned DEFAULT NULL,
  `target_snapshot` json DEFAULT NULL,
  `selected_fields` json DEFAULT NULL,
  `product_id` bigint unsigned DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `imported_at` timestamp NULL DEFAULT NULL,
  `review_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `catalog_import_drafts_source_key_unique` (`source_key`),
  KEY `catalog_import_drafts_batch_id_foreign` (`batch_id`),
  KEY `catalog_import_drafts_status_index` (`status`),
  KEY `catalog_import_drafts_product_id_index` (`product_id`),
  CONSTRAINT `catalog_import_drafts_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `catalog_import_batches` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `catalog_import_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `draft_id` bigint unsigned NOT NULL,
  `actor_id` bigint unsigned DEFAULT NULL,
  `action` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `before_data` json DEFAULT NULL,
  `after_data` json DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `catalog_import_events_draft_id_foreign` (`draft_id`),
  CONSTRAINT `catalog_import_events_draft_id_foreign` FOREIGN KEY (`draft_id`) REFERENCES `catalog_import_drafts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `config_filters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `filter_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attribute_id` bigint unsigned DEFAULT NULL,
  `option_price` text COLLATE utf8mb4_unicode_ci,
  `location` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `config_filters_title_unique` (`title`),
  KEY `config_filters_attribute_id_foreign` (`attribute_id`),
  CONSTRAINT `config_filters_attribute_id_foreign` FOREIGN KEY (`attribute_id`) REFERENCES `attributes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `config_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `published` tinyint(1) NOT NULL DEFAULT '0',
  `description` text COLLATE utf8mb4_unicode_ci,
  `payment_percentage` decimal(5,2) NOT NULL DEFAULT '0.00',
  `bank_code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `account_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `account_details` json DEFAULT NULL,
  `qr_code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `contact_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `consent` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `district` (
  `district_id` int unsigned NOT NULL,
  `province_id` int unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`district_id`),
  KEY `district_province_id_foreign` (`province_id`),
  CONSTRAINT `district_province_id_foreign` FOREIGN KEY (`province_id`) REFERENCES `province` (`province_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `history_searches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `keywords` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `introduces` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description_seo` text COLLATE utf8mb4_unicode_ci,
  `keywords_seo` text COLLATE utf8mb4_unicode_ci,
  `description` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_product` (
  `order_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `p_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `p_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `p_price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `p_qty` bigint unsigned NOT NULL,
  `p_sku` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `p_unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `p_spec` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`product_id`,`order_id`),
  KEY `order_product_order_id_foreign` (`order_id`),
  CONSTRAINT `order_product_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `sgo_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_product_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sgo_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_attempts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `provider_code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` bigint unsigned NOT NULL,
  `reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_attempts_provider_code_unique` (`provider_code`),
  UNIQUE KEY `payment_attempts_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_attribute_values` (
  `sgo_product_id` bigint unsigned NOT NULL,
  `attribute_id` bigint unsigned NOT NULL,
  `attribute_value_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  UNIQUE KEY `product_attr_values_unique` (`sgo_product_id`,`attribute_id`,`attribute_value_id`),
  KEY `product_attribute_values_attribute_id_foreign` (`attribute_id`),
  KEY `product_attribute_values_attribute_value_id_foreign` (`attribute_value_id`),
  CONSTRAINT `product_attribute_values_attribute_id_foreign` FOREIGN KEY (`attribute_id`) REFERENCES `attributes` (`id`),
  CONSTRAINT `product_attribute_values_attribute_value_id_foreign` FOREIGN KEY (`attribute_value_id`) REFERENCES `attribute_values` (`id`),
  CONSTRAINT `product_attribute_values_sgo_product_id_foreign` FOREIGN KEY (`sgo_product_id`) REFERENCES `sgo_products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_views` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `ip_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `view_count` bigint unsigned NOT NULL DEFAULT '1',
  `start_time` timestamp NULL DEFAULT NULL,
  `end_time` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_views_product_id_foreign` (`product_id`),
  CONSTRAINT `product_views_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sgo_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `promotion_program_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `promotion_program_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `discount_percent` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prom_prog_prod_unique` (`promotion_program_id`,`product_id`),
  KEY `promotion_program_products_promotion_program_id_index` (`promotion_program_id`),
  KEY `promotion_program_products_product_id_index` (`product_id`),
  CONSTRAINT `promotion_program_products_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sgo_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `promotion_program_products_promotion_program_id_foreign` FOREIGN KEY (`promotion_program_id`) REFERENCES `promotion_programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `promotion_programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_monthly_sale` tinyint(1) NOT NULL DEFAULT '0',
  `show_on_home` tinyint(1) NOT NULL DEFAULT '1',
  `show_on_homepage` tinyint(1) NOT NULL DEFAULT '0',
  `month` tinyint unsigned DEFAULT NULL,
  `year` smallint unsigned DEFAULT NULL,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `banner` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `banner_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `discount_percent` decimal(5,2) DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_brand_promotion` tinyint(1) NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned DEFAULT NULL,
  `show_in_menu` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `promotion_programs_slug_unique` (`slug`),
  KEY `promotion_programs_is_monthly_sale_index` (`is_monthly_sale`),
  KEY `promotion_programs_month_index` (`month`),
  KEY `promotion_programs_year_index` (`year`),
  KEY `promotion_programs_start_date_index` (`start_date`),
  KEY `promotion_programs_end_date_index` (`end_date`),
  KEY `promotion_programs_show_on_home_index` (`show_on_home`),
  KEY `promotion_programs_show_on_homepage_index` (`show_on_homepage`),
  KEY `promotion_programs_brand_id_foreign` (`brand_id`),
  KEY `promotion_programs_is_brand_promotion_index` (`is_brand_promotion`),
  CONSTRAINT `promotion_programs_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `province` (
  `province_id` int unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`province_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seo_index_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seo_index_urls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `content_updated_at` timestamp NULL DEFAULT NULL,
  `check_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unchecked',
  `http_status` smallint unsigned DEFAULT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `checked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `seo_index_urls_path_unique` (`path`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_carts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `session_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_category` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `description_short` text COLLATE utf8mb4_unicode_ci,
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_parent_id` bigint unsigned DEFAULT NULL,
  `title_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description_seo` text COLLATE utf8mb4_unicode_ci,
  `keyword_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `location` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `sgo_category_name_unique` (`name`),
  KEY `sgo_category_category_parent_id_foreign` (`category_parent_id`),
  CONSTRAINT `sgo_category_category_parent_id_foreign` FOREIGN KEY (`category_parent_id`) REFERENCES `sgo_category` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_config` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `warehouse` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_fb` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_ig` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_youtube` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zalo_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description_seo` text COLLATE utf8mb4_unicode_ci,
  `keywords_seo` text COLLATE utf8mb4_unicode_ci,
  `content` longtext COLLATE utf8mb4_unicode_ci,
  `introduct_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `introduction` json DEFAULT NULL,
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `support` json DEFAULT NULL,
  `copyright` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `copyright2` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `maintenance_mode` tinyint(1) NOT NULL DEFAULT '0',
  `footer_column_1_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `footer_column_2_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `footer_column_1_links` json DEFAULT NULL,
  `footer_column_2_links` json DEFAULT NULL,
  `service_sections` json DEFAULT NULL,
  `smtp_config` longtext COLLATE utf8mb4_unicode_ci,
  `search_indexing_enabled` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_config_seo` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description_seo` text COLLATE utf8mb4_unicode_ci,
  `keywords_seo` text COLLATE utf8mb4_unicode_ci,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_contact_channels` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `background_color` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_fuel` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sgo_fuel_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_home` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '0',
  `title_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description_seo` text COLLATE utf8mb4_unicode_ci,
  `keyword_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sgo_home_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_news` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '0',
  `published_at` timestamp NULL DEFAULT NULL,
  `title_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description_seo` text COLLATE utf8mb4_unicode_ci,
  `keyword_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sgo_news_title_unique` (`title`),
  UNIQUE KEY `sgo_news_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `fullname` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `province_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `province_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `commune_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `commune_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line` text COLLATE utf8mb4_unicode_ci,
  `address_schema` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT 'old_3_level',
  `postcode` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `total_price` decimal(18,2) NOT NULL,
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_status` tinyint unsigned NOT NULL DEFAULT '0',
  `deposit_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','confirmed','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shipping_fee_pending` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `sgo_orders_user_id_foreign` (`user_id`),
  KEY `sgo_orders_province_code_index` (`province_code`),
  KEY `sgo_orders_commune_code_index` (`commune_code`),
  CONSTRAINT `sgo_orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_orders_detail` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `product_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sgo_orders_detail_order_id_foreign` (`order_id`),
  CONSTRAINT `sgo_orders_detail_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `sgo_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_origin` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sgo_origin_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_product_image` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `media_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'image',
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `thumbnail_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int unsigned DEFAULT NULL,
  `file_size` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sgo_product_image_product_sort_index` (`product_id`,`sort_order`),
  CONSTRAINT `sgo_product_image_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `sgo_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `quantity` int NOT NULL DEFAULT '0',
  `category_id` int DEFAULT NULL,
  `description_short` text COLLATE utf8mb4_unicode_ci,
  `description` text COLLATE utf8mb4_unicode_ci,
  `promotions_id` int DEFAULT NULL,
  `origin_id` int DEFAULT NULL,
  `fuel_id` int DEFAULT NULL,
  `brand_id` bigint unsigned DEFAULT NULL,
  `title_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keyword_seo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tags` text COLLATE utf8mb4_unicode_ci,
  `discount_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'amount',
  `discount_value` decimal(15,2) NOT NULL DEFAULT '0.00',
  `discount_start_date` datetime DEFAULT NULL,
  `discount_end_date` datetime DEFAULT NULL,
  `module` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `view_count` bigint unsigned NOT NULL DEFAULT '0',
  `import_price` bigint DEFAULT NULL,
  `sell_mode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PUBLIC_PRICE',
  `stock_status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Máy',
  `published` tinyint(1) NOT NULL DEFAULT '1',
  `shipping_fee` bigint unsigned DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `sgo_products_slug_unique` (`slug`),
  UNIQUE KEY `sgo_products_code_unique` (`code`),
  KEY `sgo_products_is_featured_index` (`is_featured`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sgo_promotions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `discount` decimal(8,2) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','inactive','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sgo_promotions_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sliders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `storefront_content` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `video_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `topic` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_index` int DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `verified` tinyint(1) NOT NULL DEFAULT '0',
  `seo_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seo_description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `storefront_content_type_slug_unique` (`type`,`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transaction_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sgo_order_id` bigint unsigned NOT NULL,
  `transaction_amount` decimal(15,2) NOT NULL,
  `transaction_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `transaction_status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transaction_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transaction_histories_sgo_order_id_foreign` (`sgo_order_id`),
  CONSTRAINT `transaction_histories_sgo_order_id_foreign` FOREIGN KEY (`sgo_order_id`) REFERENCES `sgo_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `image` longtext COLLATE utf8mb4_unicode_ci,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `province_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `province_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `commune_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `commune_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line` text COLLATE utf8mb4_unicode_ci,
  `address_schema` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT 'old_text',
  `google_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fb_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `token_expiry` timestamp NULL DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role_id` int NOT NULL DEFAULT '2',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `access_role_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_province_code_index` (`province_code`),
  KEY `users_commune_code_index` (`commune_code`),
  KEY `users_access_role_id_foreign` (`access_role_id`),
  CONSTRAINT `users_access_role_id_foreign` FOREIGN KEY (`access_role_id`) REFERENCES `admin_access_roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `wards` (
  `wards_id` int unsigned NOT NULL,
  `district_id` int unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`wards_id`),
  KEY `wards_district_id_foreign` (`district_id`),
  CONSTRAINT `wards_district_id_foreign` FOREIGN KEY (`district_id`) REFERENCES `district` (`district_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS=@CMS_OLD_FK_CHECKS;

-- Fresh neutral defaults and permitted public reference data.
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (1,CONVERT(X'393730343135' USING utf8mb4),CONVERT(X'56696574696e42616e6b202d204e67c3a26e2068c3a06e6720544d43502043c3b46e67207468c6b0c6a16e67205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'494342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (2,CONVERT(X'393730343336' USING utf8mb4),CONVERT(X'56696574636f6d62616e6b202d204e67c3a26e206861cc806e6720544d4350204e676f61cca369205468c6b0c6a16e67205669c3aacca374204e616d' USING utf8mb4),CONVERT(X'564342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (3,CONVERT(X'393730343138' USING utf8mb4),CONVERT(X'42494456202d204e67c3a26e2068c3a06e6720544d435020c490e1baa7752074c6b02076c3a0205068c3a17420747269e1bb836e205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'42494456' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (4,CONVERT(X'393730343035' USING utf8mb4),CONVERT(X'4167726962616e6b202d204e67c3a26e2068c3a06e67204ec3b46e67206e676869e1bb87702076c3a0205068c3a17420747269e1bb836e204ec3b46e67207468c3b46e205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'564241' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (5,CONVERT(X'393730343438' USING utf8mb4),CONVERT(X'4f4342202d204e67c3a26e2068c3a06e6720544d4350205068c6b0c6a16e6720c490c3b46e67' USING utf8mb4),CONVERT(X'4f4342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (6,CONVERT(X'393730343232' USING utf8mb4),CONVERT(X'4d4242616e6b202d204e67c3a26e2068c3a06e6720544d4350205175c3a26e20c491e1bb9969' USING utf8mb4),CONVERT(X'4d42' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (7,CONVERT(X'393730343037' USING utf8mb4),CONVERT(X'54656368636f6d62616e6b202d204e67c3a26e2068c3a06e6720544d4350204be1bbb9207468c6b0c6a16e67205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'544342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (8,CONVERT(X'393730343136' USING utf8mb4),CONVERT(X'414342202d204e67c3a26e2068c3a06e6720544d435020c381204368c3a275' USING utf8mb4),CONVERT(X'414342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (9,CONVERT(X'393730343332' USING utf8mb4),CONVERT(X'565042616e6b202d204e67c3a26e2068c3a06e6720544d4350205669e1bb8774204e616d205468e1bb8b6e682056c6b0e1bba36e67' USING utf8mb4),CONVERT(X'565042' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (10,CONVERT(X'393730343233' USING utf8mb4),CONVERT(X'545042616e6b202d204e67c3a26e2068c3a06e6720544d4350205469c3aa6e2050686f6e67' USING utf8mb4),CONVERT(X'545042' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (11,CONVERT(X'393730343033' USING utf8mb4),CONVERT(X'5361636f6d62616e6b202d204e67c3a26e2068c3a06e6720544d43502053c3a0692047c3b26e2054c3a069204ce1bb9963' USING utf8mb4),CONVERT(X'535442' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (12,CONVERT(X'393730343337' USING utf8mb4),CONVERT(X'484442616e6b202d204e67c3a26e2068c3a06e6720544d4350205068c3a17420747269e1bb836e205468c3a06e68207068e1bb912048e1bb93204368c3ad204d696e68' USING utf8mb4),CONVERT(X'484442' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (13,CONVERT(X'393730343534' USING utf8mb4),CONVERT(X'566965744361706974616c42616e6b202d204e67c3a26e206861cc806e6720544d4350204261cc896e205669c3aacca374' USING utf8mb4),CONVERT(X'56434342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (14,CONVERT(X'393730343239' USING utf8mb4),CONVERT(X'534342202d204e67c3a26e2068c3a06e6720544d43502053c3a0692047c3b26e' USING utf8mb4),CONVERT(X'534342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (15,CONVERT(X'393730343431' USING utf8mb4),CONVERT(X'564942202d204e67c3a26e206861cc806e6720544d4350205175e1bb91632074e1babf205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'564942' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (16,CONVERT(X'393730343433' USING utf8mb4),CONVERT(X'534842202d204e67c3a26e2068c3a06e6720544d43502053c3a0692047c3b26e202d2048c3a0204ee1bb9969' USING utf8mb4),CONVERT(X'534842' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (17,CONVERT(X'393730343331' USING utf8mb4),CONVERT(X'4578696d62616e6b202d204e67c3a26e2068c3a06e6720544d4350205875e1baa574204e68e1baad70206b68e1baa975205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'454942' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (18,CONVERT(X'393730343236' USING utf8mb4),CONVERT(X'4d5342202d204e67c3a26e2068c3a06e6720544d43502048c3a06e672048e1baa369' USING utf8mb4),CONVERT(X'4d5342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (19,CONVERT(X'353436303334' USING utf8mb4),CONVERT(X'43414b45202d20544d4350205669e1bb8774204e616d205468e1bb8b6e682056c6b0e1bba36e67202d204e67c3a26e2068c3a06e672073e1bb912043414b4520627920565042616e6b' USING utf8mb4),CONVERT(X'43414b45' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (20,CONVERT(X'353436303335' USING utf8mb4),CONVERT(X'5562616e6b202d20544d4350205669e1bb8774204e616d205468e1bb8b6e682056c6b0e1bba36e67202d204e67c3a26e2068c3a06e672073e1bb91205562616e6b20627920565042616e6b' USING utf8mb4),CONVERT(X'5562616e6b' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (21,CONVERT(X'393633333838' USING utf8mb4),CONVERT(X'54696d6f202d204e67c3a26e2068c3a06e672073e1bb912054696d6f2062792042616e20566965742042616e6b202854696d6f2062792042616e20566965742042616e6b29' USING utf8mb4),CONVERT(X'54494d4f' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (22,CONVERT(X'393731303035' USING utf8mb4),CONVERT(X'5669657474656c4d6f6e6579202d2054e1bb956e672043c3b46e672074792044e1bb8b63682076e1bba52073e1bb91205669657474656c202d20436869206e68c3a16e682074e1baad7020c4916fc3a06e2063c3b46e67206e676869e1bb8770207669e1bb856e207468c3b46e67205175c3a26e20c490e1bb9969' USING utf8mb4),CONVERT(X'56544c4d4f4e4559' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (23,CONVERT(X'393731303131' USING utf8mb4),CONVERT(X'564e50544d6f6e6579202d205472756e672074c3a26d2064e1bb8b63682076e1bba52074c3a069206368c3ad6e682073e1bb9120564e50542d20436869206e68c3a16e682054e1bb956e672063c3b46e672074792074727579e1bb816e207468c3b46e672028564e50542046696e7465636829' USING utf8mb4),CONVERT(X'564e50544d4f4e4559' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (24,CONVERT(X'393730343030' USING utf8mb4),CONVERT(X'536169676f6e42616e6b202d204e67c3a26e2068c3a06e6720544d43502053c3a0692047c3b26e2043c3b46e67205468c6b0c6a16e67' USING utf8mb4),CONVERT(X'5347494342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (25,CONVERT(X'393730343039' USING utf8mb4),CONVERT(X'4261634142616e6b202d204e67c3a26e2068c3a06e6720544d43502042e1baaf6320c381' USING utf8mb4),CONVERT(X'424142' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (26,CONVERT(X'393731313333' USING utf8mb4),CONVERT(X'5056636f6d42616e6b20506179202d204e67c3a26e2068c3a06e672073e1bb91205056636f6d42616e6b' USING utf8mb4),CONVERT(X'50564442' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (27,CONVERT(X'393731303235' USING utf8mb4),CONVERT(X'4d6f4d6f202d20435443502044e1bb8b63682056e1bba520446920c490e1bb996e67205472e1bbb16320547579e1babf6e' USING utf8mb4),CONVERT(X'6d6f6d6f' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (28,CONVERT(X'393730343132' USING utf8mb4),CONVERT(X'5056636f6d42616e6b202d204e67c3a26e206861cc806e6720544d435020c49061cca36920436875cc816e67205669c3aacca374204e616d' USING utf8mb4),CONVERT(X'50564342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (29,CONVERT(X'393730343134' USING utf8mb4),CONVERT(X'4d4256202d204e67c3a26e2068c3a06e6720544e4848204d5456205669e1bb8774204e616d204869e1bb876e20c490e1baa169' USING utf8mb4),CONVERT(X'4d4256' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (30,CONVERT(X'393730343139' USING utf8mb4),CONVERT(X'4e4342202d204e67c3a26e2068c3a06e6720544d4350205175e1bb91632044c3a26e' USING utf8mb4),CONVERT(X'4e4342' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (31,CONVERT(X'393730343234' USING utf8mb4),CONVERT(X'5368696e68616e42616e6b202d204e67c3a26e2068c3a06e6720544e4848204d5456205368696e68616e205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'534842564e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (32,CONVERT(X'393730343235' USING utf8mb4),CONVERT(X'414242414e4b202d204e67c3a26e2068c3a06e6720544d435020416e2042c3ac6e68' USING utf8mb4),CONVERT(X'414242' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (33,CONVERT(X'393730343237' USING utf8mb4),CONVERT(X'566965744142616e6b202d204e67c3a26e2068c3a06e6720544d4350205669e1bb877420c381' USING utf8mb4),CONVERT(X'564142' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (34,CONVERT(X'393730343238' USING utf8mb4),CONVERT(X'4e616d4142616e6b202d204e67c3a26e2068c3a06e6720544d4350204e616d20c381' USING utf8mb4),CONVERT(X'4e4142' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (35,CONVERT(X'393730343330' USING utf8mb4),CONVERT(X'504742616e6b202d204e67c3a26e2068c3a06e6720544d4350205468e1bb8b6e682076c6b0e1bba36e672076c3a0205068c3a17420747269e1bb836e' USING utf8mb4),CONVERT(X'504742' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (36,CONVERT(X'393730343333' USING utf8mb4),CONVERT(X'5669657442616e6b202d204e67c3a26e2068c3a06e6720544d4350205669e1bb8774204e616d205468c6b0c6a16e672054c3ad6e' USING utf8mb4),CONVERT(X'5649455442414e4b' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (37,CONVERT(X'393730343338' USING utf8mb4),CONVERT(X'42616f5669657442616e6b202d204e67c3a26e2068c3a06e6720544d43502042e1baa36f205669e1bb8774' USING utf8mb4),CONVERT(X'425642' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (38,CONVERT(X'393730343430' USING utf8mb4),CONVERT(X'53654142616e6b202d204e67c3a26e206861cc806e6720544d435020c490c3b46e67204e616d2041cc81' USING utf8mb4),CONVERT(X'53454142' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (39,CONVERT(X'393730343436' USING utf8mb4),CONVERT(X'434f4f5042414e4b202d204e67c3a26e2068c3a06e672048e1bba3702074c3a1632078c3a3205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'434f4f5042414e4b' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (40,CONVERT(X'393730343439' USING utf8mb4),CONVERT(X'4c5042616e6b202d204e67c3a26e2068c3a06e6720544d4350204ce1bb9963205068c3a174205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'4c5042' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (41,CONVERT(X'393730343532' USING utf8mb4),CONVERT(X'4b69656e4c6f6e6742616e6b202d204e67c3a26e2068c3a06e6720544d4350204b69c3aa6e204c6f6e67' USING utf8mb4),CONVERT(X'4b4c42' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (42,CONVERT(X'363638383838' USING utf8mb4),CONVERT(X'4b42616e6b202d204e67c3a26e2068c3a06e6720c490e1baa169206368c3ba6e6720544e4848204b6173696b6f726e62616e6b' USING utf8mb4),CONVERT(X'4b42616e6b' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (43,CONVERT(X'393730343636' USING utf8mb4),CONVERT(X'4b454248616e6148434d202d204e67c3a26e2068c3a06e67204b45422048616e6120e2809320436869206e68c3a16e68205468c3a06e68207068e1bb912048e1bb93204368c3ad204d696e68' USING utf8mb4),CONVERT(X'4b454248414e4148434d' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (44,CONVERT(X'393730343637' USING utf8mb4),CONVERT(X'4b454248414e41484e202d204e67c3a26e2068c3a06e67204b45422048616e6120e2809320436869206e68c3a16e682048c3a0204ee1bb9969' USING utf8mb4),CONVERT(X'4b454248414e41484e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (45,CONVERT(X'393737373737' USING utf8mb4),CONVERT(X'4d414643202d2043c3b46e672074792054c3a069206368c3ad6e6820544e4848204d5456204d6972616520417373657420285669e1bb8774204e616d2920' USING utf8mb4),CONVERT(X'4d414643' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (46,CONVERT(X'393939383838' USING utf8mb4),CONVERT(X'56425350202d204e67c3a26e2068c3a06e67204368c3ad6e682073c3a163682058c3a32068e1bb9969' USING utf8mb4),CONVERT(X'56425350' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (47,CONVERT(X'393633363638' USING utf8mb4),CONVERT(X'424e5020484e202d204e67c3a26e2068c3a06e6720424e50205061726962617320e2809320436869206e68c3a16e682048c3a0204ee1bb9969' USING utf8mb4),CONVERT(X'424e5020484e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (48,CONVERT(X'353535363636' USING utf8mb4),CONVERT(X'42494443202d204e67c3a26e2068c3a06e6720c490e1baa7752054c6b02056c3a0205068c3a17420547269e1bb836e2043616d707563686961202d20436869206e68c3a16e682048c3a0204ee1bb9969' USING utf8mb4),CONVERT(X'42494443' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (49,CONVERT(X'393633363636' USING utf8mb4),CONVERT(X'424e502048434d202d204e67c3a26e2068c3a06e6720424e50205061726962617320e2809320436869206e68c3a16e68205468c3a06e68207068e1bb912048e1bb93204368c3ad204d696e68' USING utf8mb4),CONVERT(X'424e502048434d' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (50,CONVERT(X'393731313031' USING utf8mb4),CONVERT(X'5a616c6f506179202d2056c3ad20c49169e1bb876e2074e1bbad205a616c6f506179' USING utf8mb4),CONVERT(X'5a414c4f504159' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (51,CONVERT(X'393633363838' USING utf8mb4),CONVERT(X'424f43484b202d204e67c3a26e2068c3a06e672042616e6b206f66204368696e612028486f6e67204b6f6e6729204c696d6974656420e2809320436869206e68c3a16e682048e1bb93204368c3ad204d696e68' USING utf8mb4),CONVERT(X'424f43484b' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (52,CONVERT(X'393730343635' USING utf8mb4),CONVERT(X'425350202d204e67c3a26e2068c3a06e672053696e6f506163202d20436869206e68c3a16e68205468c3a06e68207068e1bb912048e1bb93204368c3ad204d696e68' USING utf8mb4),CONVERT(X'425350' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (53,CONVERT(X'313638393939' USING utf8mb4),CONVERT(X'43554248434d202d204e67c3a26e2068c3a06e672043617468617920556e697465642042616e6b20e2809320436869206e68c3a16e682048e1bb93204368c3ad204d696e68' USING utf8mb4),CONVERT(X'43554248434d' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (54,CONVERT(X'393633363836' USING utf8mb4),CONVERT(X'4553554e202d204e67c3a26e2068c3a06e67205468c6b0c6a16e67206de1baa16920544e484820452e53554e20e2809320436869206e68c3a16e6820c490e1bb936e67204e616920284553554e42414e4b29' USING utf8mb4),CONVERT(X'4553554e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (55,CONVERT(X'393633363639' USING utf8mb4),CONVERT(X'49434243202d204e67c3a26e2068c3a06e672043c3b46e67207468c6b0c6a16e67205472756e67205175e1bb916320e2809320436869206e68c3a16e68207468c3a06e68207068e1bb912048c3a0204ee1bb9969' USING utf8mb4),CONVERT(X'49434243' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (56,CONVERT(X'393731303332' USING utf8mb4),CONVERT(X'4d564153202d205472756e672074c3a26d2044e1bb8b63682076e1bba52073e1bb91204d6f6269666f6e6520e2809320436869206e68c3a16e682054e1bb956e672043c3b46e67207479207669e1bb856e207468c3b46e67204d6f6269666f6e65' USING utf8mb4),CONVERT(X'4d564153' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (57,CONVERT(X'393633333236' USING utf8mb4),CONVERT(X'544e4558202d20544e4558206279204d5342' USING utf8mb4),CONVERT(X'544e4558' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (58,CONVERT(X'343538373631' USING utf8mb4),CONVERT(X'48534243202d204e67c3a26e2068c3a06e6720544e4848204d5456204853424320285669e1bb8774204e616d29' USING utf8mb4),CONVERT(X'48534243' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (59,CONVERT(X'393730343432' USING utf8mb4),CONVERT(X'486f6e674c656f6e67202d204e67c3a26e2068c3a06e6720544e4848204d545620486f6e67204c656f6e67205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'484c42564e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (60,CONVERT(X'393730343535' USING utf8mb4),CONVERT(X'49424b484e202d204e67c3a26e206861cc806e672043c3b46e67206e676869c3aacca370204861cc806e205175c3b4cc8163202d20436869206e6861cc816e68204861cc80204ec3b4cca369' USING utf8mb4),CONVERT(X'49424b202d20484e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (61,CONVERT(X'393730343536' USING utf8mb4),CONVERT(X'49424b48434d202d204e67c3a26e206861cc806e672043c3b46e67206e676869c3aacca370204861cc806e205175c3b4cc8163202d20436869206e6861cc816e682054502e2048c3b4cc8020436869cc81204d696e68' USING utf8mb4),CONVERT(X'49424b202d2048434d' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (62,CONVERT(X'393730343334' USING utf8mb4),CONVERT(X'496e646f76696e6142616e6b202d204e67c3a26e2068c3a06e6720544e484820496e646f76696e61' USING utf8mb4),CONVERT(X'495642' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (63,CONVERT(X'393730343036' USING utf8mb4),CONVERT(X'56696b6b69202d204e67c3a26e2068c3a06e6720544e4848204de1bb9974207468c3a06e68207669c3aa6e2073e1bb912056696b6b69' USING utf8mb4),CONVERT(X'56696b6b69' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (64,CONVERT(X'383031303131' USING utf8mb4),CONVERT(X'4e6f6e6768797570202d204e67c3a26e2068c3a06e67204e6f6e6768797570202d20436869206e68c3a16e682048c3a0204ee1bb9969' USING utf8mb4),CONVERT(X'4e484220484e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (65,CONVERT(X'373936353030' USING utf8mb4),CONVERT(X'44425342616e6b202d204442532042616e6b204c7464202d20436869206e68c3a16e68205468c3a06e68207068e1bb912048e1bb93204368c3ad204d696e68' USING utf8mb4),CONVERT(X'444253' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (66,CONVERT(X'393730343339' USING utf8mb4),CONVERT(X'5075626c696342616e6b202d204e67c3a26e2068c3a06e6720544e4848204d5456205075626c6963205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'5042564e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (67,CONVERT(X'393730343130' USING utf8mb4),CONVERT(X'5374616e64617264436861727465726564202d204e67c3a26e2068c3a06e6720544e4848204d5456205374616e64617264204368617274657265642042616e6b205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'5343564e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (68,CONVERT(X'353333393438' USING utf8mb4),CONVERT(X'4369746962616e6b202d204e67c3a26e2068c3a06e67204369746962616e6b2c204e2e412e202d20436869206e68c3a16e682048c3a0204ee1bb9969' USING utf8mb4),CONVERT(X'4349544942414e4b' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (69,CONVERT(X'343232353839' USING utf8mb4),CONVERT(X'43494d42202d204e67c3a26e2068c3a06e6720544e4848204d54562043494d42205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'43494d42' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (70,CONVERT(X'393730343538' USING utf8mb4),CONVERT(X'556e697465644f76657273656173202d204e67c3a26e2068c3a06e6720556e69746564204f76657273656173202d20436869206e68c3a16e682054502e2048e1bb93204368c3ad204d696e68' USING utf8mb4),CONVERT(X'554f42' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (71,CONVERT(X'393730343434' USING utf8mb4),CONVERT(X'434242616e6b202d204e67c3a26e2068c3a06e67205468c6b0c6a16e67206de1baa169207472c3a16368206e6869e1bb876d2068e1bbaf752068e1baa16e206de1bb9974207468c3a06e68207669c3aa6e204e676fe1baa169207468c6b0c6a16e672043c3b46e67206e6768e1bb872073e1bb91202856696574636f6d62616e6b204e656f204c696d6974656429' USING utf8mb4),CONVERT(X'434242' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (72,CONVERT(X'393730343038' USING utf8mb4),CONVERT(X'475042616e6b202d204e67c3a26e2068c3a06e67205468c6b0c6a16e67206de1baa16920544e4848204d54562044e1baa775204b68c3ad20546fc3a06e2043e1baa775' USING utf8mb4),CONVERT(X'475042' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (73,CONVERT(X'393730343231' USING utf8mb4),CONVERT(X'565242202d204e67c3a26e2068c3a06e67204c69c3aa6e20646f616e68205669e1bb8774202d204e6761' USING utf8mb4),CONVERT(X'565242' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (74,CONVERT(X'393730343537' USING utf8mb4),CONVERT(X'576f6f7269202d204e67c3a26e2068c3a06e6720544e4848204d545620576f6f7269205669e1bb8774204e616d' USING utf8mb4),CONVERT(X'57564e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (75,CONVERT(X'393730343632' USING utf8mb4),CONVERT(X'4b6f6f6b6d696e484e202d204e67c3a26e2068c3a06e67204b6f6f6b6d696e202d20436869206e68c3a16e682048c3a0204ee1bb9969' USING utf8mb4),CONVERT(X'4b42484e' USING utf8mb4));
INSERT INTO `banks` (`id`,`bin`,`name`,`code`) VALUES (76,CONVERT(X'393730343633' USING utf8mb4),CONVERT(X'4b6f6f6b6d696e48434d202d204e67c3a26e2068c3a06e67204b6f6f6b6d696e202d20436869206e68c3a16e68205468c3a06e68207068e1bb912048e1bb93204368c3ad204d696e68' USING utf8mb4),CONVERT(X'4b4248434d' USING utf8mb4));

INSERT INTO `config_payments` (`id`,`type`,`name`,`published`,`description`,`payment_percentage`,`bank_code`,`account_number`,`account_details`,`qr_code`) VALUES (1,CONVERT(X'636f64' USING utf8mb4),CONVERT(X'5468616e6820746fc3a16e206b6869206e68e1baad6e2068c3a06e67' USING utf8mb4),0,CONVERT(X'4368c6b0612063e1baa5752068c3ac6e682063686f2077656273697465206de1bb9b692e' USING utf8mb4),0,NULL,NULL,NULL,NULL);
INSERT INTO `config_payments` (`id`,`type`,`name`,`published`,`description`,`payment_percentage`,`bank_code`,`account_number`,`account_details`,`qr_code`) VALUES (2,CONVERT(X'62616373' USING utf8mb4),CONVERT(X'43687579e1bb836e206b686fe1baa36e206e67c3a26e2068c3a06e67' USING utf8mb4),0,CONVERT(X'4368c6b0612063e1baa5752068c3ac6e682063686f2077656273697465206de1bb9b692e' USING utf8mb4),0,NULL,NULL,NULL,NULL);
INSERT INTO `config_payments` (`id`,`type`,`name`,`published`,`description`,`payment_percentage`,`bank_code`,`account_number`,`account_details`,`qr_code`) VALUES (3,CONVERT(X'63757272656e6379' USING utf8mb4),CONVERT(X'5468616e6820746fc3a16e207472e1bbb16320747579e1babf6e' USING utf8mb4),0,CONVERT(X'4368c6b0612063e1baa5752068c3ac6e682063686f2077656273697465206de1bb9b692e' USING utf8mb4),0,NULL,NULL,NULL,NULL);

INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (1,CONVERT(X'323031345f31305f31325f3030303030305f6372656174655f75736572735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (2,CONVERT(X'323031345f31305f31325f3130303030305f6372656174655f70617373776f72645f72657365745f746f6b656e735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (3,CONVERT(X'323031395f30385f31395f3030303030305f6372656174655f6661696c65645f6a6f62735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (4,CONVERT(X'323031395f31325f31345f3030303030315f6372656174655f706572736f6e616c5f6163636573735f746f6b656e735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (5,CONVERT(X'323032345f31325f30345f3036353032315f6372656174655f73676f5f63617465676f72795f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (6,CONVERT(X'323032345f31325f30345f3037303932355f6372656174655f73676f5f6e6577735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (7,CONVERT(X'323032345f31325f30345f3037313931355f6372656174655f73676f5f686f6d655f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (8,CONVERT(X'323032345f31325f30345f3037333635355f6372656174655f636f6e6669675f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (9,CONVERT(X'323032345f31325f30345f3037343334385f6372656174655f73676f5f636f6e6669675f73656f5f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (10,CONVERT(X'323032345f31325f30345f3038303932365f6372656174655f73676f5f636172745f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (11,CONVERT(X'323032345f31325f30345f3038323231395f6372656174655f73676f5f6f72646572735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (12,CONVERT(X'323032345f31325f30345f3038323433335f6372656174655f73676f5f6f72646572735f64657461696c5f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (13,CONVERT(X'323032345f31325f30345f3038333433345f6372656174655f73676f5f70726f6d6f74696f6e735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (14,CONVERT(X'323032345f31325f30345f3038343434315f6372656174655f73676f5f6f726967696e5f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (15,CONVERT(X'323032345f31325f30345f3039303431325f6372656174655f73676f5f6675656c5f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (16,CONVERT(X'323032345f31325f30345f3039323135365f6372656174655f73676f5f70726f64756374735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (17,CONVERT(X'323032345f31325f30355f3032353531335f6372656174655f6a6f62735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (18,CONVERT(X'323032345f31325f30355f3038333434365f6164645f636f6c756d6e5f746f5f73676f5f70726f64756374735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (19,CONVERT(X'323032345f31325f30375f3032303335305f6164645f636f6c756d6e5f746f5f73676f5f6f72646572735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (20,CONVERT(X'323032345f31325f30375f3133343930375f6372656174655f696e74726f64756365735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (21,CONVERT(X'323032345f31325f30395f3032303130385f6372656174655f73676f5f70726f647563745f696d6167655f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (22,CONVERT(X'323032345f31325f31305f3039333530315f6164645f636f6c756d6e5f746f5f73676f5f70726f64756374735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (23,CONVERT(X'323032345f31325f31365f3032333632315f6164645f696d6167655f636f6c756d6e5f746f5f75736572735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (24,CONVERT(X'323032345f31325f32375f3032313634335f6372656174655f617474726962757465735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (25,CONVERT(X'323032345f31325f32375f3032323033375f6372656174655f6174747269627574655f76616c7565735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (26,CONVERT(X'323032345f31325f32375f3133343633305f6372656174655f70726f647563745f6174747269627574655f76616c7565735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (27,CONVERT(X'323032345f31325f32385f3133333031365f6372656174655f6272616e64735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (28,CONVERT(X'323032345f31325f32385f3133333332375f6372656174655f6272616e645f70726f647563745f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (29,CONVERT(X'323032345f31325f32395f3134343233365f6372656174655f636f6e746163745f72657175657374735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (30,CONVERT(X'323032345f31325f33305f3036353434305f6372656174655f6f726465725f70726f647563745f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (31,CONVERT(X'323032345f31325f33315f3134303134375f6372656174655f636f6e6669675f7061796d656e74735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (32,CONVERT(X'323032355f30315f30325f3033303333345f6372656174655f736c69646572735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (33,CONVERT(X'323032355f30315f30335f3038353235395f6372656174655f636f6e6669675f66696c746572735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (34,CONVERT(X'323032355f30315f30385f3039313531375f6372656174655f7472616e73616374696f6e5f686973746f726965735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (35,CONVERT(X'323032355f30325f30355f3134343531395f6372656174655f70726f647563745f76696577735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (36,CONVERT(X'323032355f30325f30365f3131333734375f6372656174655f686973746f72795f73656172636865735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (37,CONVERT(X'323032365f30375f30385f3030303030305f73796e635f6170706c69636174696f6e5f736368656d61' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (38,CONVERT(X'323032365f30375f30395f3134343932305f6372656174655f73676f5f636f6e746163745f6368616e6e656c735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (39,CONVERT(X'323032365f30375f31345f3030303030305f6164645f616464726573736b69745f6669656c64735f746f5f6f72646572735f616e645f7573657273' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (40,CONVERT(X'323032365f30375f31345f3030303030305f6164645f666f6f7465725f6669656c64735f746f5f73676f5f636f6e6669675f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (41,CONVERT(X'323032365f30375f31345f3030303030315f6164645f736572766963655f73656374696f6e735f746f5f73676f5f636f6e6669675f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (42,CONVERT(X'323032365f30375f31355f3030303030305f6164645f6c696e6b5f796f75747562655f746f5f73676f5f636f6e6669675f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (43,CONVERT(X'323032365f30375f31355f3030303130305f6d6f76655f666f6f7465725f6c65676163795f6669656c64735f746f5f67656e6572616c5f636f6e6669675f616e645f64726f705f636f6c756d6e73' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (44,CONVERT(X'323032365f30375f32355f3131303430325f6164645f69735f726561645f746f5f636f6e746163745f72657175657374735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (45,CONVERT(X'323032365f30375f32375f3130343230345f6164645f636f7070797269676874325f746f5f73676f5f636f6e6669675f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (46,CONVERT(X'323032365f30375f32375f3134313332365f6372656174655f70616765735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (47,CONVERT(X'323032365f30375f32375f3135353332305f6164645f7469746c655f746f5f70616765735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (48,CONVERT(X'323032365f30395f31305f3030303030305f6164645f6d656469615f6669656c64735f746f5f73676f5f70726f647563745f696d6167655f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (49,CONVERT(X'323032365f31305f31335f3132303030305f6164645f71725f636f64655f746f5f636f6e6669675f7061796d656e74735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (50,CONVERT(X'323032365f31305f31335f3134303030305f6164645f736d74705f636f6e6669675f746f5f73676f5f636f6e6669675f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (51,CONVERT(X'323032365f31305f32315f3030303030305f6372656174655f70726f6d6f74696f6e5f70726f6772616d735f7461626c6573' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (52,CONVERT(X'323032365f31305f32335f3130323533315f6164645f6d6f6e74686c795f73616c655f6669656c64735f746f5f70726f6d6f74696f6e5f70726f6772616d735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (53,CONVERT(X'323032365f31305f32335f3130353534325f6164645f73686f775f6f6e5f686f6d655f746f5f70726f6d6f74696f6e5f70726f6772616d735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (54,CONVERT(X'323032365f31305f32335f3131323030305f6164645f73686f775f6f6e5f686f6d65706167655f746f5f70726f6d6f74696f6e5f70726f6772616d735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (55,CONVERT(X'323032365f31305f32335f3135303030305f6164645f6272616e645f70726f6d6f74696f6e5f6669656c64735f746f5f70726f6d6f74696f6e5f70726f6772616d735f7461626c65' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (56,CONVERT(X'323032365f31325f30325f3030303030315f707265706172655f616e76696e685f617069' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (57,CONVERT(X'323032365f31325f30325f3030303030325f726571756972655f756e697175655f70726f647563745f636f646573' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (58,CONVERT(X'323032365f31325f30325f3030303030335f636f6d706c6574655f726571756573745f736e617073686f7473' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (59,CONVERT(X'323032365f31325f30325f3030303030345f776964656e5f6f726465725f616d6f756e74' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (60,CONVERT(X'323032365f31325f30325f3030303030355f6372656174655f73746f726566726f6e745f636f6e74656e74' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (61,CONVERT(X'323032365f31325f30335f3030303030315f6372656174655f636174616c6f675f7265766965775f7461626c6573' USING utf8mb4),1);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (62,CONVERT(X'323032365f31325f30335f3030303030325f6164645f7365617263685f696e646578696e675f73657474696e67' USING utf8mb4),2);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (63,CONVERT(X'323032365f31325f30335f3030303030335f6372656174655f636174616c6f675f636f6c6c656374696f6e5f7461736b73' USING utf8mb4),3);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (64,CONVERT(X'323032365f31325f30345f3030303030315f73636f70655f6174747269627574655f76616c75655f756e697175656e657373' USING utf8mb4),4);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (65,CONVERT(X'323032365f31325f30345f3030303030325f6372656174655f636174616c6f675f63617465676f72795f6d617070696e6773' USING utf8mb4),5);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (66,CONVERT(X'323032365f31325f30345f3030303030335f6164645f70726f647563745f6665617475726564' USING utf8mb4),6);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (67,CONVERT(X'323032365f31325f30345f3030303030345f6372656174655f61646d696e5f6163636573735f726f6c6573' USING utf8mb4),7);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (68,CONVERT(X'323032365f31325f30345f3030303030355f6164645f70656e64696e675f6f726465725f7368697070696e67' USING utf8mb4),8);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (69,CONVERT(X'323032365f31325f30345f3030303030365f6164645f71756f74655f726571756573745f68616e646c696e67' USING utf8mb4),9);
INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES (70,CONVERT(X'323032365f31325f30395f3030303030315f6372656174655f73656f5f696e6465785f6d616e6167656d656e74' USING utf8mb4),10);

INSERT INTO `sgo_config` (`id`,`company_name`,`address`,`warehouse`,`phone`,`email`,`title_seo`,`description_seo`,`keywords_seo`,`introduction`,`support`,`footer_column_1_links`,`footer_column_2_links`,`service_sections`,`maintenance_mode`,`search_indexing_enabled`,`smtp_config`) VALUES (1,CONVERT(X'5765627369746520434d53' USING utf8mb4),CONVERT(X'' USING utf8mb4),NULL,CONVERT(X'' USING utf8mb4),CONVERT(X'' USING utf8mb4),CONVERT(X'5765627369746520434d53' USING utf8mb4),CONVERT(X'' USING utf8mb4),CONVERT(X'' USING utf8mb4),CONVERT(X'5b5d' USING utf8mb4),CONVERT(X'5b5d' USING utf8mb4),CONVERT(X'5b5d' USING utf8mb4),CONVERT(X'5b5d' USING utf8mb4),CONVERT(X'5b5d' USING utf8mb4),0,0,NULL);
