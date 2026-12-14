<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('targets', function (Blueprint $table): void {
            $table->decimal('weekly_hours', 5, 2)->nullable()->after('priority');
            $table->boolean('research_requested')->default(false)->after('template_key');
        });
    }

    public function down(): void
    {
        Schema::table('targets', function (Blueprint $table): void {
            $table->dropColumn(['weekly_hours', 'research_requested']);
        });
    }
};
