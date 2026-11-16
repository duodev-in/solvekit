<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contact messages, bug reports and feature requests become an outbox: each is saved here first and
 * then delivered to DD Management by a queued job (App\Jobs\DeliverToDdManagement).
 * Rows that existed before this migration are marked "local_only" and are never sent.
 */
return new class extends Migration
{
    private const TABLES = ['contact_messages', 'bug_reports', 'feature_requests'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->uuid('idempotency_key')->nullable()->unique();
                $table->string('delivery_status', 20)->default('pending')->index();
                $table->unsignedSmallInteger('delivery_attempts')->default(0);
                $table->string('delivery_error', 100)->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->string('ddm_id', 64)->nullable();
                $table->string('source_url', 2048)->nullable();
                $table->string('client_ip', 45)->nullable();
                $table->text('client_user_agent')->nullable();
                $table->string('honeypot', 255)->nullable();

                if ($tableName !== 'contact_messages') {
                    $table->string('reference', 40)->nullable()->index();
                    $table->text('access_key')->nullable();
                    $table->string('status_token_hash', 64)->nullable()->unique();
                }
            });

            DB::table($tableName)->update(['delivery_status' => 'local_only']);
        }

        Schema::table('bug_reports', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('email')->nullable()->change();
            $table->text('steps')->nullable();
            $table->text('expected_result')->nullable();
            $table->text('actual_result')->nullable();
            $table->string('severity', 20)->default('medium');
            $table->string('page_url', 2048)->nullable();
        });

        Schema::table('feature_requests', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('email')->nullable()->change();
            $table->string('category')->nullable()->default(null)->change();
            $table->text('use_case')->nullable();
            $table->string('importance', 20)->default('medium');
        });
    }

    public function down(): void
    {
        Schema::table('feature_requests', function (Blueprint $table) {
            $table->dropColumn(['use_case', 'importance']);
        });

        Schema::table('bug_reports', function (Blueprint $table) {
            $table->dropColumn(['steps', 'expected_result', 'actual_result', 'severity', 'page_url']);
        });

        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropUnique(['idempotency_key']);
                $table->dropIndex(['delivery_status']);
                $columns = ['idempotency_key', 'delivery_status', 'delivery_attempts', 'delivery_error', 'delivered_at', 'ddm_id', 'source_url', 'client_ip', 'client_user_agent', 'honeypot'];

                if ($tableName !== 'contact_messages') {
                    $table->dropIndex(['reference']);
                    $table->dropUnique(['status_token_hash']);
                    $columns = [...$columns, 'reference', 'access_key', 'status_token_hash'];
                }

                $table->dropColumn($columns);
            });
        }
    }
};
