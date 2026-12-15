<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('speed_options', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            // calendar = durasi kalender (hari), same_day = harus selesai di hari yang sama
            $t->enum('kind', ['calendar', 'same_day'])->default('calendar');
            $t->unsignedInteger('duration_hours');
            $t->string('description')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_category_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('work_type')->nullable();
            $t->string('image_path')->nullable();
            $t->enum('price_unit', ['kg', 'pcs'])->default('kg');
            $t->decimal('min_qty', 8, 2)->nullable();          // minimum pembayaran (kg/pcs)
            $t->decimal('rounding_step', 5, 2)->default(0);    // 0 = berat aktual tanpa pembulatan
            $t->time('accepts_until')->nullable();             // batas jam penerimaan
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('service_variants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->foreignId('speed_option_id')->constrained()->restrictOnDelete();
            $t->unsignedBigInteger('price');
            $t->boolean('is_default')->default(false);
            $t->boolean('is_active')->default(true);
            $t->boolean('is_closed')->default(false);          // ditutup sementara (kapasitas penuh)
            $t->string('closed_note')->nullable();
            $t->timestamps();
            $t->unique(['service_id', 'speed_option_id']);
        });

        Schema::create('service_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->string('code');                                 // wash, dry, iron, fold, qc, packing, ...
            $t->string('name');
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('addons', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('description')->nullable();
            $t->enum('unit', ['order', 'kg', 'pcs'])->default('order');
            $t->unsignedBigInteger('price')->default(0);
            $t->string('group')->nullable();                    // 'scent' => dropdown pewangi
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('service_addons', function (Blueprint $t) {
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->foreignId('addon_id')->constrained()->cascadeOnDelete();
            $t->primary(['service_id', 'addon_id']);
        });

        Schema::create('operating_hours', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('day_of_week')->unique();   // 0 = Minggu ... 6 = Sabtu
            $t->time('open_time')->default('08:00:00');
            $t->time('close_time')->default('22:00:00');
            $t->boolean('is_closed')->default(false);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->string('group')->default('general');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'operating_hours', 'service_addons', 'addons', 'service_steps', 'service_variants', 'services', 'speed_options', 'service_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
