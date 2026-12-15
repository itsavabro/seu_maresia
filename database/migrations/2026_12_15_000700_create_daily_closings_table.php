<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_closings', function (Blueprint $table) {
            $table->id();
            $table->date('reference_date');
            $table->string('trigger_type', 30)->default('manual');
            $table->string('execution_id', 120)->nullable()->unique();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('tables_served_count')->default(0);
            $table->unsignedInteger('tabs_closed_count')->default(0);
            $table->unsignedInteger('orders_count')->default(0);
            $table->decimal('total_revenue', 10, 2)->default(0);
            $table->json('summary_payload');
            $table->longText('pdf_base64');
            $table->string('pdf_filename', 160);
            $table->timestamp('closed_at');
            $table->timestamps();

            $table->index(['reference_date', 'closed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_closings');
    }
};
