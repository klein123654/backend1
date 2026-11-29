<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ButuanSpaces does not deal with companies or property developers:
     * owners are individuals or their authorized representatives. Earlier
     * "company" applications become "individual" and the business name is dropped.
     */
    public function up(): void
    {
        DB::table('publisher_applications')->where('ownership_type', 'company')->update(['ownership_type' => 'individual']);

        if (Schema::hasColumn('publisher_applications', 'business_name')) {
            Schema::table('publisher_applications', function (Blueprint $table) {
                $table->dropColumn('business_name');
            });
        }
    }

    public function down(): void
    {
        Schema::table('publisher_applications', function (Blueprint $table) {
            $table->string('business_name')->nullable()->after('ownership_type');
        });
    }
};
