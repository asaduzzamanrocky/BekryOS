<?php

namespace App\Enums;

enum AuditAction: string
{
    case SignedIn = 'signed_in';
    case PasswordChanged = 'password_changed';
    case PinChanged = 'pin_changed';
    case SettingsAdded = 'settings_added';
    case SettingsChanged = 'settings_changed';
    case SettingsRemoved = 'settings_removed';
    case ShiftOpened = 'shift_opened';
    case ShiftClosed = 'shift_closed';
    case ShiftApproved = 'shift_approved';
    case CashIn = 'cash_in';
    case CashOut = 'cash_out';
    case PriceChanged = 'price_changed';
    case StaffAdded = 'staff_added';
    case StaffChanged = 'staff_changed';
    case StaffRemoved = 'staff_removed';

    /** The filter groups, with the English name that is also their translation key. */
    public const GROUPS = [
        'account' => 'Sign-in and passwords',
        'settings' => 'Settings',
        'cash' => 'Cash',
        'price' => 'Prices',
        'staff' => 'Staff',
    ];

    /** The English name, which is also the key its translation is stored under. */
    public function text(): string
    {
        return match ($this) {
            self::SignedIn => 'Signed in',
            self::PasswordChanged => 'Changed their password',
            self::PinChanged => 'Changed their approval PIN',
            self::SettingsAdded => 'Added to settings',
            self::SettingsChanged => 'Changed settings',
            self::SettingsRemoved => 'Removed from settings',
            self::ShiftOpened => 'Opened cash',
            self::ShiftClosed => 'Closed cash',
            self::ShiftApproved => 'Approved a cash difference',
            self::CashIn => 'Put cash in',
            self::CashOut => 'Took cash out',
            self::PriceChanged => 'Changed a price',
            self::StaffAdded => 'Added a staff member',
            self::StaffChanged => 'Changed a staff member',
            self::StaffRemoved => 'Removed a staff member',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::SignedIn, self::PasswordChanged, self::PinChanged => 'account',
            self::SettingsAdded, self::SettingsChanged, self::SettingsRemoved => 'settings',
            self::ShiftOpened, self::ShiftClosed, self::ShiftApproved, self::CashIn, self::CashOut => 'cash',
            self::PriceChanged => 'price',
            self::StaffAdded, self::StaffChanged, self::StaffRemoved => 'staff',
        };
    }

    /** @return list<self> */
    public static function inGroup(string $group): array
    {
        return array_values(array_filter(self::cases(), fn (self $action): bool => $action->group() === $group));
    }
}
