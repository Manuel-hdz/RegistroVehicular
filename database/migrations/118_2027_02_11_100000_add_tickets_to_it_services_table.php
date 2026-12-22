<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tickets de soporte: un servicio de Sistemas que levantó un usuario (requester_id). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('it_services', function (Blueprint $table) {
            $table->foreignId('requester_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->text('description')->nullable()->after('request');
            $table->boolean('urgent')->default(false);
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name', 150)->nullable();
            // Novedades sin ver de cada lado, para el contador del menú.
            $table->boolean('it_unread')->default(false)->index();
            $table->boolean('requester_unread')->default(false);
        });

        // Si aún no se carga el Excel de Sistemas, se apartan sus folios (REG-001…) para que un ticket no los ocupe.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) && ! DB::table('it_services')->exists()) {
            DB::statement('ALTER TABLE it_services AUTO_INCREMENT = 1001');
        }
    }

    public function down(): void
    {
        Schema::table('it_services', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requester_id');
            $table->dropIndex(['it_unread']);
            $table->dropColumn(['description', 'urgent', 'attachment_path', 'attachment_name', 'it_unread', 'requester_unread']);
        });
    }
};
