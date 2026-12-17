<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicant_identities', function (Blueprint $table): void {
            $table->string('lrn', 12)->nullable();
            $table->string('place_of_birth')->nullable();
            $table->string('citizenship')->nullable();
            $table->string('religion')->nullable();
            $table->string('campus_preference_1')->nullable();
            $table->string('campus_preference_2')->nullable();
        });

        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->string('lrn', 12)->nullable();
            $table->string('place_of_birth')->nullable();
            $table->string('citizenship')->nullable();
            $table->string('religion')->nullable();
            $table->string('campus_preference_1')->nullable();
            $table->string('campus_preference_2')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('admission_attempts', function (Blueprint $table): void {
            $table->dropColumn([
                'lrn',
                'place_of_birth',
                'citizenship',
                'religion',
                'campus_preference_1',
                'campus_preference_2',
            ]);
        });

        Schema::table('applicant_identities', function (Blueprint $table): void {
            $table->dropColumn(['lrn', 'place_of_birth', 'citizenship', 'religion', 'campus_preference_1', 'campus_preference_2']);
        });
    }
};
