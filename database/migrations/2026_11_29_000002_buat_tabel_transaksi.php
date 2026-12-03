<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiket_timbang', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->string('nomor');
            $t->date('tanggal');
            $t->foreignId('petani_id')->constrained('petani');
            $t->foreignId('kendaraan_id')->nullable()->constrained('kendaraan')->nullOnDelete();
            $t->unsignedInteger('bruto');
            $t->unsignedInteger('tara')->nullable();
            $t->unsignedInteger('netto')->nullable();
            // menunggu_tara|menunggu_sortasi|menunggu_bayar|lunas|batal
            $t->string('status')->default('menunggu_tara');
            $t->foreignId('operator_id')->constrained('users');
            $t->timestamp('tara_at')->nullable();
            $t->string('catatan')->nullable();
            $t->string('alasan_batal')->nullable();
            $t->timestamps();
            $t->unique(['ram_id', 'nomor']);
            $t->index(['ram_id', 'tanggal', 'status']);
        });

        Schema::create('sortasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->foreignId('tiket_timbang_id')->unique()->constrained('tiket_timbang')->cascadeOnDelete();
            $t->foreignId('petugas_id')->constrained('users');
            $t->decimal('total_persen', 5, 2)->default(0);
            $t->string('catatan')->nullable();
            $t->timestamps();
        });

        Schema::create('sortasi_item', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sortasi_id')->constrained('sortasi')->cascadeOnDelete();
            $t->foreignId('kategori_sortasi_id')->nullable()->constrained('kategori_sortasi')->nullOnDelete();
            $t->string('nama');                         // snapshot, supaya tidak berubah kalau master diubah
            $t->decimal('persen', 5, 2);                // snapshot
            $t->timestamps();
        });

        Schema::create('tutup_kasir', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->date('tanggal');
            $t->foreignId('kasir_id')->constrained('users');
            $t->bigInteger('saldo_awal')->default(0);
            $t->bigInteger('tambahan_kas')->default(0);
            $t->bigInteger('tunai_keluar')->default(0);
            $t->bigInteger('bon_cair')->default(0);
            $t->bigInteger('kas_seharusnya')->default(0);
            $t->bigInteger('kas_fisik')->default(0);
            $t->bigInteger('selisih')->default(0);
            $t->bigInteger('setoran')->default(0);
            $t->string('catatan')->nullable();
            $t->string('status')->default('menunggu_review');  // menunggu_review|direview
            $t->foreignId('direview_oleh')->nullable()->constrained('users');
            $t->timestamp('direview_at')->nullable();
            $t->string('catatan_review')->nullable();
            $t->timestamps();
            $t->unique(['ram_id', 'tanggal']);
        });

        Schema::create('pembayaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->unsignedInteger('urut');
            $t->string('nomor_nota');
            $t->foreignId('tiket_timbang_id')->constrained('tiket_timbang');
            $t->foreignId('kasir_id')->constrained('users');
            $t->date('tanggal');
            $t->unsignedInteger('harga_per_kg');
            $t->unsignedInteger('netto');
            $t->decimal('persen_sortasi', 5, 2)->default(0);
            $t->unsignedInteger('potongan_sortasi_kg')->default(0);
            $t->unsignedInteger('netto_bayar');
            $t->unsignedBigInteger('nilai_pembelian');
            $t->unsignedBigInteger('potongan_bon')->default(0);
            $t->unsignedBigInteger('potongan_lain')->default(0);
            $t->string('ket_potongan_lain')->nullable();
            $t->bigInteger('total_dibayar');
            $t->string('metode')->default('tunai');    // tunai|transfer
            $t->string('bukti_transfer')->nullable();
            $t->string('status')->default('sah');      // sah|batal
            $t->string('alasan_batal')->nullable();
            $t->foreignId('dibatalkan_oleh')->nullable()->constrained('users');
            $t->foreignId('tutup_kasir_id')->nullable()->constrained('tutup_kasir');
            $t->timestamp('dibayar_at');
            $t->timestamps();
            $t->unique(['ram_id', 'urut']);
            $t->unique(['ram_id', 'nomor_nota']);
            $t->index(['ram_id', 'tanggal', 'status']);
        });

        Schema::create('bon', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->foreignId('petani_id')->constrained('petani');
            $t->string('jenis');                        // pinjam|potong|koreksi
            $t->unsignedBigInteger('jumlah');
            $t->string('status')->default('disetujui'); // menunggu|disetujui|ditolak
            $t->date('jatuh_tempo')->nullable();
            $t->string('keterangan')->nullable();
            $t->foreignId('pembayaran_id')->nullable()->constrained('pembayaran')->nullOnDelete();
            $t->foreignId('diajukan_oleh')->constrained('users');
            $t->foreignId('diproses_oleh')->nullable()->constrained('users');
            $t->timestamp('diproses_at')->nullable();
            $t->foreignId('tutup_kasir_id')->nullable()->constrained('tutup_kasir');
            $t->timestamps();
        });

        Schema::create('pemeriksaan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->foreignId('pembayaran_id')->constrained('pembayaran');
            $t->foreignId('pemeriksa_id')->constrained('users');
            $t->string('hasil');                        // sesuai|tidak_sesuai
            $t->string('catatan')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->nullable()->constrained('ram');   // null = kejadian level platform (admin)
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('aksi');
            $t->string('model')->nullable();
            $t->unsignedBigInteger('model_id')->nullable();
            $t->text('perubahan')->nullable();
            $t->string('ip')->nullable();
            $t->timestamps();
            $t->index(['model', 'model_id']);
        });

        Schema::create('pengaturan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ram_id')->constrained('ram');
            $t->string('kunci');
            $t->string('nilai')->nullable();
            $t->timestamps();
            $t->unique(['ram_id', 'kunci']);
        });
    }

    public function down(): void
    {
        foreach (['pengaturan', 'audit_log', 'pemeriksaan', 'bon', 'pembayaran', 'tutup_kasir', 'sortasi_item', 'sortasi', 'tiket_timbang'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
