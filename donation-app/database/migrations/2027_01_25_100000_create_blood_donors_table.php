<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blood donor register: donors who agreed to be contacted when blood is needed.
 * Health data: only kept with consent, visible to a few staff roles, deleted when the
 * donor leaves the register.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_donors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->unique()->constrained()->restrictOnDelete();
            $table->string('blood_group', 3); // BloodGroup
            $table->string('city', 100);
            $table->string('area', 100)->nullable();
            $table->date('last_donated_on')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamp('consent_at');
            $table->string('consent_by', 20); // website | app | staff
            $table->string('consent_note', 255)->nullable(); // staff: how the donor agreed
            $table->timestamp('last_contacted_at')->nullable();
            $table->unsignedInteger('contact_count')->default(0);
            $table->text('staff_note')->nullable();
            $table->timestamps();

            $table->index(['blood_group', 'city']);
            $table->index(['is_available', 'last_donated_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_donors');
    }
};
