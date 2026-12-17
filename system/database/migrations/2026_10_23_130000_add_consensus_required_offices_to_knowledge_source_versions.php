<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('knowledge_source_versions', function (Blueprint $table): void {
            $table->json('consensus_required_offices')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_source_versions', function (Blueprint $table): void {
            $table->dropColumn('consensus_required_offices');
        });
    }
};
