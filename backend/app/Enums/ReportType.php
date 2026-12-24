<?php

namespace App\Enums;

enum ReportType: string
{
    case Orders = 'orders';
    case Products = 'products';
    case Customers = 'customers';

    public function requiredPermission(): Permission
    {
        return match ($this) {
            self::Orders => Permission::OrdersView,
            self::Products => Permission::ProductsView,
            self::Customers => Permission::CustomersView,
        };
    }
}
