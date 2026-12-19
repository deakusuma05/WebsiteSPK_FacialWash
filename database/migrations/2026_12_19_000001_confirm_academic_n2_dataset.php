<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('respondents')
            ->where('code', 'N2')
            ->where('is_active', true)
            ->update([
                'confirmation_status' => 'confirmed',
                'confirmed_at' => now(),
                'confirmation_evidence_note' => 'Konfirmasi dataset akademik untuk kebutuhan simulasi SPK.',
                'notes' => 'Dataset N2 dikonfirmasi untuk kebutuhan simulasi akademik SPK.',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('respondents')
            ->where('code', 'N2')
            ->where('confirmation_evidence_note', 'Konfirmasi dataset akademik untuk kebutuhan simulasi SPK.')
            ->update([
                'confirmation_status' => 'pending_reconfirmation',
                'confirmed_at' => null,
                'confirmation_evidence_note' => null,
                'notes' => 'Revisi matematis, menunggu bukti konfirmasi N2.',
                'updated_at' => now(),
            ]);
    }
};
