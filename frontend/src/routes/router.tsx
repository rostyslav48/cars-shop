import { createBrowserRouter, Navigate } from 'react-router'
import { Layout } from '../components/Layout'
import { CarsPage } from '../pages/CarsPage'
import { DealersPage } from '../pages/DealersPage'
import { ManufacturersPage } from '../pages/ManufacturersPage'
import { NotFoundPage } from '../pages/NotFoundPage'

export const router = createBrowserRouter([
  {
    path: '/',
    element: <Layout />,
    children: [
      { index: true, element: <Navigate to="/cars" replace /> },
      { path: 'manufacturers', element: <ManufacturersPage /> },
      { path: 'cars', element: <CarsPage /> },
      { path: 'dealers', element: <DealersPage /> },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
])
