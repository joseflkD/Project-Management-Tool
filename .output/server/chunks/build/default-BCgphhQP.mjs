import { ref, provide, mergeProps, unref, withCtx, createVNode, toDisplayString, openBlock, createBlock, createCommentVNode, useSSRContext } from 'vue';
import { ssrRenderAttrs, ssrRenderComponent, ssrRenderSlot, ssrRenderClass, ssrInterpolate, ssrRenderList, ssrRenderAttr } from 'vue/server-renderer';
import { _ as __nuxt_component_0 } from './nuxt-link-I3CxmzTR.mjs';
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

const _sfc_main$3 = {
  __name: "AppSidebarItem",
  __ssrInlineRender: true,
  props: {
    icon: { type: String, required: true },
    label: { type: String, default: "" },
    active: { type: Boolean, default: false },
    badge: { type: Number, default: null },
    to: { type: String, default: "#" },
    isOpen: { type: Boolean, default: true }
  },
  setup(__props) {
    return (_ctx, _push, _parent, _attrs) => {
      const _component_NuxtLink = __nuxt_component_0;
      _push(ssrRenderComponent(_component_NuxtLink, mergeProps({
        to: __props.to,
        class: [
          "flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors cursor-pointer group",
          __props.active ? "bg-primary/10 text-primary" : "text-text-secondary hover:bg-[#1c1f26] hover:text-white",
          !__props.isOpen ? "justify-center" : ""
        ]
      }, _attrs), {
        default: withCtx((_, _push2, _parent2, _scopeId) => {
          if (_push2) {
            _push2(`<span class="material-symbols-outlined text-[22px] shrink-0"${_scopeId}>${ssrInterpolate(__props.icon)}</span>`);
            if (__props.label) {
              _push2(`<span class="text-sm font-medium truncate flex-1"${_scopeId}>${ssrInterpolate(__props.label)}</span>`);
            } else {
              _push2(`<!---->`);
            }
            if (__props.badge && __props.isOpen) {
              _push2(`<span class="ml-auto bg-primary text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none"${_scopeId}>${ssrInterpolate(__props.badge)}</span>`);
            } else {
              _push2(`<!---->`);
            }
          } else {
            return [
              createVNode("span", { class: "material-symbols-outlined text-[22px] shrink-0" }, toDisplayString(__props.icon), 1),
              __props.label ? (openBlock(), createBlock("span", {
                key: 0,
                class: "text-sm font-medium truncate flex-1"
              }, toDisplayString(__props.label), 1)) : createCommentVNode("", true),
              __props.badge && __props.isOpen ? (openBlock(), createBlock("span", {
                key: 1,
                class: "ml-auto bg-primary text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none"
              }, toDisplayString(__props.badge), 1)) : createCommentVNode("", true)
            ];
          }
        }),
        _: 1
      }, _parent));
    };
  }
};
const _sfc_setup$3 = _sfc_main$3.setup;
_sfc_main$3.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("components/AppSidebarItem.vue");
  return _sfc_setup$3 ? _sfc_setup$3(props, ctx) : void 0;
};
const _sfc_main$2 = {
  __name: "AppSidebar",
  __ssrInlineRender: true,
  props: {
    isOpen: { type: Boolean, default: true }
  },
  setup(__props) {
    const props = __props;
    const project = {
      name: "Project Manager",
      version: "Sprint v2.4"
    };
    const navItems = [
      { icon: "grid_view", label: "Dashboard", to: "/dashboard", active: true },
      { icon: "folder_open", label: "Projects", to: "#" },
      { icon: "task_alt", label: "My Tasks", to: "#", badge: 4 },
      { icon: "group", label: "Team", to: "#" },
      { icon: "bar_chart", label: "Reports", to: "#" }
    ];
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<aside${ssrRenderAttrs(mergeProps({
        class: [
          "flex flex-col justify-between border-r border-border-dark bg-[#111318] p-4 transition-all duration-300",
          props.isOpen ? "w-64" : "w-16"
        ]
      }, _attrs))}><div class="flex flex-col gap-6"><div class="${ssrRenderClass([!props.isOpen ? "justify-center" : "", "flex gap-3 items-center px-2"])}"><div class="bg-center bg-no-repeat bg-cover rounded-lg size-10 shrink-0 bg-primary/20 flex items-center justify-center"><span class="material-symbols-outlined text-primary">grid_view</span></div>`);
      if (props.isOpen) {
        _push(`<div class="flex flex-col overflow-hidden"><h2 class="text-white text-base font-bold leading-tight truncate">${ssrInterpolate(project.name)}</h2><p class="text-text-secondary text-xs font-medium">${ssrInterpolate(project.version)}</p></div>`);
      } else {
        _push(`<!---->`);
      }
      _push(`</div><nav class="flex flex-col gap-2"><!--[-->`);
      ssrRenderList(navItems, (item) => {
        _push(ssrRenderComponent(_sfc_main$3, {
          key: item.label,
          icon: item.icon,
          label: props.isOpen ? item.label : "",
          active: item.active,
          badge: item.badge,
          to: item.to,
          "is-open": props.isOpen
        }, null, _parent));
      });
      _push(`<!--]--></nav></div><div class="flex flex-col gap-4 mt-auto">`);
      _push(ssrRenderComponent(_sfc_main$3, {
        icon: "settings",
        label: props.isOpen ? "Settings" : "",
        to: "#",
        "is-open": props.isOpen
      }, null, _parent));
      _push(`<button class="${ssrRenderClass([props.isOpen ? "px-4 w-full justify-start" : "w-10 px-0 justify-center", "flex items-center justify-center gap-2 overflow-hidden rounded-lg h-10 bg-primary text-white text-sm font-bold shadow-lg shadow-primary/20 transition-all duration-200 hover:bg-blue-600"])}"><span class="material-symbols-outlined text-lg">add</span>`);
      if (props.isOpen) {
        _push(`<span class="truncate">New Project</span>`);
      } else {
        _push(`<!---->`);
      }
      _push(`</button></div></aside>`);
    };
  }
};
const _sfc_setup$2 = _sfc_main$2.setup;
_sfc_main$2.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("components/AppSidebar.vue");
  return _sfc_setup$2 ? _sfc_setup$2(props, ctx) : void 0;
};
const _sfc_main$1 = {
  __name: "AppHeader",
  __ssrInlineRender: true,
  emits: ["toggle-sidebar"],
  setup(__props, { emit: __emit }) {
    const { user } = useAuth();
    useRouter();
    const searchQuery = ref("");
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<header${ssrRenderAttrs(mergeProps({ class: "shrink-0 h-16 border-b border-border-dark bg-[#111318] px-6 flex items-center justify-between gap-4" }, _attrs))}><div class="flex items-center"><button class="text-white p-2 rounded hover:bg-[#292e38] transition-colors"><span class="material-symbols-outlined text-2xl">menu</span></button><h2 class="ml-3 text-lg font-bold text-white tracking-widest">S y n t r a</h2></div><div class="hidden md:flex flex-1 max-w-xl"><label class="relative w-full"><span class="absolute inset-y-0 left-0 flex items-center pl-3 text-text-secondary"><span class="material-symbols-outlined text-[20px]">search</span></span><input${ssrRenderAttr("value", unref(searchQuery))} type="text" placeholder="Search tasks, commits, or issues..." class="w-full bg-[#292e38] text-white rounded-lg pl-10 pr-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/50 border-none placeholder:text-text-secondary transition-all"></label></div><div class="flex items-center gap-3"><button class="relative p-2 text-text-secondary hover:text-primary transition-colors"><span class="material-symbols-outlined">notifications</span><span class="absolute top-2 right-2 size-2 bg-red-500 rounded-full border-2 border-[#111318]"></span></button><div class="h-6 w-px bg-border-dark mx-1"></div><div class="flex items-center gap-3 pl-1"><div class="text-right hidden sm:block"><p class="text-sm font-medium text-white">${ssrInterpolate(unref(user)?.name ?? "User")}</p><p class="text-xs text-text-secondary">${ssrInterpolate(unref(user)?.role ?? "Member")}</p></div><button class="size-9 rounded-full bg-primary/20 border-2 border-primary/30 flex items-center justify-center text-primary font-bold text-sm hover:bg-primary/30 transition-colors"${ssrRenderAttr("title", `Logout ${unref(user)?.name}`)}>${ssrInterpolate(unref(user)?.name?.[0]?.toUpperCase() ?? "U")}</button></div></div></header>`);
    };
  }
};
const _sfc_setup$1 = _sfc_main$1.setup;
_sfc_main$1.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("components/AppHeader.vue");
  return _sfc_setup$1 ? _sfc_setup$1(props, ctx) : void 0;
};
const _sfc_main = {
  __name: "default",
  __ssrInlineRender: true,
  setup(__props) {
    const isSidebarOpen = ref(true);
    function toggleSidebar() {
      isSidebarOpen.value = !isSidebarOpen.value;
    }
    provide("toggleSidebar", toggleSidebar);
    return (_ctx, _push, _parent, _attrs) => {
      const _component_AppSidebar = _sfc_main$2;
      const _component_AppHeader = _sfc_main$1;
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "flex h-screen bg-background-dark text-white font-display overflow-hidden antialiased dark" }, _attrs))}>`);
      _push(ssrRenderComponent(_component_AppSidebar, { "is-open": unref(isSidebarOpen) }, null, _parent));
      _push(`<div class="flex-1 flex flex-col h-full overflow-hidden relative">`);
      _push(ssrRenderComponent(_component_AppHeader, { onToggleSidebar: toggleSidebar }, null, _parent));
      _push(`<main class="flex-1 overflow-y-auto custom-scrollbar">`);
      ssrRenderSlot(_ctx.$slots, "default", {}, null, _push, _parent);
      _push(`</main></div></div>`);
    };
  }
};
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("layouts/default.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};

export { _sfc_main as default };
//# sourceMappingURL=default-BCgphhQP.mjs.map
