<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_template_image_assets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('institution_id')->constrained();
            $table->string('office', 80);
            $table->char('sha256', 64);
            $table->string('storage_path', 500);
            $table->string('mime_type', 40);
            $table->unsignedBigInteger('file_size_bytes');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['institution_id', 'office', 'sha256'], 'report_template_image_scope_hash_unique');
            $table->index(['institution_id', 'office']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_template_image_assets');
    }
};
