import { _ as __nuxt_component_0 } from './nuxt-link-I3CxmzTR.mjs';
import { ref, mergeProps, unref, withCtx, createTextVNode, useSSRContext } from 'vue';
import { ssrRenderAttrs, ssrInterpolate, ssrRenderAttr, ssrRenderDynamicModel, ssrIncludeBooleanAttr, ssrLooseContain, ssrRenderComponent } from 'vue/server-renderer';
import { u as useAuth } from './useAuth-CaVVXvmH.mjs';
import { a as useRouter } from './server.mjs';
import '../_/nitro.mjs';
import 'node:http';
import 'node:https';
import 'node:events';
import 'node:buffer';
import 'node:fs';
import 'node:path';
import 'node:crypto';
import 'node:url';
import '../routes/renderer.mjs';
import 'vue-bundle-renderer/runtime';
import 'unhead/server';
import 'devalue';
import 'unhead/utils';
import 'vue-router';

const _sfc_main = {
  __name: "login",
  __ssrInlineRender: true,
  setup(__props) {
    useAuth();
    useRouter();
    const email = ref("");
    const password = ref("");
    const rememberMe = ref(false);
    const showPassword = ref(false);
    const loading = ref(false);
    const error = ref(null);
    return (_ctx, _push, _parent, _attrs) => {
      const _component_NuxtLink = __nuxt_component_0;
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "bg-white dark:bg-[#111621] font-display min-h-screen flex flex-col items-center justify-center p-4" }, _attrs))}><div class="w-full max-w-[440px] flex flex-col gap-6"><div class="flex justify-center mb-2"><div class="flex items-center gap-2"><div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary text-white"><span class="material-symbols-outlined text-2xl">grid_view</span></div><span class="text-xl font-bold text-gray-900 dark:text-white">Syntra</span></div></div><div class="rounded-xl bg-white dark:bg-[#1c1f26] shadow-sm border border-gray-200 dark:border-gray-800 p-8 flex flex-col gap-6"><div class="text-center"><h1 class="text-2xl font-bold text-gray-900 dark:text-white"> Log in to your workspace </h1><p class="text-sm text-gray-500 dark:text-[#9da6b8]"> Enter your details to access your projects. </p></div>`);
      if (unref(error)) {
        _push(`<div class="text-sm text-red-400 bg-red-500/10 border border-red-500/20 rounded-lg px-4 py-3">${ssrInterpolate(unref(error))}</div>`);
      } else {
        _push(`<!---->`);
      }
      _push(`<form class="flex flex-col gap-5"><div class="flex flex-col gap-2"><label class="text-sm font-medium text-gray-900 dark:text-white" for="email">Email Address</label><input id="email"${ssrRenderAttr("value", unref(email))} type="email" placeholder="name@company.com" required class="form-input w-full rounded-lg border px-4 py-3 text-sm border-gray-300 dark:border-[#3c4453] bg-white dark:bg-[#111318] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-[#9da6b8] focus:border-primary focus:ring-1 focus:ring-primary"></div><div class="flex flex-col gap-2"><label class="text-sm font-medium text-gray-900 dark:text-white" for="password">Password</label><div class="relative"><input id="password"${ssrRenderAttr("type", unref(showPassword) ? "text" : "password")}${ssrRenderDynamicModel(unref(showPassword) ? "text" : "password", unref(password), null)} placeholder="••••••••" required class="form-input w-full rounded-lg border px-4 py-3 pr-10 text-sm border-gray-300 dark:border-[#3c4453] bg-white dark:bg-[#111318] text-gray-900 dark:text-white"><button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400"><span class="material-symbols-outlined text-[20px]">${ssrInterpolate(unref(showPassword) ? "visibility_off" : "visibility")}</span></button></div></div><div class="flex justify-between items-center"><label class="flex items-center gap-2 text-sm"><input type="checkbox"${ssrIncludeBooleanAttr(Array.isArray(unref(rememberMe)) ? ssrLooseContain(unref(rememberMe), null) : unref(rememberMe)) ? " checked" : ""} class="rounded text-primary"><span class="text-gray-700 dark:text-[#9da6b8]">Remember me</span></label><a class="text-sm font-medium text-[#306ee8] hover:text-blue-500" href="#">Forgot password?</a></div><button type="submit"${ssrIncludeBooleanAttr(unref(loading)) ? " disabled" : ""} class="bg-[#306ee8] text-white rounded-lg py-3 font-semibold hover:bg-blue-600 transition-colors disabled:opacity-60 disabled:cursor-not-allowed flex items-center justify-center gap-2">`);
      if (unref(loading)) {
        _push(`<span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>`);
      } else {
        _push(`<!---->`);
      }
      _push(` ${ssrInterpolate(unref(loading) ? "Logging in..." : "Log In")}</button></form><div class="flex items-center gap-4 py-2"><div class="grow border-t dark:border-gray-700"></div><span class="text-xs text-gray-400 uppercase">Or continue with</span><div class="grow border-t dark:border-gray-700"></div></div><div class="flex flex-col gap-3"><button class="border dark:border-[#3c4453] rounded-lg py-2.5 text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-[#252932] flex items-center justify-center gap-2 transition-colors"><svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"></path><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"></path><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"></path><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"></path></svg> Continue with Google </button><button class="border dark:border-[#3c4453] rounded-lg py-2.5 text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-[#252932] flex items-center justify-center gap-2 transition-colors"><svg class="h-5 w-5 fill-current" viewBox="0 0 24 24"><path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"></path></svg> Continue with GitHub </button></div></div><p class="text-center text-sm text-gray-500 dark:text-gray-400"> Don&#39;t have an account? `);
      _push(ssrRenderComponent(_component_NuxtLink, {
        to: "/signup",
        class: "text-[#306ee8] font-medium hover:text-[#2851c5] ml-1"
      }, {
        default: withCtx((_, _push2, _parent2, _scopeId) => {
          if (_push2) {
            _push2(`Sign up`);
          } else {
            return [
              createTextVNode("Sign up")
            ];
          }
        }),
        _: 1
      }, _parent));
      _push(`</p></div></div>`);
    };
  }
};
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("pages/login.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};

export { _sfc_main as default };
//# sourceMappingURL=login-CSjZ9Wco.mjs.map
