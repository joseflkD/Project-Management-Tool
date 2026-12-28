<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('client_name');
            $table->string('company_name')->nullable();
            $table->string('product')->nullable();
            $table->string('line_of_business')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('tin', 50)->nullable();
            $table->string('contact_person')->nullable();
            $table->string('contact_number', 100)->nullable();
            $table->string('contact_email')->nullable();
            $table->date('acquired_on')->nullable();
            $table->date('bcs_expires_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('customer_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('disk', 32);
            $table->string('path');
            $table->string('name');
            $table->string('mime', 128);
            $table->unsignedInteger('size');
            $table->timestamps();

            $table->index(['customer_id', 'id']);
        });

        Schema::table('users', function (Blueprint $table) {
            // "view" or "edit"; admins can always edit
            $table->string('customer_access', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('customer_access'));
        Schema::dropIfExists('customer_files');
        Schema::dropIfExists('customers');
    }
};
