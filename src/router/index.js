import { createRouter, createWebHistory } from 'vue-router'
import Login from '../pages/Login.vue'
import Signup from '../pages/Signup.vue'
import Dashboard from '../pages/Dashboard.vue'

const routes = [
  { path: '/Login', name: 'login', component: Login },
  { path: '/Signup', name: 'signup', component: Signup },
  { path: '/Dashboard', name: 'dashboard', component: Dashboard },
  { path: '/', redirect: '/login' }, // default route
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

export default router
