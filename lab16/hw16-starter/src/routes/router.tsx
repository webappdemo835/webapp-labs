import { createBrowserRouter, createMemoryRouter, Navigate, type RouteObject } from 'react-router'
import { redirectIfAuthenticated, requireSession } from './authMiddleware.ts'
import { AppHydrateFallback } from './AppHydrateFallback.tsx'
import { AboutPage } from './AboutPage.tsx'
import { AppLayout } from './AppLayout.tsx'
import { LoginPage } from './LoginPage.tsx'
import { NotFoundPage } from './NotFoundPage.tsx'
import { NewTaskPage } from './NewTaskPage.tsx'
import { TaskDetailPage } from './TaskDetailPage.tsx'
import { RootLayout } from './RootLayout.tsx'
import { RouteError } from './RouteError.tsx'
import { TasksPage } from './TasksPage.tsx'

// เส้นทางเป็น "ออบเจ็กต์ข้อมูล" (Data mode): middleware, errorElement, lazy อยู่ในที่เดียว
export function createAppRoutes(): RouteObject[] {
  return [
    {
      Component: RootLayout,
      HydrateFallback: AppHydrateFallback,
      ErrorBoundary: RouteError,
      children: [
        { path: '/about', Component: AboutPage },
        {
          path: '/login',
          middleware: [redirectIfAuthenticated],
          Component: LoginPage,
        },
        {
          path: '/',
          middleware: [requireSession],
          Component: AppLayout,
          children: [
            { index: true, element: <Navigate to="/tasks" replace /> },
            { path: 'tasks', Component: TasksPage },
            { path: 'tasks/new', Component: NewTaskPage },
            { path: 'tasks/:id', Component: TaskDetailPage },
            { path: 'admin', lazy: () => import('./AdminPage.tsx') },
          ],
        },
        { path: '*', Component: NotFoundPage },
      ],
    },
  ]
}

// router สร้างครั้งเดียวนอก React tree (ห้ามอยู่ใน state/สร้างใหม่ทุก render)
export function createAppRouter() {
  return createBrowserRouter(createAppRoutes())
}

export function createTestRouter(initialEntries: string[]) {
  return createMemoryRouter(createAppRoutes(), { initialEntries })
}
