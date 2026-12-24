<?php

namespace App\Enums;

enum Permission: string
{
    case AdminAccess = 'admin.access';
    case DashboardView = 'dashboard.view';
    case CategoriesView = 'categories.view';
    case CategoriesCreate = 'categories.create';
    case CategoriesUpdate = 'categories.update';
    case CategoriesDelete = 'categories.delete';
    case ProductsView = 'products.view';
    case ProductsCreate = 'products.create';
    case ProductsUpdate = 'products.update';
    case ProductsDelete = 'products.delete';
    case ProductsPublish = 'products.publish';
    case ProductsUpdatePrice = 'products.update-price';
    case ProductsUpdateStock = 'products.update-stock';
    case ProductImagesManage = 'product-images.manage';
    case CustomersView = 'customers.view';
    case CustomersUpdate = 'customers.update';
    case CustomersDeactivate = 'customers.deactivate';
    case OrdersView = 'orders.view';
    case OrdersUpdateStatus = 'orders.update-status';
    case OrdersCancel = 'orders.cancel';
    case RolesView = 'roles.view';
    case RolesManage = 'roles.manage';
    case RolesAssign = 'roles.assign';
    case ReportsView = 'reports.view';
    case ReportsGenerate = 'reports.generate';
    case ReportsDownload = 'reports.download';
    case AuditLogsView = 'audit-logs.view';
}
