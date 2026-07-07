<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('timeline.table', 'timeline_entries'), function (Blueprint $table) {
            $table->id();
            // The model this timeline belongs to (User, Team, Order, …).
            $table->morphs('causer');
            $table->string('type');
            // Optional polymorphic subject the event is about. Null for
            // events with no target, such as login/logout.
            $table->nullableMorphs('subject');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['causer_type', 'causer_id', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('timeline.table', 'timeline_entries'));
    }
};
