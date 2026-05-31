const routes = [
  {
    path: '/',
    component: () => import('layouts/LandingLayout.vue'),
    children: [
      { path: '', component: () => import('pages/LandingPage.vue') },
      { path: 'privacy', component: () => import('pages/PrivacyPage.vue') },
      { path: 'terms', component: () => import('pages/TermsPage.vue') },
      { path: 'contacts', component: () => import('pages/ContactsPage.vue') },
      { path: 'pricing', component: () => import('pages/PricingPage.vue') }
    ],
  },
  {
    path: '/app',
    component: () => import('layouts/MainLayout.vue'),
    children: [
      { path: '', component: () => import('pages/IndexPage.vue') },
      { path: 'user', component: () => import('pages/UserPage.vue') },
      { path: 'support', component: () => import('pages/SupportPage.vue') },
      { path: 'history', component: () => import('pages/HistoryPage.vue') },
      { path: 'reports', component: () => import('pages/ReportsPage.vue') },
      { path: 'sync-wizard', component: () => import('pages/SyncWizardPage.vue') }
    ],
  },

  // Always leave this as last one,
  // but you can also remove it
  {
    path: '/:catchAll(.*)*',
    component: () => import('pages/ErrorNotFound.vue'),
  },
]

export default routes
