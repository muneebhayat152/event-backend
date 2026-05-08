<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('status')->default('pending_admin')->after('seats_booked');
            $table->foreignId('admin_approved_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->foreignId('super_admin_approved_by')->nullable()->after('admin_approved_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('super_admin_approved_by');
            $table->dropConstrainedForeignId('admin_approved_by');
            $table->dropColumn('status');
        });
    }
};
