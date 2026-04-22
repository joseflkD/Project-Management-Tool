import { y as executeAsync } from '../_/nitro.mjs';
import { e as defineNuxtRouteMiddleware, n as navigateTo } from './server.mjs';
import { u as useAuth } from './useAuth-CaVVXvmH.mjs';
import 'node:http';
import 'node:https';
import 'node:events';
import 'node:buffer';
import 'node:fs';
import 'node:path';
import 'node:crypto';
import 'node:url';
import 'vue';
import '../routes/renderer.mjs';
import 'vue-bundle-renderer/runtime';
import 'vue/server-renderer';
import 'unhead/server';
import 'devalue';
import 'unhead/utils';
import 'vue-router';

const auth = defineNuxtRouteMiddleware(async (to) => {
  let __temp, __restore;
  const { isAuthenticated, fetchUser } = useAuth();
  if (!isAuthenticated.value) {
    [__temp, __restore] = executeAsync(() => fetchUser()), await __temp, __restore();
  }
  if (!isAuthenticated.value) {
    return navigateTo("/login");
  }
});

export { auth as default };
//# sourceMappingURL=auth-WFGEa7qP.mjs.map
