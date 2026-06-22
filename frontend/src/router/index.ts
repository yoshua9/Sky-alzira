import { createRouter, createWebHistory } from 'vue-router'
import UnitsListView from '../views/UnitsListView.vue'
import UnitDetailView from '../views/UnitDetailView.vue'
import CheckoutLayout from '../views/checkout/CheckoutLayout.vue'
import CheckoutLockView from '../views/checkout/CheckoutLockView.vue'
import CheckoutConditionsView from '../views/checkout/CheckoutConditionsView.vue'
import CheckoutPaymentView from '../views/checkout/CheckoutPaymentView.vue'
import CheckoutConfirmationView from '../views/checkout/CheckoutConfirmationView.vue'
import DealTimelineView from '../views/DealTimelineView.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      name: 'units-list',
      component: UnitsListView,
    },
    {
      path: '/units/:unitId',
      name: 'unit-detail',
      component: UnitDetailView,
      props: true,
    },
    {
      path: '/deals/:dealId',
      component: CheckoutLayout,
      children: [
        { path: 'reservar', name: 'checkout-lock', component: CheckoutLockView, meta: { step: 1 } },
        { path: 'condiciones', name: 'checkout-conditions', component: CheckoutConditionsView, meta: { step: 2 } },
        { path: 'pagar', name: 'checkout-payment', component: CheckoutPaymentView, meta: { step: 3 } },
        { path: 'confirmacion', name: 'checkout-confirmation', component: CheckoutConfirmationView, meta: { step: 4 } },
      ],
    },
    // Not nested under CheckoutLayout on purpose: it always renders the 4-step
    // stepper, which doesn't make sense for a read-only event log that isn't a
    // checkout step itself.
    {
      path: '/deals/:dealId/timeline',
      name: 'deal-timeline',
      component: DealTimelineView,
    },
  ],
})

export default router
