<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'Super Admin';
    case CatalogManager = 'Catalog Manager';
    case PricingInventoryManager = 'Pricing & Inventory Manager';
    case OrderManager = 'Order Manager';
    case Support = 'Support';

    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => Permission::cases(),
            self::CatalogManager => [
                Permission::AdminAccess,
                Permission::CategoriesView,
                Permission::CategoriesCreate,
                Permission::CategoriesUpdate,
                Permission::CategoriesDelete,
                Permission::ProductsView,
                Permission::ProductsCreate,
                Permission::ProductsUpdate,
                Permission::ProductsPublish,
                Permission::ProductImagesManage,
            ],
            self::PricingInventoryManager => [
                Permission::AdminAccess,
                Permission::DashboardView,
                Permission::CategoriesView,
                Permission::ProductsView,
                Permission::ProductsUpdatePrice,
                Permission::ProductsUpdateStock,
            ],
            self::OrderManager => [
                Permission::AdminAccess,
                Permission::DashboardView,
                Permission::ProductsView,
                Permission::OrdersView,
                Permission::OrdersUpdateStatus,
                Permission::OrdersCancel,
                Permission::CustomersView,
                Permission::ReportsView,
                Permission::ReportsGenerate,
                Permission::ReportsDownload,
            ],
            self::Support => [
                Permission::AdminAccess,
                Permission::OrdersView,
                Permission::CustomersView,
            ],
        };
    }
}
