import { Route, Routes } from 'react-router'
import { Empty } from '@/components/states'
import { CustomerLayout } from '@/layouts/CustomerLayout'
import { AccountPage } from './account/AccountPage'
import { GuestOnly, RequireAuth } from './auth/guards'
import { LoginPage } from './auth/LoginPage'
import { RegisterPage } from './auth/RegisterPage'
import { CartPage } from './cart/CartPage'
import { ProductListPage } from './catalog/ProductListPage'
import { ProductPage } from './catalog/ProductPage'
import { CheckoutPage } from './checkout/CheckoutPage'
import { OrderPage } from './orders/OrderPage'
import { OrdersPage } from './orders/OrdersPage'

export default function ShopRoutes() {
  return (
    <Routes>
      <Route element={<CustomerLayout />}>
        <Route index element={<ProductListPage />} />
        <Route path="products/:slug" element={<ProductPage />} />
        <Route element={<GuestOnly />}>
          <Route path="login" element={<LoginPage />} />
          <Route path="register" element={<RegisterPage />} />
        </Route>
        <Route element={<RequireAuth />}>
          <Route path="cart" element={<CartPage />} />
          <Route path="checkout" element={<CheckoutPage />} />
          <Route path="orders" element={<OrdersPage />} />
          <Route path="orders/:number" element={<OrderPage />} />
          <Route path="account" element={<AccountPage />} />
        </Route>
        <Route path="*" element={<Empty title="Page not found" />} />
      </Route>
    </Routes>
  )
}
