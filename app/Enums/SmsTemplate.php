<?php

namespace App\Enums;

enum SmsTemplate: string
{
    case SaleReceipt = 'sale_receipt';
    case OrderConfirmed = 'order_confirmed';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case DailySummary = 'daily_summary';

    /** The English name, which is also the key its translation is stored under. */
    public function text(): string
    {
        return match ($this) {
            self::SaleReceipt => 'Sale receipt',
            self::OrderConfirmed => 'Order confirmed',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::DailySummary => 'Daily sales summary',
        };
    }

    /** When it is sent, in English. Also a translation key. */
    public function hint(): string
    {
        return match ($this) {
            self::SaleReceipt => 'Sent after a sale when the cashier enters the customer’s phone.',
            self::DailySummary => 'Sent to the owner’s phone once a day.',
            default => 'Will be used once delivery orders are available.',
        };
    }

    /** @return list<string> */
    public function placeholders(): array
    {
        return $this === self::DailySummary
            ? ['bakery_name', 'date', 'sales_count', 'total']
            : ['customer_name', 'invoice_no', 'total', 'bakery_name', 'branch_phone'];
    }

    public function defaultBody(string $language): string
    {
        $bangla = $language === 'bn';

        return match ($this) {
            self::SaleReceipt => $bangla
                ? 'প্রিয় {customer_name}, {bakery_name} থেকে কেনাকাটার জন্য ধন্যবাদ। ইনভয়েস {invoice_no}, মোট {total}।'
                : 'Dear {customer_name}, thank you for shopping at {bakery_name}. Invoice {invoice_no}, total {total}.',
            self::OrderConfirmed => $bangla
                ? 'প্রিয় {customer_name}, আপনার অর্ডার {invoice_no} নিশ্চিত হয়েছে। মোট {total}। {bakery_name}, {branch_phone}'
                : 'Dear {customer_name}, your order {invoice_no} is confirmed. Total {total}. {bakery_name}, {branch_phone}',
            self::OutForDelivery => $bangla
                ? 'আপনার অর্ডার {invoice_no} ডেলিভারির জন্য বের হয়েছে। {bakery_name}, {branch_phone}'
                : 'Your order {invoice_no} is out for delivery. {bakery_name}, {branch_phone}',
            self::Delivered => $bangla
                ? 'আপনার অর্ডার {invoice_no} পৌঁছে দেওয়া হয়েছে। ধন্যবাদ! {bakery_name}'
                : 'Your order {invoice_no} has been delivered. Thank you! {bakery_name}',
            self::DailySummary => $bangla
                ? '{bakery_name}: {date} তারিখে {sales_count}টি বিক্রি, মোট {total}।'
                : '{bakery_name}, {date}: {sales_count} sale(s), total {total}.',
        };
    }
}
