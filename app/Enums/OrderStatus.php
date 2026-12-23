<?php

namespace App\Enums;

/** 14 status aktif, nilai sesuai orders.orderStatus di printsir_v2.sql, label sesuai RULES §5. */
enum OrderStatus: string
{
    case New = 'new';
    case NeedsReupload = 'needs_reupload';
    case WaitingPriceConfirmation = 'waiting_price_confirmation';
    case WaitingPayment = 'waiting_payment';
    case PaymentVerification = 'payment_verification';
    case PaymentRejected = 'payment_rejected';
    case Designing = 'designing';
    case AdminDesignReview = 'admin_design_review';
    case WaitingCustomerReview = 'waiting_customer_review';
    case ReadyForProduction = 'ready_for_production';
    case InProduction = 'in_production';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Menunggu Review Admin',
            self::NeedsReupload => 'Perlu Unggah Ulang File',
            self::WaitingPriceConfirmation => 'Menunggu Konfirmasi Harga',
            self::WaitingPayment => 'Menunggu Pembayaran',
            self::PaymentVerification => 'Menunggu Verifikasi Pembayaran',
            self::PaymentRejected => 'Pembayaran Ditolak',
            self::Designing => 'Desain Dikerjakan',
            self::AdminDesignReview => 'Review Desain Admin',
            self::WaitingCustomerReview => 'Menunggu Persetujuan Customer',
            self::ReadyForProduction => 'Siap Produksi',
            self::InProduction => 'Diproduksi',
            self::ReadyForPickup => 'Siap Diambil',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Nada warna: dipakai sebagai kelas CSS `nada-*`. */
    public function nada(): string
    {
        return match ($this) {
            self::New, self::ReadyForProduction => 'netral',
            self::WaitingPriceConfirmation, self::WaitingPayment, self::WaitingCustomerReview => 'aksi',
            self::NeedsReupload, self::PaymentRejected => 'peringatan',
            self::PaymentVerification, self::Designing, self::AdminDesignReview, self::InProduction => 'progres',
            self::ReadyForPickup, self::Completed => 'sukses',
            self::Cancelled => 'galat',
        };
    }

    public function ikon(): string
    {
        return match ($this->nada()) {
            'netral' => 'ps-clock',
            'aksi' => 'ps-hand',
            'peringatan' => 'ps-alert-triangle',
            'progres' => 'ps-loader',
            'sukses' => 'ps-check-circle',
            'galat' => 'ps-x-circle',
        };
    }

    /** Kelompok filter Pesanan Saya. */
    public function kelompokCustomer(): string
    {
        return match (true) {
            in_array($this->nada(), ['aksi', 'peringatan']) => 'tindakan',
            in_array($this, [self::Completed, self::Cancelled]) => 'selesai',
            default => 'diproses',
        };
    }

    /** Kelompok antrean Admin, null bila giliran pihak lain. */
    public function antreanAdmin(): ?string
    {
        return match ($this) {
            self::New => 'baru',
            self::PaymentVerification => 'pembayaran',
            self::AdminDesignReview => 'desain',
            self::ReadyForProduction, self::InProduction, self::ReadyForPickup => 'produksi',
            default => null,
        };
    }
}
