import { _ as __nuxt_component_0 } from './nuxt-link-I3CxmzTR.mjs';
import { ref, mergeProps, unref, withCtx, createTextVNode, useSSRContext } from 'vue';
import { ssrRenderAttrs, ssrRenderStyle, ssrInterpolate, ssrRenderAttr, ssrRenderDynamicModel, ssrIncludeBooleanAttr, ssrLooseContain, ssrRenderComponent } from 'vue/server-renderer';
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
  __name: "signup",
  __ssrInlineRender: true,
  setup(__props) {
    useAuth();
    useRouter();
    const name = ref("");
    const email = ref("");
    const password = ref("");
    const showPassword = ref(false);
    const agree = ref(false);
    const loading = ref(false);
    const error = ref(null);
    return (_ctx, _push, _parent, _attrs) => {
      const _component_NuxtLink = __nuxt_component_0;
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "bg-background-light dark:bg-[#111621] font-display min-h-screen flex flex-col lg:flex-row" }, _attrs))}><div class="hidden lg:flex w-1/2 relative flex-col justify-end p-12 bg-cover bg-center" style="${ssrRenderStyle({ "background-image": 'url("https://lh3.googleusercontent.com/aida-public/AB6AXuCLNCVzqT0GE9PxUFbXB_oxbgL2LwCnX9CwJ07l2zLlIZr42-JjBeWFb1rNg6bh45C3U9MsQrPVJypA5A6DHAR3QHUnxCZUN0E8Aqs0e0IgoUcycdxRjH6DvchfSf4S0T54QcPsSFw_NDO_iNBtYJw6GPsXwKhWLSQjcXGs_s-xF4JDmxJYdNo16DAHiIDg6f4EKIX-Q8ezuZEo_DXpbwLUQlktk0LUytS9_na8D4Xg4qKEvyRC0DOv4TDgc8ngqlcqoXAckCBmkQQ")' })}"><div class="absolute inset-0 bg-gradient-to-t from-[#111621] via-[#111621]/80 to-[#306ee8]/20"></div><div class="absolute inset-0 bg-gradient-to-t from-[#111621] via-transparent to-transparent"></div><div class="relative z-10 max-w-lg"><div class="mb-6 flex h-12 w-12 items-center justify-center rounded-xl bg-[#306ee8]/20 backdrop-blur-sm border border-[#306ee8]/30"><span class="material-symbols-outlined text-[#306ee8] text-3xl">token</span></div><h1 class="text-4xl font-bold tracking-tight text-white mb-4 leading-tight"> Ship faster with clarity. </h1><p class="text-lg text-gray-300 font-medium leading-relaxed"> Manage your projects with the ultimate developer-focused tool. Streamline workflows and collaborate without friction. </p><div class="mt-8 flex items-center gap-4"><div class="flex -space-x-3"><img class="h-10 w-10 rounded-full border-2 border-[#111621] object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuC9rxS3PLWuyth4aMEedF-8GxO8xDTF2hoVT4et2lTwQo1T8tU5M9YCl_5L1LF0nyzkgYsTJEawzkf-ZdSLIKFjZOLgBjXjIa3yK6fQWrwPghvbIHJswSR0-0uKH6CkWBlotBIWBW18cckrdgy8nzX2wYe13w_KiyU2NVAO0AMTbR9oh9Fcu32e0J3-pPDNhm8wXFPONdjw6IPon1_ozkEm2XrnIHJkF0YZWzeeU2W6FkxsqCS1kiwMAZ8iLyeWwcf5AQs7M9Fc99M"><img class="h-10 w-10 rounded-full border-2 border-[#111621] object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCk9s9-1sWJ0R8oK4g2YKy_gDauP9ULk_7M4_1RX7IpvIjql9nZ_rpLgVXzWf2rh3oG7DjEwysgptObPn7SDxK3C0rMEYJP-UIa832i05g36zyi3iMvdBu70_CrNf_Va0Lp2vjIQwDPohKSXHikcaTQ8zLwxqssMRRq6VN3k8vBxMxRlgnwwHQSilq8RDJzsRaR9s8qQFlhhVWSwd5kdoubiqtjsPR0y0X2qqiCdBX26zJtBoNvMGOCupiSm33J7AJMMEA2tQq8LYo"><div class="flex h-10 w-10 items-center justify-center rounded-full border-2 border-[#111621] bg-[#1c1f26] text-xs font-medium text-white">+2k</div></div><div class="text-sm text-[#9da6b8]"><span class="text-white font-semibold">4.9/5</span> from 2,000+ developer teams </div></div></div></div><div class="flex w-full lg:w-1/2 flex-col justify-center px-4 py-12 sm:px-6 lg:px-20 xl:px-24 bg-background-light dark:bg-[#111621]"><div class="mx-auto w-full max-w-sm lg:w-96"><div class="lg:hidden mb-8 flex items-center gap-2"><span class="material-symbols-outlined text-[#306ee8] text-4xl">token</span><span class="text-xl font-bold text-gray-900 dark:text-white">Syntra</span></div><div class="flex flex-col gap-2 mb-8"><h1 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white"> Create your account </h1><p class="text-sm text-[#9da6b8]">Enter your details to sign up.</p></div>`);
      if (unref(error)) {
        _push(`<div class="mb-5 text-sm text-red-400 bg-red-500/10 border border-red-500/20 rounded-lg px-4 py-3">${ssrInterpolate(unref(error))}</div>`);
      } else {
        _push(`<!---->`);
      }
      _push(`<form class="flex flex-col gap-5"><div class="flex flex-col gap-2"><label class="text-sm font-medium text-gray-900 dark:text-white" for="name">Full Name</label><input${ssrRenderAttr("value", unref(name))} type="text" id="name" placeholder="John Doe" required class="w-full rounded-lg border px-4 py-3 text-sm border-gray-300 dark:border-[#3c4453] bg-white dark:bg-[#111318] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-[#9da6b8] focus:border-[#306ee8] focus:ring-1 focus:ring-[#306ee8]"></div><div class="flex flex-col gap-2"><label class="text-sm font-medium text-gray-900 dark:text-white" for="email">Email Address</label><input${ssrRenderAttr("value", unref(email))} type="email" id="email" placeholder="name@company.com" required class="w-full rounded-lg border px-4 py-3 text-sm border-gray-300 dark:border-[#3c4453] bg-white dark:bg-[#111318] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-[#9da6b8] focus:border-[#306ee8] focus:ring-1 focus:ring-[#306ee8]"></div><div class="flex flex-col gap-2"><label class="text-sm font-medium text-gray-900 dark:text-white" for="password">Password</label><div class="relative"><input${ssrRenderAttr("type", unref(showPassword) ? "text" : "password")}${ssrRenderDynamicModel(unref(showPassword) ? "text" : "password", unref(password), null)} id="password" placeholder="••••••••" required class="w-full rounded-lg border px-4 py-3 pr-10 text-sm border-gray-300 dark:border-[#3c4453] bg-white dark:bg-[#111318] text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-[#9da6b8] focus:border-[#306ee8] focus:ring-1 focus:ring-[#306ee8]"><button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400"><span class="material-symbols-outlined text-[20px]">${ssrInterpolate(unref(showPassword) ? "visibility_off" : "visibility")}</span></button></div></div><div class="flex justify-between items-center"><label class="flex items-center gap-2 text-sm"><input type="checkbox"${ssrIncludeBooleanAttr(Array.isArray(unref(agree)) ? ssrLooseContain(unref(agree), null) : unref(agree)) ? " checked" : ""} class="rounded text-[#306ee8]"><span class="text-gray-700 dark:text-[#9da6b8]">I agree to the terms</span></label></div><button type="submit"${ssrIncludeBooleanAttr(unref(loading) || !unref(agree)) ? " disabled" : ""} class="bg-[#306ee8] text-white rounded-lg py-3 font-semibold hover:bg-[#2851c5] transition-colors disabled:opacity-60 disabled:cursor-not-allowed flex items-center justify-center gap-2">`);
      if (unref(loading)) {
        _push(`<span class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>`);
      } else {
        _push(`<!---->`);
      }
      _push(` ${ssrInterpolate(unref(loading) ? "Creating account..." : "Sign Up")}</button></form><div class="flex items-center gap-4 py-4"><div class="grow border-t dark:border-[#3c4453]"></div><span class="text-xs text-gray-400 uppercase">Or continue with</span><div class="grow border-t dark:border-[#3c4453]"></div></div><div class="flex flex-col gap-3"><button class="border dark:border-[#3c4453] rounded-lg py-2.5 text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-[#252932] flex items-center justify-center gap-2 transition-colors"><svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"></path><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"></path><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"></path><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"></path></svg> Continue with Google </button><button class="border dark:border-[#3c4453] rounded-lg py-2.5 text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-[#252932] flex items-center justify-center gap-2 transition-colors"><svg class="h-5 w-5 fill-current" viewBox="0 0 24 24"><path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"></path></svg> Continue with GitHub </button></div><p class="mt-8 text-center text-sm text-[#9da6b8]"> Already have an account? `);
      _push(ssrRenderComponent(_component_NuxtLink, {
        to: "/login",
        class: "text-[#306ee8] font-medium hover:text-[#2851c5] ml-1"
      }, {
        default: withCtx((_, _push2, _parent2, _scopeId) => {
          if (_push2) {
            _push2(`Sign in`);
          } else {
            return [
              createTextVNode("Sign in")
            ];
          }
        }),
        _: 1
      }, _parent));
      _push(`</p></div></div></div>`);
    };
  }
};
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("pages/signup.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};

export { _sfc_main as default };
//# sourceMappingURL=signup-DjT1cPRu.mjs.map
