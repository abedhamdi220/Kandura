import React from 'react';
import { createBrowserRouter, RouterProvider, Navigate } from 'react-router-dom';
import { AuthProvider } from './contexts/AuthContext';
import { CartProvider } from './contexts/CartContext';

// Layouts
import { PublicLayout } from './layouts/PublicLayout';
import { GuestLayout } from './layouts/GuestLayout';
import { ProtectedLayout } from './layouts/ProtectedLayout';
import './i18n/config';
// Public & Auth Pages
import { LandingPage } from './pages/public/LandingPage';
import { CommunityPage } from './pages/public/CommunityPage';
import { LoginForm, RegisterForm } from './pages/auth/AuthPages';

// Dashboard & Protected Pages
import { DashboardOverview } from './pages/dashboard/DashboardOverview';
import { ManualBuilder } from './pages/dashboard/ManualBuilder';
import { CartAndCheckout } from './pages/dashboard/CartAndCheckout';
import { MyDesigns } from './pages/dashboard/MyDesigns';
import { OrdersAndReviews } from './pages/dashboard/OrdersAndReviews';
import { FinancialDashboard } from './pages/dashboard/FinancialDashboard';
import { NotificationsManager } from './pages/dashboard/NotificationsManager';

import { Profile } from './pages/dashboard/ProfileSettings';
import { Addresses } from './pages/dashboard/AddressManager';

// إعداد الروابط (Router)
const router = createBrowserRouter([
  {
    // Public Routes (متاحة للجميع)
    element: <PublicLayout />,
    children: [
      { path: '/', element: <LandingPage /> },
      { path: '/explore', element: <CommunityPage /> },
    ]
  },
  {
    // Guest Routes (متاحة لغير المسجلين فقط)
    element: <GuestLayout />,
    children: [
      { path: '/login', element: <LoginForm /> },
      { path: '/register', element: <RegisterForm /> },
    ]
  },
  {
    // Protected Routes (تتطلب تسجيل الدخول)
    element: <ProtectedLayout />,
    children: [
      { path: '/dashboard', element: <DashboardOverview /> },
      { path: '/dashboard/designs', element: <MyDesigns /> },
      { path: '/dashboard/orders', element: <OrdersAndReviews /> },
      { path: '/dashboard/wallet', element: <FinancialDashboard /> },
      { path: '/dashboard/profile', element: <Profile /> },
      { path: '/dashboard/addresses', element: <Addresses /> },
      { path: '/dashboard/notifications', element: <NotificationsManager /> },
      { path: '/builder', element: <ManualBuilder /> },
      { path: '/cart', element: <CartAndCheckout /> },
    ]
  },
  {
    // Fallback for 404
    path: '*',
    element: <Navigate to="/" replace />
  }
]);

export default function App() {
  return (
    <AuthProvider>
      <CartProvider>
        <RouterProvider router={router} />
      </CartProvider>
    </AuthProvider>
  );
}
