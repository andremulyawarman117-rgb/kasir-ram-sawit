<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('kasir');      // superadmin|owner|kasir
            $t->boolean('is_active')->default(true);
        });

        Schema::create('petani', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->string('kode');
            $t->string('nama');
            $t->string('tipe')->default('petani');     // petani|pengepul
            $t->string('telepon')->nullable();
            $t->text('alamat')->nullable();
            $t->unsignedBigInteger('batas_bon')->default(0);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
            $t->unique(['ram_id', 'kode']);
        });

        Schema::create('kendaraan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->foreignId('petani_id')->nullable()->constrained('petani')->nullOnDelete();
            $t->string('plat');
            $t->string('jenis')->nullable();
            $t->timestamps();
            $t->unique(['ram_id', 'plat']);
        });

        Schema::create('harga_harian', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->date('tanggal');
            $t->unsignedInteger('harga_per_kg');
            $t->boolean('terkunci')->default(false);
            $t->foreignId('ditetapkan_oleh')->constrained('users');
            $t->foreignId('dikunci_oleh')->nullable()->constrained('users');
            $t->timestamp('dikunci_at')->nullable();
            $t->timestamps();
            $t->unique(['ram_id', 'tanggal']);
        });

        Schema::create('harga_riwayat', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->date('tanggal');
            $t->string('aksi');                        // tetapkan|ubah|kunci|buka_kunci
            $t->unsignedInteger('harga_lama')->nullable();
            $t->unsignedInteger('harga_baru')->nullable();
            $t->foreignId('user_id')->constrained('users');
            $t->string('alasan')->nullable();
            $t->timestamps();
        });

        Schema::create('kategori_sortasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->string('nama');
            $t->decimal('persen', 5, 2);
            $t->string('keterangan')->nullable();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_sortasi');
        Schema::dropIfExists('harga_riwayat');
        Schema::dropIfExists('harga_harian');
        Schema::dropIfExists('kendaraan');
        Schema::dropIfExists('petani');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['role', 'is_active']);
        });
    }
};
