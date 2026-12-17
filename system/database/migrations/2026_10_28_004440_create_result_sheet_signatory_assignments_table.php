<?php

declare(strict_types=1);

use App\ResultSheet\Enums\ResultSheetSignatoryPosition;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('result_sheet_signatory_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('role_key', ResultSheetSignatoryPosition::values());
            $table->timestamps();
            $table->unique(['institution_id', 'role_key'], 'result_signatory_institution_role_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('result_sheet_signatory_assignments');
    }
};
